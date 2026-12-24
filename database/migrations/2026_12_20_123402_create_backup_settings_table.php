<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One row: when the nightly backup runs, and when administrators are warned about the disk (M11).
        Schema::create('backup_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nightly_time', 5)->default('03:00');
            $table->timestamp('nightly_time_changed_at')->nullable();
            $table->unsignedTinyInteger('disk_warning_percent')->default(80);
            $table->unsignedInteger('disk_warning_free_gigabytes')->default(10);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_settings');
    }
};
