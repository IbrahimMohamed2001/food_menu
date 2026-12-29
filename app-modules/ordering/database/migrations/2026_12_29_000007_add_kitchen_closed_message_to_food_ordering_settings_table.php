<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What guests read outside the kitchen hours (M14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->string('kitchen_closed_message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->dropColumn('kitchen_closed_message');
        });
    }
};
