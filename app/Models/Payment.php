<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['booking_id', 'proof_path', 'status', 'verified_by', 'verified_at', 'reject_reason'];
    protected $casts = ['verified_at' => 'datetime'];

    public function booking() { return $this->belongsTo(Booking::class); }
}
