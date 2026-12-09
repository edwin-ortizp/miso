<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\MealShopping;
use App\Mcp\Servers\LifeTrackerServer;
use App\Mcp\Tools\Shopping\MarkPurchasedTool;
use App\Models\Purchase;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class QuickPurchaseRetirementTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_list_removal_preserves_stock_catalog_and_history(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other);
        $foreign = ShoppingItem::create(['name' => 'Producto ajeno', 'base_unit' => 'unit', 'status' => 'available', 'stock' => 4, 'next_purchase' => true]);
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = ShoppingItem::create(['name' => 'Pan en lista', 'base_unit' => 'unit', 'status' => 'available', 'stock' => 2, 'next_purchase' => true, 'to_buy' => 3]);

        Livewire::test(MealShopping::class)
            ->assertSee('Registrar compra')
            ->assertSee(route('meals.purchases.create'))
            ->assertSee('Quitar Pan en lista de la lista')
            ->assertDontSee('Marcar como comprado')
            ->call('removeFromList', $foreign->id)
            ->call('removeFromList', $item->id)
            ->assertDontSee('Quitar Pan en lista de la lista');

        $this->assertFalse($item->fresh()->next_purchase);
        $this->assertSame(3.0, $item->fresh()->to_buy);
        $this->assertSame(2.0, $item->fresh()->stock);
        $this->assertTrue(ShoppingItem::withoutGlobalScopes()->findOrFail($foreign->id)->next_purchase);
        $this->assertNoPurchaseWrites();
    }

    public function test_legacy_purchase_rejects_missing_quantity_and_unknown_conversion(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $unit = ShoppingItem::create(['name' => 'Manzana', 'base_unit' => 'unit', 'status' => 'available', 'stock' => 2, 'next_purchase' => true, 'to_buy' => 0]);
        $bulk = ShoppingItem::create(['name' => 'Arroz', 'base_unit' => 'g', 'status' => 'available', 'stock' => 200, 'next_purchase' => true, 'to_buy' => 1]);
        $variant = $bulk->variants()->create(['packaging' => 'bolsa']);
        $store = Store::create(['name' => 'D1']);

        LifeTrackerServer::actingAs($user)->tool(MarkPurchasedTool::class, ['item_id' => $unit->id])->assertHasErrors();
        LifeTrackerServer::actingAs($user)->tool(MarkPurchasedTool::class, ['item_id' => $bulk->id, 'variant_id' => $variant->id, 'packages' => 1, 'store' => $store->name, 'amount_paid' => 5000])->assertHasErrors();

        $unit->variants()->create(['packaging' => 'caja', 'content' => 2]);
        $unit->variants()->create(['packaging' => 'bolsa', 'content' => 6]);
        LifeTrackerServer::actingAs($user)->tool(MarkPurchasedTool::class, ['item_id' => $unit->id, 'packages' => 1])->assertHasErrors();

        $this->assertNoPurchaseWrites();
        $this->assertSame(2.0, $unit->fresh()->stock);
        $this->assertSame(200.0, $bulk->fresh()->stock);
        $this->assertTrue($unit->fresh()->next_purchase);
        $this->assertTrue($bulk->fresh()->next_purchase);
    }

    public function test_valid_legacy_purchase_uses_positive_list_quantity_and_retries_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = ShoppingItem::create(['name' => 'Pan', 'base_unit' => 'unit', 'status' => 'available', 'stock' => 0, 'next_purchase' => true, 'to_buy' => 3]);
        $input = ['item_id' => $item->id, 'operation_key' => (string) Str::uuid()];

        LifeTrackerServer::actingAs($user)->tool(MarkPurchasedTool::class, $input)->assertOk();
        LifeTrackerServer::actingAs($user)->tool(MarkPurchasedTool::class, $input)->assertOk();

        $this->assertSame(Purchase::CONFIRMED, Purchase::sole()->status);
        $this->assertSame(3.0, $item->fresh()->stock);
        $this->assertFalse($item->fresh()->next_purchase);
    }

    private function assertNoPurchaseWrites(): void
    {
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('meal_inventory_operations', 0);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
        $this->assertDatabaseCount('shopping_item_prices', 0);
    }
}
