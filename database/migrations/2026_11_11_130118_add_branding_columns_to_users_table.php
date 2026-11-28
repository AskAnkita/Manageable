<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking page branding. Every plan may set `brand_color`; only a paid plan
     * may replace the mark with an uploaded `logo_path`, so both are nullable
     * and the booking page falls back to the product's own colour and mark.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('brand_color', 7)->nullable()->after('notification_email');
            $table->string('logo_path')->nullable()->after('brand_color');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['brand_color', 'logo_path']);
        });
    }
};
