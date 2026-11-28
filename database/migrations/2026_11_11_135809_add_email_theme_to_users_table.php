<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Everything the booking confirmation email's look and wording is made of:
     * its scheme and any colour changed by hand, its corners, typeface, the
     * owner's own words, and which blocks the email carries. Kept as one JSON
     * document for the same reason as `booking_theme` — the editor can grow new
     * options without a migration, and an absent key falls back to the
     * product's own default.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('email_theme')->nullable()->after('booking_theme');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_theme');
        });
    }
};
