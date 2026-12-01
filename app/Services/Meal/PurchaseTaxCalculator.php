<?php

namespace App\Services\Meal;

/**
 * CHG-204: cálculo de impuestos de una línea de compra, en ambos sentidos.
 *
 * Reglas (por unidad, N = neto, P = Σ tarifas porcentuales, F = Σ fijos):
 * - Cada impuesto porcentual se calcula sobre el mismo N, nunca sobre otro impuesto.
 * - Los fijos son un valor por unidad.
 * - Directo: bruto = N + Σ round(N·pᵢ) + F.
 * - Inverso: N' = (bruto − F)/(1+P); cada porcentual = round(N'·pᵢ); N = bruto − Σimpuestos
 *   (el residuo de redondeo lo absorbe N, así N + Σimpuestos = bruto exacto).
 * - Línea: cada valor por unidad × cantidad redondeado a 2 decimales; total = neto + impuestos.
 *
 * Es espejo exacto de resources/js/purchase-tax.js: cualquier cambio va en ambos.
 *
 * @phpstan-type TaxInput array{id?: ?string, type: string, rate?: ?float, amount?: ?float}
 */
class PurchaseTaxCalculator
{
    /**
     * @param  list<array>  $taxes  [{id, code, name, type: percent|fixed, rate, amount}]
     * @param  int  $precision  decimales de los impuestos por unidad (0 en COP, 2 en el resto)
     */
    public static function fromNet(float $net, array $taxes, float $quantity, int $precision = 2): array
    {
        $net = round($net, 2);
        $values = [];
        foreach ($taxes as $tax) {
            $values[] = self::isPercent($tax)
                ? round($net * (float) ($tax['rate'] ?? 0) / 100, $precision)
                : round((float) ($tax['amount'] ?? 0), 2);
        }

        return self::result($net, $taxes, $values, $quantity);
    }

    public static function fromGross(float $gross, array $taxes, float $quantity, int $precision = 2): array
    {
        $gross = round($gross, 2);
        $fixed = 0.0;
        $percent = 0.0;
        foreach ($taxes as $tax) {
            self::isPercent($tax) ? $percent += (float) ($tax['rate'] ?? 0) / 100 : $fixed += round((float) ($tax['amount'] ?? 0), 2);
        }
        $rawNet = max(0.0, ($gross - $fixed) / (1 + $percent));
        $values = [];
        foreach ($taxes as $tax) {
            $values[] = self::isPercent($tax)
                ? round($rawNet * (float) ($tax['rate'] ?? 0) / 100, $precision)
                : round((float) ($tax['amount'] ?? 0), 2);
        }
        $net = round($gross - array_sum($values), 2);

        return self::result($net, $taxes, $values, $quantity);
    }

    /** Totales del documento: subtotal, impuestos agrupados por impuesto, total de impuestos y total. */
    public static function totals(array $lines): array
    {
        $groups = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;
        foreach ($lines as $line) {
            $subtotal += $line['line_net'];
            $taxTotal += $line['line_tax'];
            foreach ($line['taxes'] as $tax) {
                $key = $tax['id'] ?? $tax['code'] ?? $tax['name'];
                $groups[$key] ??= ['id' => $tax['id'] ?? null, 'code' => $tax['code'] ?? null, 'name' => $tax['name'] ?? null, 'value' => 0.0];
                $groups[$key]['value'] = round($groups[$key]['value'] + $tax['line_value'], 2);
            }
        }

        return ['subtotal' => round($subtotal, 2), 'taxes' => array_values($groups), 'tax_total' => round($taxTotal, 2), 'total' => round($subtotal + $taxTotal, 2)];
    }

    private static function result(float $net, array $taxes, array $values, float $quantity): array
    {
        $lineTaxes = [];
        foreach ($taxes as $index => $tax) {
            $lineTaxes[] = array_merge($tax, ['unit_value' => $values[$index], 'line_value' => round($values[$index] * $quantity, 2)]);
        }
        $unitTax = round(array_sum($values), 2);
        $lineNet = round($net * $quantity, 2);
        $lineTax = round(array_sum(array_column($lineTaxes, 'line_value')), 2);

        return [
            'unit_net' => $net,
            'unit_tax' => $unitTax,
            'unit_gross' => round($net + $unitTax, 2),
            'line_net' => $lineNet,
            'line_tax' => $lineTax,
            'line_total' => round($lineNet + $lineTax, 2),
            'taxes' => $lineTaxes,
        ];
    }

    private static function isPercent(array $tax): bool
    {
        return ($tax['type'] ?? 'percent') === 'percent';
    }
}
