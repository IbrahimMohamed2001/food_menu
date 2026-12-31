<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // For the dashboard and the date filter on the Orders screen (M15): orders are kept for good.
        Schema::table('orders', function (Blueprint $table) {
            $table->index('created_at');
        });

        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->index(['new_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });

        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->dropIndex(['new_status', 'created_at']);
        });
    }
};
