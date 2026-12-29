<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The rates and the tax mode an order was priced with (M13), so an old order still explains its
 * total after the settings change. Orders placed before had no charges, which the defaults say.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('service_charge_rate')->default(0);
            $table->unsignedSmallInteger('tax_rate')->default(0);
            $table->boolean('prices_include_tax')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['service_charge_rate', 'tax_rate', 'prices_include_tax']);
        });
    }
};
