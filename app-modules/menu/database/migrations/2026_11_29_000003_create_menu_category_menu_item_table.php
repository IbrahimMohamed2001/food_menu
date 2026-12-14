<?php

// 000003

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_category_menu_item', function (Blueprint $table) {
            $table->foreignId('menu_category_id')->constrained('menu_categories')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->index()->constrained('menu_items')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);

            $table->primary(['menu_category_id', 'menu_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_category_menu_item');
    }
};
