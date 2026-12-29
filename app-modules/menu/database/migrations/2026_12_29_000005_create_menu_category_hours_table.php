<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a category is served (M14), one row a time slot. A category without rows is served all day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_category_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_category_id')->index()->constrained('menu_categories')->cascadeOnDelete();
            $table->json('days'); // ISO weekdays, 1 = Monday
            $table->string('opens_at', 5); // HH:MM on the hotel's clock
            $table->string('closes_at', 5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_category_hours');
    }
};
