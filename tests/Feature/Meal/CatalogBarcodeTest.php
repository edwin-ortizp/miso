<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\InventoryMovementCreate;
use App\Livewire\Meal\MealShopping;
use App\Livewire\Meal\PurchaseInvoice;
use App\Models\ShoppingItem;
use App\Models\User;
use App\Services\Meal\CatalogBarcode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogBarcodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_codes_keep_their_text_and_only_valid_global_codes_can_be_padded(): void
    {
        $this->assertSame(['036000291452', '0036000291452', '00036000291452'], CatalogBarcode::equivalents('0036000291452'));
        $this->assertSame(['00001'], CatalogBarcode::equivalents('00001'));
        $this->assertSame([], CatalogBarcode::equivalents('036000291453'));
        $this->assertSame([], CatalogBarcode::equivalents('https://example.test/036000291452'));
        $this->assertSame(['2012345678903'], CatalogBarcode::equivalents('2012345678903'));
    }

    public function test_lookup_is_read_only_and_explicit_addition_only_adds_once(): void
    {
        $this->actingAs(User::factory()->create());
        $foreign = $this->product('Ajeno', '0036000291452');
        $this->actingAs(User::factory()->create());
        $oil = $this->product('Aceite comprobado', '036000291452');
        $target = $oil->variants()->sole();

        $dialog = Livewire::test(MealShopping::class)->call('openForm')
            ->call('findMarketBarcode', '0036000291452')
            ->assertSee('Presentación encontrada')->assertSee($oil->name)->assertDontSee('Ajeno');

        $this->assertFalse($oil->fresh()->next_purchase);
        $dialog->call('addMarketBarcodeProduct', $foreign->variants()->withoutGlobalScopes()->sole()->id)
            ->call('addMarketBarcodeProduct', $target->id)
            ->call('addMarketBarcodeProduct', $target->id)
            ->assertSee('En la lista');
        $this->assertTrue($oil->fresh()->next_purchase);
        $this->assertEquals(1, $oil->fresh()->to_buy);
        $this->assertEquals(30, $oil->fresh()->stock);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
    }

    public function test_duplicates_stay_ambiguous_and_unknown_codes_do_not_create_items(): void
    {
        $this->actingAs(User::factory()->create());
        $this->product('Aceite A', '036000291452');
        $this->product('Aceite B', '0036000291452');
        Livewire::test(MealShopping::class)->call('openForm')
            ->call('findMarketBarcode', '036000291452')->assertSee('Ese código coincide con varias presentaciones.')
            ->assertSee('Aceite A')->assertSee('Aceite B')
            ->call('findMarketBarcode', '000012')->assertSee('Ese código aún no está en tu catálogo.')
            ->call('findMarketBarcode', '0012345678902')->assertSee('Revisa el código e inténtalo de nuevo.');
        $this->assertSame(0, ShoppingItem::where('next_purchase', true)->count());
        $this->assertDatabaseCount('shopping_items', 2);
    }


    public function test_count_scan_fills_only_a_blank_row_and_preserves_explicit_zero_when_rescanned(): void
    {
        $this->actingAs(User::factory()->create());
        $item = $this->product('Aceite', '036000291452');
        $variant = $item->variants()->sole();

        Livewire::test(InventoryMovementCreate::class, ['mode' => 'count'])
            ->call('findMarketBarcode', '0036000291452')
            ->assertSet('movementLines.0.item', '')
            ->call('addCountBarcodeProduct', $variant->id)
            ->assertSet('movementLines.0.item', $item->id)
            ->assertSet('movementLines.0.quantity', '')
            ->set('movementLines.0.quantity', '0')
            ->call('addCountBarcodeProduct', $variant->id)
            ->assertSet('movementLines', [['item' => $item->id, 'quantity' => '0', 'direction' => 'in']]);

        $this->assertDatabaseCount('meal_inventory_movements', 0);
        $this->assertEquals(30, $item->fresh()->stock);
    }

    public function test_purchase_scan_prepares_exact_variant_without_a_purchase_or_stock_movement(): void
    {
        $this->actingAs(User::factory()->create());
        $item = $this->product('Aceite', '036000291452');
        $variant = $item->variants()->sole();

        Livewire::test(PurchaseInvoice::class)
            ->call('findMarketBarcode', '0036000291452')->assertCount('lines', 0)
            ->call('addPurchaseBarcodeProduct', $variant->id)
            ->assertSet('lines.0.product', $item->id.':'.$variant->id)
            ->set('lines.0.packages', '2')
            ->call('addPurchaseBarcodeProduct', $variant->id)
            ->assertCount('lines', 1)->assertSet('lines.0.packages', '2');
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
    }

    public function test_unknown_purchase_code_requires_explicit_creation_and_can_extend_existing_product(): void
    {
        $this->actingAs(User::factory()->create());
        $item = $this->product('Aceite', '036000291452');

        $invoice = Livewire::test(PurchaseInvoice::class)->call('findMarketBarcode', '5099900000000')
            ->call('prepareBarcodeProduct')->assertSet('quickProductBarcode', '5099900000000')
            ->assertSet('showQuickProduct', true)->assertCount('lines', 0);
        $this->assertDatabaseCount('shopping_item_variants', 1);
        $invoice->call('saveQuickProduct')->assertHasErrors(['quickProduct.content', 'quickProduct.packaging'])
            ->set('quickProduct.name', 'Aceite')->set('quickProduct.content', '1000')->set('quickProduct.packaging', 'botella')
            ->call('saveQuickProduct')->assertHasErrors(['quickProduct.name'])
            ->set('quickProduct.existing_item', $item->id)
            ->call('saveQuickProduct')->assertHasNoErrors()->assertSet('showQuickProduct', false)->assertCount('lines', 1);
        $variant = $item->variants()->where('barcode', '5099900000000')->sole();
        $invoice->assertSet('lines.0.product', $item->id.':'.$variant->id);
        $this->assertDatabaseCount('shopping_items', 1);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
    }

    private function product(string $name, string $barcode): ShoppingItem
    {
        $product = ShoppingItem::create([
            'name' => $name, 'base_unit' => 'ml', 'stock' => 30, 'status' => 'available',
        ]);
        $product->variants()->create(['barcode' => $barcode, 'content' => 500, 'packaging' => 'botella']);

        return $product;
    }
}
