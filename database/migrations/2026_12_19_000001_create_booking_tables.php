<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pricing_rules', function (Blueprint $t) {
            $t->id();
            $t->string('day_type', 10); // weekday | weekend
            $t->unsignedTinyInteger('start_hour');
            $t->unsignedTinyInteger('end_hour'); // eksklusif, boleh 24
            $t->unsignedInteger('price');
            $t->timestamps();
        });

        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date')->unique();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('court_id')->constrained();
            $t->date('booking_date');
            $t->unsignedTinyInteger('start_hour');
            $t->unsignedTinyInteger('end_hour');
            $t->unsignedInteger('total_price');
            $t->string('status', 30)->default('pending');
            $t->string('source', 10)->default('online'); // online | manual
            $t->string('customer_name');
            $t->string('customer_phone', 20);
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancelled_by', 10)->nullable(); // customer | admin | system
            $t->unsignedInteger('refund_amount')->default(0);
            $t->string('refund_status', 10)->default('none'); // none | pending | done
            $t->timestamps();
            $t->index(['booking_date', 'status']);
        });

        Schema::create('booking_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('court_id')->constrained();
            $t->date('slot_date');
            $t->unsignedTinyInteger('hour');
            $t->unsignedInteger('price');
            $t->unique(['court_id', 'slot_date', 'hour']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('proof_path');
            $t->string('status', 10)->default('pending'); // pending | approved | rejected
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->string('reject_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('blocked_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('court_id')->nullable()->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->unsignedTinyInteger('start_hour');
            $t->unsignedTinyInteger('end_hour');
            $t->string('reason');
            $t->timestamps();
            $t->index('date');
        });
    }

    public function down(): void
    {
        foreach (['blocked_slots', 'payments', 'booking_slots', 'bookings', 'holidays', 'pricing_rules', 'courts'] as $n) {
            Schema::dropIfExists($n);
        }
    }
};
