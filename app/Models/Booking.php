<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const ACTIVE = ['pending', 'waiting_verification', 'confirmed'];

    protected $fillable = [
        'code', 'user_id', 'court_id', 'booking_date', 'start_hour', 'end_hour', 'total_price',
        'status', 'source', 'customer_name', 'customer_phone', 'expires_at', 'cancelled_at',
        'cancelled_by', 'refund_amount', 'refund_status',
    ];
    protected $casts = [
        'booking_date' => "date:Y-m-d",
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function court() { return $this->belongsTo(Court::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function slots() { return $this->hasMany(BookingSlot::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function latestPayment() { return $this->hasOne(Payment::class)->latestOfMany(); }

    /** Waktu mulai main (Asia/Jakarta). */
    public function startsAt(): \Illuminate\Support\Carbon
    {
        return $this->booking_date->copy()->setTime($this->start_hour, 0);
    }
}
