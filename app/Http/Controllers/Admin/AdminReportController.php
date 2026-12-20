<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReportController extends Controller
{
    public function index(Request $r)
    {
        $d = $r->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);

        $paid = Booking::whereIn('status', ['confirmed', 'completed'])->whereBetween('booking_date', [$d['from'], $d['to']]);
        $income = (clone $paid)->sum('total_price');

        // Hanya hitung refund & dana tertahan dari booking yang benar-benar pernah terbayar (payment approved / walk-in)
        $paidCancelled = Booking::where('status', 'cancelled')
            ->whereBetween('booking_date', [$d['from'], $d['to']])
            ->where(fn ($q) => $q->where('source', 'manual')->orWhereHas('payments', fn ($p) => $p->where('status', 'approved')));

        $refund = (clone $paidCancelled)->sum('refund_amount');
        $retained = (clone $paidCancelled)->sum(DB::raw('GREATEST(total_price - refund_amount, 0)'));

        $perCourt = Booking::join('courts', 'courts.id', '=', 'bookings.court_id')
            ->whereIn('bookings.status', ['confirmed', 'completed'])->whereBetween('booking_date', [$d['from'], $d['to']])
            ->groupBy('courts.id', 'courts.name')
            ->select('courts.name', DB::raw('count(*) as bookings'), DB::raw('sum(total_price) as income'))
            ->orderBy('courts.id')->get();

        return [
            'from' => $d['from'], 'to' => $d['to'],
            'income' => (int) $income,
            'refund_total' => (int) $refund,
            'retained_from_cancellations' => (int) $retained,
            'net_income' => (int) ($income + $retained),
            'bookings' => (clone $paid)->count(),
            'per_court' => $perCourt,
        ];
    }
}
