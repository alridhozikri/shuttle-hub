<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingSlot extends Model
{
    public $timestamps = false;
    protected $fillable = ['booking_id', 'court_id', 'slot_date', 'hour', 'price'];
}
