<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\BlockedSlot;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Holiday;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class AdminMasterController extends Controller
{
    // --- Lapangan ---
    public function courts()
    {
        return Court::orderBy('id')->get();
    }

    public function courtStore(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:60', 'is_active' => 'boolean']);

        return response()->json(Court::create($d + ['is_active' => true]), 201);
    }

    public function courtUpdate(Request $r, Court $court)
    {
        $court->update($r->validate(['name' => 'sometimes|string|max:60', 'is_active' => 'sometimes|boolean']));

        return $court;
    }

    public function courtDestroy(Court $court)
    {
        if ($court->id && \App\Models\Booking::where('court_id', $court->id)->exists()) {
            throw new BookingException('Lapangan sudah punya riwayat booking, nonaktifkan saja.');
        }
        $court->delete();

        return response()->noContent();
    }

    // --- Tarif ---
    public function pricing()
    {
        return PricingRule::orderBy('day_type')->orderBy('start_hour')->get();
    }

    public function pricingUpdate(Request $r, PricingRule $rule)
    {
        $d = $r->validate(['price' => 'required|integer|min:0|max:10000000']);
        $rule->update($d);

        return $rule;
    }

    // --- Libur ---
    public function holidays()
    {
        return Holiday::orderBy('date')->get();
    }

    public function holidayStore(Request $r)
    {
        $d = $r->validate(['date' => 'required|date_format:Y-m-d|unique:holidays,date', 'name' => 'required|string|max:100']);

        return response()->json(Holiday::create($d), 201);
    }

    public function holidayDestroy(Holiday $holiday)
    {
        $holiday->delete();

        return response()->noContent();
    }

    // --- Blokir slot ---
    public function blocks()
    {
        return BlockedSlot::with('court:id,name')->where('date', '>=', now()->toDateString())->orderBy('date')->orderBy('start_hour')->get();
    }

    public function blockStore(Request $r)
    {
        $d = $r->validate([
            'court_id' => 'nullable|integer|exists:courts,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_hour' => 'required|integer|min:8|max:23',
            'end_hour' => 'required|integer|gt:start_hour|max:24',
            'reason' => 'required|string|max:150',
        ]);
        $clash = BookingSlot::where('slot_date', $d['date'])
            ->where('hour', '>=', $d['start_hour'])->where('hour', '<', $d['end_hour'])
            ->when($d['court_id'] ?? null, fn ($q, $c) => $q->where('court_id', $c))
            ->exists();
        if ($clash) {
            throw new BookingException('Blokir bertabrakan dengan booking aktif.', 409);
        }

        $dupBlock = BlockedSlot::whereDate('date', $d['date'])
            ->where('start_hour', '<', $d['end_hour'])
            ->where('end_hour', '>', $d['start_hour'])
            ->when(
                $d['court_id'] ?? null,
                fn ($q, $c) => $q->where(fn ($w) => $w->whereNull('court_id')->orWhere('court_id', $c))
            )
            ->exists();
        if ($dupBlock) {
            throw new BookingException('Slot tersebut sudah diblokir pada rentang jam yang dipilih.', 409);
        }

        return response()->json(BlockedSlot::create($d), 201);
    }

    public function blockDestroy(BlockedSlot $block)
    {
        $block->delete();

        return response()->noContent();
    }
}
