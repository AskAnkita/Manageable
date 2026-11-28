<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_timezone')->default('UTC');
            $table->dateTime('start_at');               // UTC
            $table->dateTime('end_at');                 // UTC
            $table->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->string('google_event_id')->nullable();
            $table->string('meet_link')->nullable();
            $table->dateTime('reminder_at')->nullable();      // UTC
            $table->dateTime('reminder_sent_at')->nullable(); // UTC
            $table->string('cancel_token', 64)->unique();
            $table->timestamps();

            // Only confirmed bookings take a slot. MySQL allows many NULLs in a unique index.
            $table->dateTime('active_start_at')->nullable()
                ->virtualAs("case when status = 'confirmed' then start_at end");

            $table->unique(['user_id', 'active_start_at'], 'bookings_user_slot_unique');
            $table->index(['reminder_at', 'reminder_sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
