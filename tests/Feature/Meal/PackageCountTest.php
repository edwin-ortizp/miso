<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\InventoryMovementCreate;
use App\Livewire\Meal\MealProductCompare;
use App\Mcp\Tools\Shopping\UpdateShoppingItemTool;
use App\Models\Country;
use App\Models\MealInventoryOperation;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Livewire\Livewire;
use Tests\TestCase;

class PackageCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_count_records_individual_containers_not_whole_six_pack(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Gaseosa', 'stock' => 1980, 'base_unit' => 'ml']);
        $pack = $item->variants()->create(['content' => 1980, 'units_per_pack' => 6, 'packaging' => 'caja']);
        $form = Livewire::test(InventoryMovementCreate::class, ['mode' => 'count'])
            ->set('movementLines.0.item', $item->id)->call('openPackages', 0)
            ->assertSet('packages.0.variant_id', $pack->id)
            ->call('applyPackages')->assertHasErrors('packages')
            ->set('packages.0.whole', '2')->call('setPackagePercent', 0, 50)->call('applyPackages')
            ->assertHasNoErrors()->assertSee('Aprox.')->assertSet('movementLines.0.quantity', '825.000');
        $form->call('saveMovement')->assertHasNoErrors()->assertRedirect();
        $this->assertEquals(825, $item->fresh()->stock);
        $line = MealInventoryOperation::where('document_type', 'count')->sole()->document_lines[0];
        $this->assertTrue($line['package_count']['estimated']);
        $this->assertEquals(50, $line['package_count']['packages'][0]['percent']);
        $this->assertEquals(1980, $line['package_count']['packages'][0]['pack_content']);
    }

    public function test_mcp_uses_same_conversion_and_idempotency(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Leche en polvo', 'stock' => 400, 'base_unit' => 'g']);
        $bag = $item->variants()->create(['content' => 400, 'packaging' => 'bolsa']);
        $args = [
            'item_id' => $item->id, 'operation_key' => (string) Str::uuid(),
            'count_packages' => [['variant_id' => $bag->id, 'percent' => 50]],
        ];
        $tool = app(UpdateShoppingItemTool::class);
        $tool->handle(new Request($args));
        $tool->handle(new Request($args));
        $this->assertEquals(200, $item->fresh()->stock);
        $this->assertCount(1, MealInventoryOperation::where('document_type', 'count')->get());
    }

    public function test_price_recording_reuses_exact_pack_across_stores_but_does_not_overwrite_a_different_pack(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Leche', 'base_unit' => 'ml']);
        Store::create(['name' => 'Ara']);
        Store::create(['name' => 'Éxito']);
        $tool = app(UpdateShoppingItemTool::class);
        $common = ['item_id' => $item->id, 'brand' => 'Prueba', 'content' => 1000, 'content_unit' => 'ml', 'price' => 5000];
        $bottle = $common + ['packaging' => 'botella', 'units_per_pack' => 1];
        $tool->handle(new Request($bottle + ['store' => 'Ara']));
        $tool->handle(new Request($bottle + ['store' => 'Éxito']));
        $tool->handle(new Request($common + ['store' => 'Ara', 'packaging' => 'caja', 'units_per_pack' => 2]));
        $this->assertCount(2, $item->variants);
        $this->assertCount(2, $item->variants->firstWhere('packaging', 'botella')->prices);
        $this->assertCount(1, $item->variants->firstWhere('packaging', 'caja')->prices);
    }

    public function test_comparison_ranks_by_base_content_but_keeps_unranked_prices_visible(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Crema dental', 'base_unit' => 'g']);
        $small = $item->variants()->create(['content' => 75, 'flavor' => 'Menta']);
        $large = $item->variants()->create(['content' => 150, 'flavor' => 'Fresca']);
        $unknown = $item->variants()->create(['flavor' => 'Clásica']);
        Country::firstOrCreate(['code' => 'US'], ['name' => 'Estados Unidos']);
        $store = Store::create(['name' => 'Tienda local', 'country_code' => 'CO']);
        $foreign = Store::create(['name' => 'Tienda externa', 'country_code' => 'US']);
        foreach ([[$small, $store, 4000], [$large, $store, 6000], [$unknown, $store, 1000], [$large, $foreign, 1]] as [$variant, $shop, $amount]) {
            $variant->prices()->create(['store_id' => $shop->id, 'amount' => $amount, 'observed_on' => now(), 'source' => 'manual', 'paid' => false]);
        }
        Livewire::test(MealProductCompare::class, ['item' => $item])
            ->assertSeeInOrder(['Más barata', 'Fresca', '$6.000', '$4.000'])
            ->assertSee('Precios sin comparar')->assertSee('Moneda no confirmada')->assertSee('Falta contenido')->assertSee('Observado');
    }
}
