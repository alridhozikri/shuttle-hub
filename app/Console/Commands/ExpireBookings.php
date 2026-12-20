<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';
    protected $description = 'Lepas booking pending yang lewat batas bayar dan tandai booking selesai';

    public function handle(BookingService $svc): int
    {
        $e = $svc->expireOverdue();
        $c = $svc->completeFinished();
        $this->info("expired: {$e}, completed: {$c}");

        return self::SUCCESS;
    }
}
