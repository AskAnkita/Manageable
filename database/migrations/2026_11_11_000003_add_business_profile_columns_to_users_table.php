<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The business profile is kept apart from the account identity on purpose:
     * `email` signs the owner in, `notification_email` is where booking mail goes.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('business_name')->nullable()->after('name');
            $table->string('notification_name')->nullable()->after('business_name');
            $table->string('notification_email')->nullable()->after('notification_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['business_name', 'notification_name', 'notification_email']);
        });
    }
};
