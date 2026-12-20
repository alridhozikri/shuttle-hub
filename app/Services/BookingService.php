<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private PricingService $pricing, private AvailabilityService $availability) {}

    public function create(?User $user, array $data, bool $manual = false): Booking
    {
        $this->expireOverdue();

        $date = Carbon::parse($data['date'])->startOfDay();
        $start = (int) $data['start_hour'];
        $hours = (int) $data['hours'];
        $end = $start + $hours;

        $this->validateWindow($date, $start, $end, $hours, $manual);

        try {
            return DB::transaction(function () use ($user, $data, $manual, $date, $start, $end) {
                // Cegah spam booking pending tanpa bayar yang mengunci banyak lapangan
                if (! $manual && $user) {
                    $maxPending = config('booking.max_pending_per_user', 2);
                    $pendingCount = Booking::where('user_id', $user->id)
                        ->where('status', 'pending')
                        ->lockForUpdate()
                        ->count();
                    if ($pendingCount >= $maxPending) {
                        throw new BookingException(
                            "Anda masih memiliki {$pendingCount} booking yang belum dibayar (maksimal {$maxPending}). Selesaikan pembayaran atau batalkan terlebih dahulu."
                        );
                    }
                }

                $court = Court::whereKey($data['court_id'])->lockForUpdate()->first();
                if (! $court || ! $court->is_active) {
                    throw new BookingException('Lapangan tidak tersedia.');
                }

                $prices = $this->pricing->pricesForDay($date);
                $slots = [];
                $total = 0;
                for ($h = $start; $h < $end; $h++) {
                    if ($this->availability->isBlocked($court->id, $date, $h)) {
                        throw new BookingException('Slot sudah tidak tersedia.', 409);
                    }
                    if (BookingSlot::where('court_id', $court->id)->where('slot_date', $date->toDateString())->where('hour', $h)->exists()) {
                        throw new BookingException('Slot sudah tidak tersedia.', 409);
                    }
                    $price = $prices[$h];
                    $slots[] = ['court_id' => $court->id, 'slot_date' => $date->toDateString(), 'hour' => $h, 'price' => $price];
                    $total += $price;
                }

                $booking = Booking::create([
                    'code' => $this->makeCode($date),
                    'user_id' => $user?->id,
                    'court_id' => $court->id,
                    'booking_date' => $date->toDateString(),
                    'start_hour' => $start,
                    'end_hour' => $end,
                    'total_price' => $total,
                    'status' => $manual ? 'confirmed' : 'pending',
                    'source' => $manual ? 'manual' : 'online',
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'expires_at' => $manual ? null : now()->addMinutes(config('booking.pay_minutes')),
                ]);
                $booking->slots()->createMany($slots);

                return $booking->load('court');
            });
        } catch (UniqueConstraintViolationException) {
            throw new BookingException('Slot sudah tidak tersedia.', 409);
        }
    }

    private function validateWindow(Carbon $date, int $start, int $end, int $hours, bool $manual): void
    {
        $open = config('booking.open_hour');
        $close = config('booking.close_hour');
        if ($hours < 1 || $hours > config('booking.max_hours')) {
            throw new BookingException('Maksimal '.config('booking.max_hours').' jam per booking.');
        }
        if ($start < $open || $end > $close) {
            throw new BookingException("Di luar jam operasional ({$open}:00-{$close}:00).");
        }
        $isPastSlot = $manual
            ? ($date->isBefore(now()->startOfDay()) || ($date->isToday() && $start < now()->hour))
            : ($date->isBefore(now()->startOfDay()) || ($date->isToday() && $start <= now()->hour));
        if ($isPastSlot) {
            throw new BookingException('Tidak bisa memesan slot yang sudah lewat.');
        }
        if (! $manual && $date->isAfter(now()->addDays(config('booking.max_days_ahead'))->endOfDay())) {
            throw new BookingException('Booking maksimal '.config('booking.max_days_ahead').' hari ke depan.');
        }
    }

    private function makeCode(Carbon $date): string
    {
        do {
            $code = 'BK-'.$date->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }

    public function uploadProof(Booking $booking, $file): Payment
    {
        $this->expireOverdue();

        $path = $file->store('proofs'); // disk lokal (non-publik)
        try {
            return DB::transaction(function () use ($booking, $path) {
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'pending' || ($locked->expires_at && $locked->expires_at->isPast())) {
                    throw new BookingException('Booking ini tidak dapat dibayar (status: '.$locked->status.').');
                }
                $payment = $locked->payments()->create(['proof_path' => $path]);
                $locked->update(['status' => 'waiting_verification']);

                return $payment;
            });
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }
    }

    public function verify(Payment $payment, User $admin): void
    {
        DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::whereKey($lockedPayment->booking_id)->lockForUpdate()->firstOrFail();
            $this->ensureWaiting($lockedPayment, $lockedBooking);

            $lockedPayment->update(['status' => 'approved', 'verified_by' => $admin->id, 'verified_at' => now()]);
            $lockedBooking->update(['status' => 'confirmed', 'expires_at' => null]);
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        DB::transaction(function () use ($payment, $admin, $reason) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::whereKey($lockedPayment->booking_id)->lockForUpdate()->firstOrFail();
            $this->ensureWaiting($lockedPayment, $lockedBooking);

            $lockedPayment->update([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'reject_reason' => $reason,
            ]);

            // Perpanjang batas upload ulang 15 menit sejak ditolak (maksimal sampai jam main dimulai)
            $extended = now()->addMinutes(config('booking.pay_minutes'));
            $startsAt = $lockedBooking->startsAt();
            $newExpiry = $extended->gt($startsAt) ? $startsAt : $extended;
            if ($lockedBooking->expires_at && $lockedBooking->expires_at->gt($newExpiry)) {
                $newExpiry = $lockedBooking->expires_at;
            }

            $lockedBooking->update([
                'status' => 'pending',
                'expires_at' => $newExpiry,
            ]);
        });
    }

    private function ensureWaiting(Payment $payment, Booking $booking): void
    {
        if ($payment->status !== 'pending' || $booking->status !== 'waiting_verification') {
            throw new BookingException('Pembayaran ini sudah diproses.');
        }
    }

    /**
     * Hitung nominal refund otomatis.
     * Hanya berlaku jika status sudah confirmed (pembayaran valid / walk-in).
     * Status pending & waiting_verification: Rp 0 (mencegah klaim refund dari bukti palsu).
     */
    public function refundFor(Booking $booking, string $by): int
    {
        if ($booking->status !== 'confirmed') {
            return 0;
        }
        if ($by === 'admin') {
            return $booking->total_price;
        }
        $hoursLeft = now()->diffInHours($booking->startsAt(), false);
        if ($hoursLeft >= config('booking.refund_min_hours')) {
            return (int) round($booking->total_price * config('booking.refund_percent') / 100);
        }

        return 0;
    }

    public function cancel(Booking $booking, string $by): Booking
    {
        return DB::transaction(function () use ($booking, $by) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, Booking::ACTIVE, true)) {
                throw new BookingException('Booking tidak dapat dibatalkan (status: '.$locked->status.').');
            }
            if ($locked->startsAt()->isPast() && $by === 'customer') {
                throw new BookingException('Jadwal sudah dimulai/lewat, tidak dapat dibatalkan.');
            }

            $refund = $this->refundFor($locked, $by);
            $locked->slots()->delete();
            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $by,
                'refund_amount' => $refund,
                'refund_status' => $refund > 0 ? 'pending' : 'none',
                'expires_at' => null,
            ]);
            $locked->payments()->where('status', 'pending')->update([
                'status' => 'rejected',
                'reject_reason' => 'Booking dibatalkan',
            ]);

            return $locked->fresh();
        });
    }

    /** Lepas booking pending yang lewat batas bayar. @return int jumlah */
    public function expireOverdue(): int
    {
        $ids = Booking::where('status', 'pending')->where('expires_at', '<=', now())->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $b = Booking::whereKey($id)->where('status', 'pending')->lockForUpdate()->first();
                if ($b) {
                    $b->slots()->delete();
                    $b->update(['status' => 'expired', 'cancelled_by' => 'system', 'cancelled_at' => now()]);
                }
            });
        }

        return $ids->count();
    }

    public function completeFinished(): int
    {
        $n = 0;
        Booking::where('status', 'confirmed')->where('booking_date', '<=', now()->toDateString())->each(function ($b) use (&$n) {
            if ($b->booking_date->copy()->setTime($b->end_hour % 24, 0)->addDays($b->end_hour >= 24 ? 1 : 0)->isPast()) {
                $b->update(['status' => 'completed']);
                $n++;
            }
        });

        return $n;
    }
}
