<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CHG-204: la compra tiene estado (borrador, confirmada, anulada), totales con impuestos
 * y cada línea guarda el snapshot de sus impuestos. Las compras existentes quedan confirmadas sin impuestos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('status', 12)->default('confirmed')->after('store_id')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->decimal('subtotal', 14, 2)->nullable();
            $table->decimal('tax_total', 14, 2)->nullable();
            $table->decimal('total', 14, 2)->nullable();
        });

        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->decimal('unit_price_net', 14, 2)->nullable();
            $table->decimal('unit_price_gross', 14, 2)->nullable();
            $table->decimal('line_net', 14, 2)->nullable();
            $table->decimal('line_tax', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->nullable();
        });

        Schema::create('purchase_line_taxes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_line_id')->constrained()->cascadeOnDelete();
            $table->uuid('tax_id')->nullable()->index();
            $table->string('code', 20)->nullable();
            $table->string('name');
            $table->string('type', 10);
            $table->decimal('rate', 9, 4)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->decimal('unit_value', 14, 2);
            $table->decimal('line_value', 14, 2);
            $table->unsignedSmallInteger('position')->default(0);
        });

        DB::table('purchase_lines')->whereNotNull('unit_price')->update([
            'unit_price_net' => DB::raw('unit_price'),
            'unit_price_gross' => DB::raw('unit_price'),
            'line_net' => DB::raw('ROUND(unit_price * packages, 2)'),
            'line_total' => DB::raw('ROUND(unit_price * packages, 2)'),
        ]);
        foreach (DB::table('purchases')->pluck('id') as $id) {
            $sum = (float) DB::table('purchase_lines')->where('purchase_id', $id)->sum('line_total');
            DB::table('purchases')->where('id', $id)->update([
                'subtotal' => $sum, 'tax_total' => 0, 'total' => $sum,
                'confirmed_at' => DB::raw('created_at'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_line_taxes');
        Schema::table('purchase_lines', fn (Blueprint $table) => $table->dropColumn(['unit_price_net', 'unit_price_gross', 'line_net', 'line_tax', 'line_total']));
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'confirmed_at', 'voided_at', 'subtotal', 'tax_total', 'total']);
        });
    }
};
