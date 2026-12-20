<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedSlot extends Model
{
    protected $fillable = ['court_id', 'date', 'start_hour', 'end_hour', 'reason'];
    protected $casts = ['date' => "date:Y-m-d"];

    public function court() { return $this->belongsTo(Court::class); }
}
