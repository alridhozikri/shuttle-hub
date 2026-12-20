<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminBookingController extends Controller
{
    public function __construct(private BookingService $svc) {}

    public function index(Request $request)
    {
        $this->svc->expireOverdue();
        $this->svc->completeFinished();
        $q = Booking::with(['court', 'latestPayment', 'user'])->latest('id');
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($d = $request->query('date')) {
            $q->whereDate('booking_date', $d);
        }
        if ($r = $request->query('refund')) {
            $q->where('refund_status', $r);
        }
        if ($k = $request->query('q')) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$k%")->orWhere('customer_name', 'like', "%$k%")->orWhere('customer_phone', 'like', "%$k%"));
        }

        return BookingResource::collection($q->limit(200)->get());
    }

    public function store(Request $request)
    {
        if ($request->has('customer_phone')) {
            $request->merge(['customer_phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('customer_phone'))]);
        }
        $data = $request->validate([
            'court_id' => 'required|integer|exists:courts,id',
            'date' => 'required|date_format:Y-m-d',
            'start_hour' => 'required|integer|min:0|max:23',
            'hours' => 'required|integer|min:1',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
        ]);
        $b = $this->svc->create(null, $data, manual: true);

        return (new BookingResource($b->load('latestPayment')))->response()->setStatusCode(201);
    }

    public function cancel(Booking $booking)
    {
        return new BookingResource($this->svc->cancel($booking, 'admin')->load(['court', 'latestPayment']));
    }

    public function markRefunded(Booking $booking)
    {
        if ($booking->refund_status !== 'pending') {
            throw new BookingException('Tidak ada refund yang menunggu.');
        }
        $booking->update(['refund_status' => 'done']);

        return new BookingResource($booking->load(['court', 'latestPayment']));
    }

    /** Validasi struk: cari berdasarkan kode booking. */
    public function validateCode(string $code)
    {
        $b = Booking::with(['court', 'latestPayment'])->where('code', strtoupper(trim($code)))->first();
        if (! $b) {
            return response()->json(['valid' => false, 'reason' => 'Kode booking tidak ditemukan.'], 404);
        }
        $reason = null;
        if (! in_array($b->status, ['confirmed', 'completed'], true)) {
            $reason = 'Status booking: '.$b->status;
        } elseif (! $b->booking_date->isToday()) {
            $reason = 'Tanggal main tidak sesuai ('.$b->booking_date->toDateString().').';
        }

        return ['valid' => $reason === null, 'reason' => $reason, 'booking' => new BookingResource($b)];
    }

    public function payments(Request $request)
    {
        $status = $request->query('status', 'pending');

        return Payment::with(['booking.court'])->where('status', $status)->orderBy('id')->get()->map(fn ($p) => [
            'id' => $p->id,
            'status' => $p->status,
            'reject_reason' => $p->reject_reason,
            'created_at' => $p->created_at->toIso8601String(),
            'booking' => new BookingResource($p->booking),
        ]);
    }

    public function proof(Payment $payment)
    {
        return Storage::response($payment->proof_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function verify(Request $request, Payment $payment)
    {
        $this->svc->verify($payment, $request->user());

        return ['message' => 'Pembayaran disetujui.'];
    }

    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $this->svc->reject($payment, $request->user(), $data['reason']);

        return ['message' => 'Pembayaran ditolak.'];
    }
}
