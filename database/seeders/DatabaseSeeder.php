<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\Holiday;
use App\Models\PricingRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1 akun admin demo (dibaca via config agar aman saat config:cache; tidak menimpa password existing)
        User::firstOrCreate(['email' => config('booking.admin_email')], [
            'name' => 'Admin Shuttle Hub',
            'password' => Hash::make(config('booking.admin_password')),
            'role' => 'admin',
            'phone' => '081200000000',
        ]);

        // 15 lapangan
        if (Court::count() === 0) {
            for ($i = 1; $i <= 15; $i++) {
                Court::create(['name' => "Lapangan $i", 'is_active' => true]);
            }
        }

        // Tarif
        if (PricingRule::count() === 0) {
            foreach ([
                ['weekday', 8, 15, 50000],
                ['weekday', 15, 24, 60000],
                ['weekend', 8, 24, 70000],
            ] as [$t, $s, $e, $p]) {
                PricingRule::create(['day_type' => $t, 'start_hour' => $s, 'end_hour' => $e, 'price' => $p]);
            }
        }

        // Libur nasional (tarif weekend). Admin dapat menambah/menghapus lewat menu.
        foreach ([
            '2026-01-01' => 'Tahun Baru 2026', '2026-01-16' => "Isra Mi'raj", '2026-02-17' => 'Tahun Baru Imlek',
            '2026-03-19' => 'Hari Raya Nyepi', '2026-03-21' => 'Idul Fitri', '2026-03-22' => 'Idul Fitri',
            '2026-04-03' => 'Wafat Isa Almasih', '2026-05-01' => 'Hari Buruh', '2026-05-14' => 'Kenaikan Isa Almasih',
            '2026-05-27' => 'Idul Adha', '2026-05-31' => 'Hari Raya Waisak', '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-16' => 'Tahun Baru Islam', '2026-08-17' => 'Hari Kemerdekaan RI', '2026-08-25' => 'Maulid Nabi',
            '2026-12-25' => 'Hari Natal',
            '2027-01-01' => 'Tahun Baru 2027', '2027-05-01' => 'Hari Buruh', '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-08-17' => 'Hari Kemerdekaan RI', '2027-12-25' => 'Hari Natal',
        ] as $date => $name) {
            Holiday::firstOrCreate(['date' => $date], ['name' => $name]);
        }
    }
}
