<?php

namespace Tests\Feature;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Holiday;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PricingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $svc;
    private User $user;
    /** @var array<int,int> */
    private array $courts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->svc = app(BookingService::class);
        $this->user = User::factory()->create([
            'phone' => '081234567890',
            'birth_date' => '2001-05-10',
            'gender' => 'male',
        ]);
        $this->courts = Court::orderBy('id')->pluck('id')->all();
        Carbon::setTestNow('2026-12-21 10:00:00'); // Senin
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function courtId(int $num): int
    {
        return $this->courts[$num - 1];
    }

    private function book(string $date, int $start, int $hours, int $court = 1, ?User $u = null): Booking
    {
        return $this->svc->create($u ?? $this->user, [
            'court_id' => $this->courtId($court), 'date' => $date, 'start_hour' => $start, 'hours' => $hours,
            'customer_name' => 'Budi', 'customer_phone' => '081234567890',
        ]);
    }

    public function test_seed_has_15_courts(): void
    {
        $this->assertSame(15, \App\Models\Court::count());
    }

    public function test_price_split_weekday(): void
    {
        $b = $this->book('2026-12-21', 14, 2); // Senin 14-16 => 50k + 60k
        $this->assertSame(110000, $b->total_price);
        $this->assertSame('pending', $b->status);
    }

    public function test_weekend_and_holiday_use_weekend_price(): void
    {
        $this->assertSame(70000, app(PricingService::class)->slotPrice(Carbon::parse('2026-12-26'), 9)); // Sabtu
        Holiday::create(['date' => '2026-12-23', 'name' => 'Libur uji']); // Rabu
        $this->assertSame(70000, app(PricingService::class)->slotPrice(Carbon::parse('2026-12-23'), 9));
        $this->assertSame(50000, app(PricingService::class)->slotPrice(Carbon::parse('2026-12-22'), 9));
        $this->assertSame(70000, app(PricingService::class)->slotPrice(Carbon::parse('2026-12-25'), 9)); // Natal (seed)
    }

    public function test_double_booking_and_partial_overlap_rejected(): void
    {
        $this->book('2026-12-22', 10, 2); // 10-12
        foreach ([[10, 1], [11, 2], [9, 2]] as [$s, $h]) {
            try {
                $this->book('2026-12-22', $s, $h, 1, User::factory()->create());
                $this->fail('Harus ditolak');
            } catch (BookingException $e) {
                $this->assertSame(409, $e->status);
            }
        }
        $this->book('2026-12-22', 12, 1); // bersebelahan boleh
        $this->book('2026-12-22', 10, 2, 2, User::factory()->create()); // lapangan lain boleh
        $this->assertTrue(true);
    }

    public function test_limits(): void
    {
        foreach ([['2026-12-22', 10, 5], ['2026-12-22', 7, 1], ['2026-12-22', 23, 2], ['2026-12-21', 9, 1], ['2026-12-20', 12, 1], ['2027-02-01', 10, 1]] as [$d, $s, $h]) {
            try {
                $this->book($d, $s, $h);
                $this->fail("Harus ditolak: $d $s $h");
            } catch (BookingException $e) {
                $this->assertSame(422, $e->status);
            }
        }
    }

    public function test_last_slot_midnight_ok(): void
    {
        $b = $this->book('2026-12-22', 23, 1);
        $this->assertSame(24, $b->end_hour);
    }

    public function test_cancel_pending_no_refund(): void
    {
        $b = $this->svc->cancel($this->book('2026-12-22', 10, 1), 'customer');
        $this->assertSame(0, $b->refund_amount);
        $this->assertSame(0, $b->slots()->count());
        $this->book('2026-12-22', 10, 1, 1, User::factory()->create()); // slot kembali kosong
        $this->assertTrue(true);
    }

    public function test_refund_rules(): void
    {
        // >= 24 jam: 50%
        $far = $this->book('2026-12-24', 10, 1); // 50k
        $far->update(['status' => 'confirmed']);
        $this->assertSame(25000, $this->svc->cancel($far, 'customer')->refund_amount);

        // < 24 jam (H-1): 0
        $near = $this->book('2026-12-22', 9, 1); // 23 jam lagi
        $near->update(['status' => 'confirmed']);
        $c = $this->svc->cancel($near, 'customer');
        $this->assertSame(0, $c->refund_amount);
        $this->assertSame('none', $c->refund_status);

        // admin: 100%
        $adm = $this->book('2026-12-22', 9, 1);
        $adm->update(['status' => 'confirmed']);
        $c = $this->svc->cancel($adm, 'admin');
        $this->assertSame(50000, $c->refund_amount);
        $this->assertSame('pending', $c->refund_status);
    }

    public function test_expire_after_15_minutes(): void
    {
        $b = $this->book('2026-12-22', 10, 1);
        Carbon::setTestNow('2026-12-21 10:14:00');
        $this->assertSame(0, $this->svc->expireOverdue());
        Carbon::setTestNow('2026-12-21 10:16:00');
        $this->assertSame(1, $this->svc->expireOverdue());
        $this->assertSame('expired', $b->fresh()->status);
        $this->assertSame(0, $b->slots()->count());
    }

    public function test_api_flow_and_authorization(): void
    {
        $court3 = $this->courtId(3);
        $this->actingAs($this->user)->postJson('/api/bookings', ['court_id' => $court3, 'date' => '2026-12-22', 'start_hour' => 10, 'hours' => 2])
            ->assertCreated()->assertJsonPath('data.total_price', 100000);
        // slot sama -> 409
        $other = User::factory()->create([
            'phone' => '081111111111',
            'birth_date' => '2000-02-14',
            'gender' => 'female',
        ]);
        $this->actingAs($other)->postJson('/api/bookings', ['court_id' => $court3, 'date' => '2026-12-22', 'start_hour' => 11, 'hours' => 1])->assertStatus(409);
        // tidak bisa lihat milik orang lain
        $id = Booking::first()->id;
        $this->actingAs($other)->getJson("/api/bookings/$id")->assertForbidden();
        // bukan admin
        $this->actingAs($other)->getJson('/api/admin/bookings')->assertForbidden();
        // availability
        $r = $this->getJson('/api/courts/availability?date=2026-12-22')->assertOk();
        $this->assertCount(15, $r->json('courts'));
        $this->assertSame('booked', $r->json('courts.2.slots.2.status')); // court 3, jam 10
    }

    public function test_payment_verify_flow_and_receipt_validation(): void
    {
        \Storage::fake('local');
        $b = $this->book(now()->toDateString(), 15, 1);
        $this->actingAs($this->user)->post("/api/bookings/{$b->id}/payment", ['proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg')], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame('waiting_verification', $b->fresh()->status);

        $admin = User::where('role', 'admin')->first();
        $pid = $b->payments()->first()->id;
        $this->actingAs($admin)->patchJson("/api/admin/payments/$pid/verify")->assertOk();
        $this->assertSame('confirmed', $b->fresh()->status);
        $this->actingAs($admin)->getJson("/api/admin/bookings/validate/{$b->code}")
            ->assertJsonPath('valid', true)
            ->assertJsonPath('booking.customer_name', 'Budi');
        $this->actingAs($admin)->getJson('/api/admin/bookings/validate/BK-NOPE')->assertNotFound();
    }

    public function test_reject_allows_reupload(): void
    {
        \Storage::fake('local');
        $b = $this->book('2026-12-22', 12, 1);
        $file = fn () => \Illuminate\Http\UploadedFile::fake()->image('b.png');
        $this->actingAs($this->user)->post("/api/bookings/{$b->id}/payment", ['proof' => $file()], ['Accept' => 'application/json'])->assertOk();
        $admin = User::where('role', 'admin')->first();
        $pid = $b->payments()->first()->id;
        $this->actingAs($admin)->patchJson("/api/admin/payments/$pid/reject", [])->assertStatus(422);
        $this->actingAs($admin)->patchJson("/api/admin/payments/$pid/reject", ['reason' => 'Nominal salah'])->assertOk();
        $this->assertSame('pending', $b->fresh()->status);
        $this->actingAs($this->user)->post("/api/bookings/{$b->id}/payment", ['proof' => $file()], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_block_rejected_on_clash(): void
    {
        $this->book('2026-12-22', 10, 1);
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->postJson('/api/admin/blocked-slots', ['court_id' => null, 'date' => '2026-12-22', 'start_hour' => 9, 'end_hour' => 12, 'reason' => 'x'])->assertStatus(409);
        $this->actingAs($admin)->postJson('/api/admin/blocked-slots', ['court_id' => $this->courtId(2), 'date' => '2026-12-22', 'start_hour' => 9, 'end_hour' => 12, 'reason' => 'turnamen'])->assertCreated();
        $this->expectException(BookingException::class);
        $this->book('2026-12-22', 10, 1, 2, User::factory()->create());
    }

    public function test_booking_requires_complete_profile(): void
    {
        $incomplete = User::factory()->create(['phone' => '081234567890', 'birth_date' => null, 'gender' => null]);
        $court1 = $this->courtId(1);

        $this->actingAs($incomplete)
            ->postJson('/api/bookings', ['court_id' => $court1, 'date' => '2026-12-22', 'start_hour' => 10, 'hours' => 1])
            ->assertStatus(422);

        $this->actingAs($incomplete)
            ->patchJson('/api/me', [
                'name' => 'Al Ridho',
                'birth_date' => '2002-08-17',
                'gender' => 'male',
                'phone' => '081234567890',
            ])
            ->assertOk()
            ->assertJsonPath('profile_complete', true)
            ->assertJsonPath('name', 'Al Ridho')
            ->assertJsonPath('birth_date', '2002-08-17')
            ->assertJsonPath('gender', 'male');

        $this->actingAs($incomplete->fresh())
            ->postJson('/api/bookings', ['court_id' => $court1, 'date' => '2026-12-22', 'start_hour' => 10, 'hours' => 1])
            ->assertCreated();
    }

    public function test_waiting_verification_cancel_gives_zero_refund(): void
    {
        \Storage::fake('local');
        // Pelanggan batal saat waiting_verification (>= 24 jam): refund harus 0 (mencegah klaim bukti palsu)
        $b1 = $this->book('2026-12-24', 10, 1);
        $this->actingAs($this->user)->post("/api/bookings/{$b1->id}/payment", ['proof' => \Illuminate\Http\UploadedFile::fake()->image('fake.jpg')], ['Accept' => 'application/json'])->assertOk();
        $c1 = $this->svc->cancel($b1->fresh(), 'customer');
        $this->assertSame(0, $c1->refund_amount);
        $this->assertSame('none', $c1->refund_status);

        // Admin batal saat waiting_verification: refund otomatis juga 0
        $b2 = $this->book('2026-12-24', 12, 1);
        $this->actingAs($this->user)->post("/api/bookings/{$b2->id}/payment", ['proof' => \Illuminate\Http\UploadedFile::fake()->image('fake2.jpg')], ['Accept' => 'application/json'])->assertOk();
        $c2 = $this->svc->cancel($b2->fresh(), 'admin');
        $this->assertSame(0, $c2->refund_amount);
        $this->assertSame('none', $c2->refund_status);
    }

    public function test_reject_extends_expiry_window_for_reupload(): void
    {
        \Storage::fake('local');
        $b = $this->book('2026-12-22', 15, 1); // created 10:00, expires 10:15
        $file = fn () => \Illuminate\Http\UploadedFile::fake()->image('proof.png');
        Carbon::setTestNow('2026-12-21 10:10:00');
        $this->actingAs($this->user)->post("/api/bookings/{$b->id}/payment", ['proof' => $file()], ['Accept' => 'application/json'])->assertOk();

        // Admin baru sempat mengecek & menolak pada 10:25 (lewat expires_at awal 10:15)
        Carbon::setTestNow('2026-12-21 10:25:00');
        $admin = User::where('role', 'admin')->first();
        $pid = $b->payments()->first()->id;
        $this->actingAs($admin)->patchJson("/api/admin/payments/$pid/reject", ['reason' => 'Foto buram'])->assertOk();

        // Status kembali pending dan batas waktu diperpanjang +15 menit (10:40), jadi tidak langsung expired
        $this->assertSame(0, $this->svc->expireOverdue());
        $this->assertSame('pending', $b->fresh()->status);
        $this->assertTrue($b->fresh()->expires_at->equalTo(Carbon::parse('2026-12-21 10:40:00')));

        // Pelanggan bisa upload ulang pada 10:30
        Carbon::setTestNow('2026-12-21 10:30:00');
        $this->actingAs($this->user)->post("/api/bookings/{$b->id}/payment", ['proof' => $file()], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_max_two_pending_bookings_per_user(): void
    {
        $b1 = $this->book('2026-12-22', 10, 1, 1);
        $this->book('2026-12-22', 11, 1, 2);

        try {
            $this->book('2026-12-22', 12, 1, 3);
            $this->fail('Booking pending ke-3 harus ditolak');
        } catch (BookingException $e) {
            $this->assertSame(422, $e->status);
        }

        // Setelah salah satu dibatalkan, user boleh membuat booking lagi
        $this->svc->cancel($b1, 'customer');
        $b3 = $this->book('2026-12-22', 12, 1, 3);
        $this->assertSame('pending', $b3->status);
    }

    public function test_phone_normalization_and_block_validation(): void
    {
        $this->actingAs($this->user)->patchJson('/api/me', [
            'name' => 'Al Ridho',
            'birth_date' => '2001-05-10',
            'gender' => 'male',
            'phone' => '0812-3456 7890',
        ])->assertOk()->assertJsonPath('phone', '081234567890');

        $admin = User::where('role', 'admin')->first();
        // Blokir tanggal lampau ditolak
        $this->actingAs($admin)->postJson('/api/admin/blocked-slots', [
            'court_id' => $this->courtId(1), 'date' => '2026-12-20', 'start_hour' => 9, 'end_hour' => 11, 'reason' => 'lalu',
        ])->assertStatus(422);

        // Blokir tumpang tindih pada slot yang sudah diblokir ditolak 409
        $this->actingAs($admin)->postJson('/api/admin/blocked-slots', [
            'court_id' => $this->courtId(1), 'date' => '2026-12-23', 'start_hour' => 9, 'end_hour' => 12, 'reason' => 'turnamen',
        ])->assertCreated();
        $this->actingAs($admin)->postJson('/api/admin/blocked-slots', [
            'court_id' => $this->courtId(1), 'date' => '2026-12-23', 'start_hour' => 11, 'end_hour' => 13, 'reason' => 'duplikat',
        ])->assertStatus(409);
    }

    public function test_security_headers_and_completed_auto_transition(): void
    {
        $this->getJson('/api/config')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Booking confirmed yang sudah selesai jam mainnya otomatis berubah menjadi completed saat diakses
        $b = $this->book('2026-12-21', 11, 1); // 11:00-12:00
        $b->update(['status' => 'confirmed', 'expires_at' => null]);
        Carbon::setTestNow('2026-12-21 12:05:00');
        $this->actingAs($this->user)->getJson("/api/bookings/{$b->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_admin_login(): void
    {
        $this->withHeader('Referer', 'http://localhost:8000/admin/login')
            ->postJson('/api/admin/login', ['email' => config('booking.admin_email'), 'password' => config('booking.admin_password')])
            ->assertOk()->assertJsonPath('role', 'admin');
        $this->withHeader('Referer', 'http://localhost:8000/admin')
            ->getJson('/api/me')->assertOk()->assertJsonPath('role', 'admin');
        $this->withHeader('Referer', 'http://localhost:8000/admin/login')
            ->postJson('/api/admin/login', ['email' => 'admin@shuttlehub.com', 'password' => 'salah'])
            ->assertStatus(422);
    }
}
