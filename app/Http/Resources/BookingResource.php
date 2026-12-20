<?php

namespace App\Http\Resources;

use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $payment = $this->relationLoaded('latestPayment') ? $this->latestPayment : null;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status,
            'source' => $this->source,
            'court' => $this->court?->name,
            'court_id' => $this->court_id,
            'date' => $this->booking_date->toDateString(),
            'start_hour' => $this->start_hour,
            'end_hour' => $this->end_hour,
            'total_price' => $this->total_price,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->cancelled_by,
            'refund_amount' => $this->refund_amount,
            'refund_status' => $this->refund_status,
            'created_at' => $this->created_at?->toIso8601String(),
            'payment' => $payment ? [
                'id' => $payment->id,
                'status' => $payment->status,
                'reject_reason' => $payment->reject_reason,
                'verified_at' => $payment->verified_at?->toIso8601String(),
            ] : null,
            // nominal refund bila dibatalkan sekarang oleh pelanggan
            'refund_if_cancelled' => in_array($this->status, ['pending', 'waiting_verification', 'confirmed'], true)
                ? app(BookingService::class)->refundFor($this->resource, 'customer') : null,
            'user_email' => $this->when($request->user()?->isAdmin(), fn () => $this->user?->email),
        ];
    }
}
