<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CHG-200: barrio y detalles de la dirección (apto, torre, indicaciones) de un contacto. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relationships', function (Blueprint $table) {
            $table->string('neighborhood', 120)->nullable()->after('address');
            $table->string('address_details', 255)->nullable()->after('neighborhood');
        });
    }

    public function down(): void
    {
        Schema::table('relationships', function (Blueprint $table) {
            $table->dropColumn(['neighborhood', 'address_details']);
        });
    }
};
