<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** CHG-203: el proveedor (tienda) tiene país y logo; el producto, impuestos habituales. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('countries')->insertOrIgnore(['code' => 'CO', 'name' => 'Colombia']);

        Schema::table('stores', function (Blueprint $table) {
            $table->char('country_code', 2)->default('CO')->after('normalized_name');
            $table->foreign('country_code')->references('code')->on('countries');
            $table->string('logo_path')->nullable()->after('country_code');
        });

        Schema::create('shopping_item_tax', function (Blueprint $table) {
            $table->foreignUuid('shopping_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('tax_id')->constrained()->cascadeOnDelete();
            $table->primary(['shopping_item_id', 'tax_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_item_tax');
        Schema::table('stores', function (Blueprint $table) {
            $table->dropForeign(['country_code']);
            $table->dropColumn(['country_code', 'logo_path']);
        });
    }
};
