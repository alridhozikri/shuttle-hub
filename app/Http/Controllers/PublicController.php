<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function config()
    {
        return [
            'venue_name' => config('booking.venue_name'),
            'open_hour' => config('booking.open_hour'),
            'close_hour' => config('booking.close_hour'),
            'pay_minutes' => config('booking.pay_minutes'),
            'max_hours' => config('booking.max_hours'),
            'max_days_ahead' => config('booking.max_days_ahead'),
            'refund_percent' => config('booking.refund_percent'),
            'refund_min_hours' => config('booking.refund_min_hours'),
            'qris_image' => config('booking.qris_image'),
            'merchant_name' => config('booking.merchant_name'),
            'today' => now()->toDateString(),
        ];
    }

    public function courts()
    {
        return Court::where('is_active', true)->orderBy('id')->get(['id', 'name']);
    }

    public function availability(Request $request, AvailabilityService $svc, BookingService $bookings)
    {
        $request->validate(['date' => 'required|date_format:Y-m-d']);
        $date = Carbon::parse($request->date)->startOfDay();
        if ($date->isBefore(now()->startOfDay()) || $date->isAfter(now()->addDays(config('booking.max_days_ahead'))->endOfDay())) {
            return response()->json(['message' => 'Tanggal di luar rentang yang dapat dipesan.'], 422);
        }
        $bookings->expireOverdue(); // cadangan bila scheduler mati

        return $svc->grid($date);
    }
}
