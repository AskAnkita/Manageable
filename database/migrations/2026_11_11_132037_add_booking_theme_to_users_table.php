<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Everything the booking page's look is made of beyond the accent colour:
     * mode, background, corners, typeface and the words on the page. Kept as one
     * JSON document so the editor can grow new options without a migration each
     * time; an absent key simply falls back to the product's own default.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('booking_theme')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('booking_theme');
        });
    }
};
