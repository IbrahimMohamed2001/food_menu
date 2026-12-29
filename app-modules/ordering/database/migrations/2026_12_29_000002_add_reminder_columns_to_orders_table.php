<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How long the kitchen is expected to need, saved when the order is placed, and the last status
 * staff were reminded about in the bell, so each status is reminded once (M12).
 *
 * Orders placed before this migration have no expected time and use the hotel's default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('expected_preparation_minutes')->nullable();
            $table->string('last_reminded_status', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['expected_preparation_minutes', 'last_reminded_status']);
        });
    }
};
