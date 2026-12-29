<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When staff are reminded of an order that stays too long in one status (M12), in minutes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('default_preparation_minutes')->default(15);
            $table->unsignedSmallInteger('preparation_grace_minutes')->default(5);
            $table->unsignedSmallInteger('confirmed_reminder_minutes')->default(15);
            $table->unsignedSmallInteger('ready_reminder_minutes')->default(10);
            $table->unsignedSmallInteger('out_for_delivery_reminder_minutes')->default(10);
            $table->unsignedSmallInteger('reminder_repeat_minutes')->default(5);
        });
    }

    public function down(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->dropColumn([
                'default_preparation_minutes',
                'preparation_grace_minutes',
                'confirmed_reminder_minutes',
                'ready_reminder_minutes',
                'out_for_delivery_reminder_minutes',
                'reminder_repeat_minutes',
            ]);
        });
    }
};
