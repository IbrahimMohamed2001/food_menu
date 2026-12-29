<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The hotel's charges (M13). Rates are in basis points (1400 means 14%) and the fee in minor units.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('service_charge_rate')->default(0);
            $table->unsignedSmallInteger('tax_rate')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->boolean('prices_include_tax')->default(false);
            $table->boolean('is_service_charge_taxed')->default(false);
            $table->boolean('is_delivery_fee_taxed')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('food_ordering_settings', function (Blueprint $table) {
            $table->dropColumn([
                'service_charge_rate',
                'tax_rate',
                'delivery_fee',
                'prices_include_tax',
                'is_service_charge_taxed',
                'is_delivery_fee_taxed',
            ]);
        });
    }
};
