<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['shopping_items', 'shopping_item_variants'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->text('photo_url')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['shopping_items', 'shopping_item_variants'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('photo_url'));
        }
    }
};
