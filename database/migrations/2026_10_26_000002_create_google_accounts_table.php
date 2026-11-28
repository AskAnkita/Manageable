<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('google_email');
            $table->text('access_token');      // encrypted via the model cast
            $table->text('refresh_token')->nullable(); // encrypted via the model cast
            $table->timestamp('token_expires_at')->nullable();
            $table->string('calendar_id')->default('primary');
            $table->timestamps();

            $table->unique(['user_id', 'google_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_accounts');
    }
};
