<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tablet that made a status change, such as a guest cancelling their pending order (M8).
 * Staff changes keep changed_by_user_id; the entry created with the order has neither.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->foreignId('changed_by_device_id')->nullable()->after('changed_by_user_id')
                ->constrained('devices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('changed_by_device_id');
        });
    }
};
