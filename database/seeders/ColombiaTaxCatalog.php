<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Catálogo inicial de impuestos de Colombia (CHG-202).
 * Idempotente: solo inserta los códigos que no existen, sin pisar ediciones del administrador.
 * Fuentes 2026: Circular DIAN 000005 de 2025 (bolsas $73) y Resolución DIAN 0247 de 2025 (IBUA).
 */
class ColombiaTaxCatalog
{
    public const TAXES = [
        ['code' => 'IVA19', 'name' => 'IVA general', 'type' => 'percent', 'rate' => 19, 'description' => 'Tarifa general del impuesto sobre las ventas.'],
        ['code' => 'IVA5', 'name' => 'IVA reducido', 'type' => 'percent', 'rate' => 5, 'description' => 'Tarifa diferencial para bienes de la canasta familiar.'],
        ['code' => 'IVA0', 'name' => 'IVA exento o excluido', 'type' => 'percent', 'rate' => 0, 'description' => 'Productos exentos o excluidos de IVA.'],
        ['code' => 'INC8', 'name' => 'Impuesto nacional al consumo', 'type' => 'percent', 'rate' => 8, 'description' => 'Restaurantes, bares y servicios de comida.'],
        ['code' => 'UPA', 'name' => 'Impuesto a ultraprocesados comestibles', 'type' => 'percent', 'rate' => 20, 'description' => 'Alimentos ultraprocesados con alto contenido de azúcar, sodio o grasas.'],
        ['code' => 'INCBOL', 'name' => 'Impuesto a la bolsa plástica', 'type' => 'fixed', 'amount' => 73, 'description' => 'Valor por bolsa en 2026.'],
        ['code' => 'IBUA5', 'name' => 'Bebidas azucaradas (5 a 9 g)', 'type' => 'fixed', 'amount' => 40, 'description' => 'Valor por cada 100 ml con 5 a menos de 9 g de azúcar. Ajusta el valor en la línea según el volumen.'],
        ['code' => 'IBUA9', 'name' => 'Bebidas azucaradas (9 g o más)', 'type' => 'fixed', 'amount' => 68, 'description' => 'Valor por cada 100 ml con 9 g o más de azúcar. Ajusta el valor en la línea según el volumen.'],
    ];

    public static function seed(): void
    {
        DB::table('countries')->insertOrIgnore(['code' => 'CO', 'name' => 'Colombia']);
        $existing = DB::table('taxes')->where('country_code', 'CO')->pluck('code')->all();
        $now = now();

        foreach (self::TAXES as $tax) {
            if (in_array($tax['code'], $existing, true)) {
                continue;
            }
            DB::table('taxes')->insert([
                'id' => (string) Str::uuid(),
                'name' => $tax['name'],
                'code' => $tax['code'],
                'description' => $tax['description'],
                'country_code' => 'CO',
                'type' => $tax['type'],
                'rate' => $tax['rate'] ?? null,
                'amount' => $tax['amount'] ?? null,
                'currency' => $tax['type'] === 'fixed' ? 'COP' : null,
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
