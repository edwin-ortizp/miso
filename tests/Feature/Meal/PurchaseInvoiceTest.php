<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\MealPurchaseShow;
use App\Livewire\Meal\PurchaseInvoice;
use App\Models\Country;
use App\Models\Purchase;
use App\Models\ShoppingItem;
use App\Models\ShoppingItemPrice;
use App\Models\Store;
use App\Models\Tax;
use App\Models\User;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** CHG-204 y CHG-205: factura de compra con impuestos, borrador, confirmación y anulación. */
class PurchaseInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private ShoppingItem $item;

    private Store $exito;

    private Store $d1;

    private Tax $iva19;

    private Tax $iva5;

    private Tax $bag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->item = ShoppingItem::create(['name' => 'Leche', 'base_unit' => 'unit', 'stock' => 0, 'to_buy' => 0, 'status' => 'available']);
        $this->exito = Store::create(['name' => 'Éxito']);
        $this->d1 = Store::create(['name' => 'D1']);
        $this->iva19 = Tax::where('code', 'IVA19')->first();
        $this->iva5 = Tax::where('code', 'IVA5')->first();
        $this->bag = Tax::where('code', 'INCBOL')->first();
    }

    private function invoice(?string $id = null)
    {
        return Livewire::test(PurchaseInvoice::class, $id ? ['purchase' => $id] : []);
    }

    public function test_pages_render_for_create_edit_and_detail(): void
    {
        $this->get(route('meals.purchases.create'))->assertOk()->assertSee('Agrega el primer producto')->assertSee('Proveedor');
        $draft = app(PurchaseRecorder::class)->saveDraft(['store_id' => $this->exito->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'packages' => 1, 'unit_price' => 1190, 'tax_ids' => [$this->iva19->id]]]]);
        $this->get(route('meals.purchases.edit', $draft->id))->assertOk()->assertSee('Editar borrador')->assertSee('Confirmar compra');
        $this->get(route('meals.purchases.show', $draft->id))->assertOk()->assertSee('IVA general (19 %)')->assertSee('Subtotal sin impuestos');
    }

    public function test_user_example_entering_final_price_and_then_removing_fixed_tax(): void
    {
        $b = Tax::create(['name' => 'Impuesto B', 'code' => 'B5', 'country_code' => 'CO', 'type' => 'percent', 'rate' => 5]);
        $f = Tax::create(['name' => 'Fijo', 'code' => 'F500', 'country_code' => 'CO', 'type' => 'fixed', 'amount' => 500, 'currency' => 'COP']);
        $component = $this->invoice()->set('storeId', $this->exito->id)->call('addLine')
            ->set('lines.0.product', $this->item->id)->set('lines.0.packages', 3)
            ->set('lines.0.tax_ids', [$this->iva19->id, $b->id, $f->id])
            ->set('lines.0.gross', 12900)
            ->assertSet('lines.0.net', '10000')
            ->assertViewHas('totals', fn ($t) => $t['subtotal'] === 30000.0 && $t['tax_total'] === 8700.0 && $t['total'] === 38700.0);
        $component->set('lines.0.tax_ids', [$this->iva19->id, $b->id])
            ->assertSet('lines.0.net', '10000')->assertSet('lines.0.gross', '12400');
        $component->set('lines.0.net', 20000)->assertSet('lines.0.gross', '24800')
            ->set('lines.0.packages', 2)->assertViewHas('totals', fn ($t) => $t['total'] === 49600.0);
    }

    public function test_draft_has_no_inventory_or_prices_and_confirm_applies_them(): void
    {
        $variant = $this->item->variants()->create(['content' => 1]);
        $this->invoice()->set('storeId', $this->exito->id)->call('addLine')
            ->set('lines.0.product', $this->item->id.':'.$variant->id)->set('lines.0.packages', 2)->set('lines.0.gross', 5000)
            ->call('saveDraft')->assertHasNoErrors();
        $purchase = Purchase::sole();
        $this->assertSame([Purchase::DRAFT, 0.0, 0], [$purchase->status, $this->item->fresh()->stock, ShoppingItemPrice::count()]);

        $this->invoice($purchase->id)->call('confirm')->assertHasNoErrors();
        $this->assertSame([Purchase::CONFIRMED, 2.0, 1], [$purchase->fresh()->status, $this->item->fresh()->stock, ShoppingItemPrice::count()]);
    }

    public function test_measured_item_without_presentation_can_be_saved_but_cannot_be_confirmed(): void
    {
        $oil = ShoppingItem::create(['name' => 'Aceite vegetal', 'base_unit' => 'ml', 'stock' => 0, 'to_buy' => 0, 'status' => 'available']);
        $this->invoice()->set('storeId', $this->d1->id)->call('addLine')
            ->set('lines.0.product', $this->item->id)->set('lines.0.gross', 800)
            ->call('addLine')->set('lines.1.product', $oil->id)->set('lines.1.gross', 6750)
            ->assertSee('Elige una presentación con contenido para confirmar.')
            ->call('saveDraft')->assertHasNoErrors();
        $draft = Purchase::sole();
        $this->invoice($draft->id)->call('confirm')->assertHasErrors(['lines.1.packages']);
        $this->assertSame(Purchase::DRAFT, $draft->fresh()->status);
        $this->assertSame(0.0, $oil->fresh()->stock);
        $this->assertSame(0.0, $this->item->fresh()->stock);
        $this->assertSame(0, ShoppingItemPrice::count());

        $bottle = $oil->variants()->create(['content' => 900, 'packaging' => 'botella']);
        $this->invoice($draft->id)->set('lines.1.product', $oil->id.':'.$bottle->id)
            ->set('lines.1.gross', 6750)->call('confirm')->assertHasNoErrors();

        $this->assertSame(Purchase::CONFIRMED, $draft->fresh()->status);
        $this->assertSame(900.0, $oil->fresh()->stock);
        $this->assertSame(1.0, $this->item->fresh()->stock);
    }

    public function test_repaired_presentation_allows_confirming_saved_draft_via_recorder(): void
    {
        $pack = $this->item->variants()->create(['packaging' => 'caja']);
        $recorder = app(PurchaseRecorder::class);
        $draft = $recorder->saveDraft(['store_id' => $this->exito->id, 'purchased_at' => '2026-11-01 10:00:00',
            'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'shopping_item_variant_id' => $pack->id, 'packages' => 2, 'unit_price' => 9000]]]);
        $this->assertSame(0.0, (float) $draft->lines->sole()->stock_added);

        $pack->update(['content' => 6]);
        $recorder->confirm($draft->id);

        $this->assertSame(Purchase::CONFIRMED, $draft->fresh()->status);
        $this->assertSame(12.0, $this->item->fresh()->stock);
        $this->assertSame(12.0, (float) $draft->fresh('lines')->lines->sole()->stock_added);
    }

    public function test_last_price_is_per_supplier_and_only_from_confirmed_purchases(): void
    {
        $recorder = app(PurchaseRecorder::class);
        $make = fn (Store $store, float $gross, bool $confirm) => tap($recorder->saveDraft(['store_id' => $store->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'packages' => 1, 'unit_price' => $gross]]]), fn ($p) => $confirm ? $recorder->confirm($p->id) : null);
        $make($this->exito, 5000, true);
        $make($this->d1, 5400, true);
        $make($this->exito, 9999, false); // borrador: no alimenta el histórico

        $this->assertSame(5000.0, $this->item->lastPurchasePrice($this->exito->id)['unit_price_gross']);
        $this->assertSame(5400.0, $this->item->lastPurchasePrice($this->d1->id)['unit_price_gross']);
        $other = Store::create(['name' => 'Ara']);
        $this->assertNull($this->item->lastPurchasePrice($other->id));

        $invoice = $this->invoice()->set('storeId', $this->d1->id)->call('addLine')->set('lines.0.product', $this->item->id)
            ->assertSet('lines.0.gross', '5400')->assertSee('Último precio en D1');
        $field = \App\Support\Ui\FieldIdentity::for('lines.0.gross', 'Precio con impuestos');
        $invoice->assertSeeHtml('aria-describedby="'.$field.'-help"')
            ->assertSeeHtml('id="'.$field.'-help" class="md-supporting-text">Último precio en D1: $ 5.400</p>');
        $this->invoice()->set('storeId', $other->id)->call('addLine')->set('lines.0.product', $this->item->id)
            ->assertSet('lines.0.gross', '')->assertSee('Sin compras previas en Ara');
    }

    public function test_product_taxes_preload_filtered_by_supplier_country_and_change_on_supplier_switch(): void
    {
        Country::insertOrIgnore(['code' => 'MX', 'name' => 'México']);
        $mx = Tax::create(['name' => 'IVA MX', 'code' => 'IVA16', 'country_code' => 'MX', 'type' => 'percent', 'rate' => 16]);
        $this->item->taxes()->attach([$this->iva19->id, $this->bag->id, $mx->id]);
        $mexican = Store::create(['name' => 'Oxxo', 'country_code' => 'MX']);

        $component = $this->invoice()->set('storeId', $this->exito->id)->call('addLine')->set('lines.0.product', $this->item->id)
            ->assertSet('lines.0.tax_ids', fn ($ids) => collect($ids)->sort()->values()->all() === collect([$this->iva19->id, $this->bag->id])->sort()->values()->all())
            ->assertViewHas('taxOptions', fn ($options) => array_key_exists($this->iva19->id, $options) && ! array_key_exists($mx->id, $options));
        $component->set('storeId', $mexican->id)->assertSet('lines.0.tax_ids', [])->assertSee('Quitamos impuestos que no aplican en México');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PurchaseRecorder::class)->saveDraft(['store_id' => $mexican->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'packages' => 1, 'unit_price' => 100, 'tax_ids' => [$this->iva19->id]]]]);
    }

    public function test_lines_without_taxes_with_percent_fixed_and_mixed(): void
    {
        $rows = [
            [[], 4500, 4500, 0],
            [[$this->iva19->id], 11900, 10000, 1900],
            [[$this->iva19->id, $this->iva5->id], 12400, 10000, 2400],
            [[$this->bag->id], 1073, 1000, 73],
            [[$this->iva19->id, $this->bag->id], 1263, 1000, 263],
        ];
        $lines = [];
        foreach ($rows as [$taxes, $gross]) {
            $lines[] = ['shopping_item_id' => $this->item->id, 'packages' => 2, 'unit_price' => $gross, 'tax_ids' => $taxes];
        }
        $purchase = app(PurchaseRecorder::class)->saveDraft(['store_id' => $this->exito->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(), 'lines' => $lines]);
        foreach ($purchase->lines->values() as $index => $line) {
            [, $gross, $net, $tax] = $rows[$index];
            $this->assertSame([(float) $net, (float) $gross, $tax * 2.0], [(float) $line->unit_price_net, (float) $line->unit_price_gross, (float) $line->line_tax]);
        }
        $this->assertSame((float) $purchase->lines->sum('line_total'), (float) $purchase->total);
        $this->assertSame((float) $purchase->lines->sum('line_net') + (float) $purchase->tax_total, (float) $purchase->total);
        $this->assertSame(3800.0 + 3800.0 + 380.0, collect($purchase->taxBreakdown())->firstWhere('code', 'IVA19')['value']);
    }

    public function test_catalog_changes_do_not_alter_confirmed_invoices(): void
    {
        $purchase = app(PurchaseRecorder::class)->saveDraft(['store_id' => $this->exito->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'packages' => 1, 'unit_price' => 11900, 'tax_ids' => [$this->iva19->id]]]]);
        app(PurchaseRecorder::class)->confirm($purchase->id);
        $this->iva19->update(['rate' => 25, 'name' => 'IVA cambiado']);

        $line = $purchase->fresh('lines.taxes')->lines->sole();
        $this->assertSame(['IVA general', 19.0, '1900.00', '10000.00'], [$line->taxes->sole()->name, $line->taxes->sole()->rate, $line->taxes->sole()->line_value, $line->unit_price_net]);
        Livewire::test(MealPurchaseShow::class, ['purchase' => $purchase->id])->assertSee('IVA general (19 %)')->assertDontSee('IVA cambiado');
    }

    public function test_quick_product_creation_from_the_invoice_selects_it_with_taxes(): void
    {
        $this->invoice()->set('storeId', $this->exito->id)->call('addLine')
            ->call('openQuickProduct', 0, 'Queso campesino')->assertSet('showQuickProduct', true)->assertSet('quickProduct.name', 'Queso campesino')
            ->set('quickProduct.tax_ids', [$this->iva5->id])->call('saveQuickProduct')->assertHasNoErrors()
            ->assertSet('showQuickProduct', false)
            ->assertSet('lines.0.product', ShoppingItem::where('name', 'Queso campesino')->sole()->id)
            ->assertSet('lines.0.tax_ids', [$this->iva5->id]);
        $this->assertSame(['IVA5'], ShoppingItem::where('name', 'Queso campesino')->sole()->taxes->pluck('code')->all());
    }

    public function test_duplicate_line_gets_its_own_id(): void
    {
        $component = $this->invoice()->set('storeId', $this->exito->id)->call('addLine')->set('lines.0.product', $this->item->id)
            ->set('lines.0.gross', 1190)->set('lines.0.tax_ids', [$this->iva19->id])->call('saveDraft')->assertHasNoErrors();
        $purchase = Purchase::sole();
        $this->invoice($purchase->id)->call('duplicateLine', 0)
            ->assertSet('lines.1.id', null)->assertSet('lines.1.tax_ids', [$this->iva19->id])
            ->set('lines.1.packages', 3)->assertSet('lines.0.packages', '1')
            ->call('saveDraft')->assertHasNoErrors();
        $this->assertCount(2, $purchase->fresh('lines')->lines->pluck('id')->unique());
    }

    public function test_unit_follows_presentation_and_price_hint_follows_supplier(): void
    {
        $bag = $this->item->variants()->create(['content' => 6, 'packaging' => 'bolsa']);
        $oil = ShoppingItem::create(['name' => 'Aceite', 'base_unit' => 'ml', 'stock' => 0, 'to_buy' => 0, 'status' => 'available']);
        $this->invoice()->call('addLine')->set('lines.0.product', $this->item->id.':'.$bag->id)->assertSee('Elige el proveedor')
            ->assertViewHas('units', fn ($units) => $units[$this->item->id]['label'] === 'und'
                && $units[$this->item->id.':'.$bag->id] == ['label' => 'bolsa', 'content' => 6, 'base' => 'unit'] && $units[$oil->id]['content'] === null)
            ->set('storeId', $this->d1->id)->assertSee('Sin compras previas en D1')->assertDontSee('Elige el proveedor para ver el último')
            ->set('lines.0.gross', 5000)->set('storeId', $this->exito->id)->assertSet('lines.0.gross', '5000')->assertSee('Sin compras previas en Éxito');
    }

    public function test_confirmed_cannot_be_edited_and_void_reverts_inventory(): void
    {
        $purchase = app(PurchaseRecorder::class)->saveDraft(['store_id' => $this->exito->id, 'purchased_at' => '2026-11-01 10:00:00', 'operation_key' => (string) \Illuminate\Support\Str::uuid(),
            'lines' => [['shopping_item_id' => $this->item->id, 'packages' => 4, 'unit_price' => 100]]]);
        app(PurchaseRecorder::class)->confirm($purchase->id);
        $this->assertSame(4.0, $this->item->fresh()->stock);
        $this->get(route('meals.purchases.edit', $purchase->id))->assertForbidden();

        Livewire::test(MealPurchaseShow::class, ['purchase' => $purchase->id])->call('void')->assertHasNoErrors();
        $this->assertSame([Purchase::VOIDED, 0.0], [$purchase->fresh()->status, $this->item->fresh()->stock]);
        $this->assertNull($this->item->lastPurchasePrice($this->exito->id));
    }

    public function test_validation_requires_supplier_product_and_price(): void
    {
        $this->invoice()->call('saveDraft')->assertHasErrors(['storeId', 'lines']);
        $this->invoice()->set('storeId', $this->exito->id)->call('addLine')->call('saveDraft')->assertHasErrors(['lines.0.product', 'lines.0.gross']);
        $this->assertSame(0, Purchase::count());
    }
}
