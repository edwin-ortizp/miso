<?php

use Database\Seeders\ColombiaTaxCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CHG-202: catálogo global de impuestos por país (no pertenece a ningún usuario). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code', 20);
            $table->text('description')->nullable();
            $table->char('country_code', 2);
            $table->foreign('country_code')->references('code')->on('countries');
            $table->string('type', 10); // percent | fixed
            $table->decimal('rate', 9, 4)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['country_code', 'code']);
        });

        ColombiaTaxCatalog::seed();
    }

    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};
