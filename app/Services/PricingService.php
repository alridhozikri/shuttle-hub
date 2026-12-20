<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Holiday;
use App\Models\PricingRule;
use Carbon\CarbonInterface;

class PricingService
{
    public function dayType(CarbonInterface $date): string
    {
        if ($date->isWeekend() || Holiday::whereDate('date', $date->toDateString())->exists()) {
            return 'weekend';
        }

        return 'weekday';
    }

    /** Harga satu slot (ditentukan jam mulai slot). */
    public function slotPrice(CarbonInterface $date, int $hour, ?string $dayType = null): int
    {
        $type = $dayType ?? $this->dayType($date);
        $rule = PricingRule::where('day_type', $type)
            ->where('start_hour', '<=', $hour)
            ->where('end_hour', '>', $hour)
            ->first();

        if (! $rule) {
            throw new BookingException('Tarif untuk jam tersebut belum diatur.');
        }

        return $rule->price;
    }

    /**
     * Ambil seluruh tarif 1 hari dalam 2 query (bukan 32 query).
     *
     * @return array<int,int> hour => price
     */
    public function pricesForDay(CarbonInterface $date, ?string $dayType = null): array
    {
        $type = $dayType ?? $this->dayType($date);
        $rules = PricingRule::where('day_type', $type)->get();
        $out = [];

        for ($h = config('booking.open_hour'); $h < config('booking.close_hour'); $h++) {
            $rule = $rules->first(fn ($r) => $r->start_hour <= $h && $r->end_hour > $h);
            if (! $rule) {
                throw new BookingException('Tarif untuk jam tersebut belum diatur.');
            }
            $out[$h] = $rule->price;
        }

        return $out;
    }
}
