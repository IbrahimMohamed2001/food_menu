<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the kitchen takes orders (M14), one row a time slot. Without rows it is never closed by the clock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_hours', function (Blueprint $table) {
            $table->id();
            $table->json('days'); // ISO weekdays, 1 = Monday
            $table->string('opens_at', 5); // HH:MM on the hotel's clock
            $table->string('closes_at', 5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_hours');
    }
};
