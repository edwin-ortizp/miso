<?php

namespace Tests\Unit;

use App\Services\Meal\PurchaseTaxCalculator as Calc;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** CHG-204: los mismos vectores viven en tests/js/purchase-tax.test.js (paridad JS/PHP). */
class PurchaseTaxCalculatorTest extends TestCase
{
    private const A = ['id' => 'a', 'code' => 'A', 'type' => 'percent', 'rate' => 19];

    private const B = ['id' => 'b', 'code' => 'B', 'type' => 'percent', 'rate' => 5];

    private const F = ['id' => 'f', 'code' => 'F', 'type' => 'fixed', 'amount' => 500];

    private const G = ['id' => 'g', 'code' => 'G', 'type' => 'fixed', 'amount' => 73];

    public function test_user_example_from_net(): void
    {
        $r = Calc::fromNet(10000, [self::A, self::B, self::F], 3, 0);
        $this->assertSame([10000.0, 2900.0, 12900.0], [$r['unit_net'], $r['unit_tax'], $r['unit_gross']]);
        $this->assertSame([30000.0, 8700.0, 38700.0], [$r['line_net'], $r['line_tax'], $r['line_total']]);
        $this->assertSame([1900.0, 500.0, 500.0], array_column($r['taxes'], 'unit_value'));
        $this->assertSame([5700.0, 1500.0, 1500.0], array_column($r['taxes'], 'line_value'));
    }

    public function test_user_example_from_gross_gives_same_values(): void
    {
        $this->assertSame(Calc::fromNet(10000, [self::A, self::B, self::F], 3, 0), Calc::fromGross(12900, [self::A, self::B, self::F], 3, 0));
    }

    public function test_removing_fixed_tax_keeps_net(): void
    {
        $r = Calc::fromGross(12900, [self::A, self::B, self::F], 3, 0);
        $after = Calc::fromNet($r['unit_net'], [self::A, self::B], 3, 0);
        $this->assertSame([10000.0, 12400.0], [$after['unit_net'], $after['unit_gross']]);
    }

    public static function scenarios(): array
    {
        return [
            'sin impuestos' => [[], 4500, 4500, 0],
            'un porcentual' => [[self::A], 10000, 11900, 1900],
            'dos porcentuales' => [[self::A, self::B], 10000, 12400, 2400],
            'un fijo' => [[self::F], 10000, 10500, 500],
            'dos fijos' => [[self::F, self::G], 10000, 10573, 573],
            'mixto' => [[self::A, self::G], 1000, 1263, 263],
        ];
    }

    #[DataProvider('scenarios')]
    public function test_scenarios_both_directions(array $taxes, float $net, float $gross, float $tax): void
    {
        $forward = Calc::fromNet($net, $taxes, 2, 0);
        $this->assertSame([$gross, $tax], [$forward['unit_gross'], $forward['unit_tax']]);
        $this->assertSame(Calc::fromGross($gross, $taxes, 2, 0), $forward);
    }

    public function test_quantity_change_recomputes_line(): void
    {
        $r = Calc::fromNet(10000, [self::A, self::F], 5, 0);
        $this->assertSame([50000.0, 12000.0, 62000.0], [$r['line_net'], $r['line_tax'], $r['line_total']]);
        $half = Calc::fromNet(10000, [self::A, self::F], 0.5, 0);
        $this->assertSame([5000.0, 1200.0, 6200.0], [$half['line_net'], $half['line_tax'], $half['line_total']]);
    }

    public function test_reverse_rounding_is_exact_and_never_double_counts(): void
    {
        foreach ([9999, 1, 12345.67, 3333.33] as $gross) {
            foreach ([0, 2] as $precision) {
                $r = Calc::fromGross($gross, [self::A, self::B, self::G], 7, $precision);
                $this->assertSame(round($gross, 2), $r['unit_gross'], "bruto {$gross} p{$precision}");
                $this->assertEqualsWithDelta($r['unit_gross'], $r['unit_net'] + $r['unit_tax'], 0.000001);
                $this->assertEqualsWithDelta($r['line_total'], $r['line_net'] + array_sum(array_column($r['taxes'], 'line_value')), 0.000001);
            }
        }
    }

    public function test_document_totals_group_by_tax_and_match_lines(): void
    {
        $l1 = Calc::fromNet(10000, [self::A, self::F], 3, 0);
        $l2 = Calc::fromNet(2000, [self::A], 2, 0);
        $l3 = Calc::fromNet(500, [], 1, 0);
        $t = Calc::totals([$l1, $l2, $l3]);
        $this->assertSame(34500.0, $t['subtotal']);
        $this->assertSame([['id' => 'a', 'code' => 'A', 'name' => null, 'value' => 6460.0], ['id' => 'f', 'code' => 'F', 'name' => null, 'value' => 1500.0]], $t['taxes']);
        $this->assertSame(7960.0, $t['tax_total']);
        $this->assertSame($l1['line_total'] + $l2['line_total'] + $l3['line_total'], $t['total']);
    }
}
