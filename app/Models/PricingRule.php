<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    protected $fillable = ['day_type', 'start_hour', 'end_hour', 'price'];
}
