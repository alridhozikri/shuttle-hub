<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\BookingSlot;
use App\Models\Court;
use Carbon\Carbon;

class AvailabilityService
{
    public function __construct(private PricingService $pricing) {}

    /** Grid lapangan aktif x slot untuk satu tanggal. */
    public function grid(Carbon $date): array
    {
        $open = config('booking.open_hour');
        $close = config('booking.close_hour');
        $now = now();
        $dayType = $this->pricing->dayType($date);
        $prices = $this->pricing->pricesForDay($date, $dayType);

        $booked = BookingSlot::where('slot_date', $date->toDateString())
            ->get()->groupBy('court_id')->map(fn ($g) => $g->pluck('hour')->all());

        $blocks = BlockedSlot::whereDate('date', $date->toDateString())->get();

        $courts = Court::where('is_active', true)->orderBy('id')->get()->map(function ($court) use ($open, $close, $date, $now, $prices, $booked, $blocks) {
            $slots = [];
            for ($h = $open; $h < $close; $h++) {
                $status = 'available';
                if ($date->isToday() && $h <= $now->hour || $date->isBefore($now->copy()->startOfDay())) {
                    $status = 'past';
                } elseif ($blocks->contains(fn ($b) => ($b->court_id === null || $b->court_id === $court->id) && $h >= $b->start_hour && $h < $b->end_hour)) {
                    $status = 'blocked';
                } elseif (in_array($h, $booked[$court->id] ?? [], true)) {
                    $status = 'booked';
                }
                $slots[] = ['hour' => $h, 'price' => $prices[$h], 'status' => $status];
            }

            return ['id' => $court->id, 'name' => $court->name, 'slots' => $slots];
        });

        return [
            'date' => $date->toDateString(),
            'day_type' => $dayType,
            'courts' => $courts,
        ];
    }

    public function isBlocked(int $courtId, Carbon $date, int $hour): bool
    {
        return BlockedSlot::whereDate('date', $date->toDateString())
            ->where(fn ($q) => $q->whereNull('court_id')->orWhere('court_id', $courtId))
            ->where('start_hour', '<=', $hour)->where('end_hour', '>', $hour)
            ->exists();
    }
}
