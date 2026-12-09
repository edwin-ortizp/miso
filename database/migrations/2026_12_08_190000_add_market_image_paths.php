<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meal_categories', fn (Blueprint $table) => $table->string('image_path')->nullable());
        Schema::table('shopping_items', fn (Blueprint $table) => $table->string('photo_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('shopping_items', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        Schema::table('meal_categories', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
