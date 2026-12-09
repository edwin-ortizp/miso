<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\MealShopping;
use App\Models\MealCategory;
use App\Models\ShoppingItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MarketCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_detail_and_cart_show_the_same_representative_photo_without_affecting_exact_variant(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Aceite con foto', 'base_unit' => 'ml', 'stock' => 50, 'next_purchase' => true, 'to_buy' => 1]);
        $preferred = '/images/market/productos/preferida.webp';
        $other = '/images/market/productos/otra.webp';
        $variant = $item->variants()->create(['is_preferred' => true, 'photo_url' => $preferred]);
        $another = $item->variants()->create(['photo_url' => $other]);
        $url = asset(ltrim($preferred, '/'));
        $this->get(route('meals.ingredients'))->assertOk()->assertSee($url);
        $this->get(route('meals.ingredients.show', $item))->assertOk()->assertSee($url);
        $this->get(route('meals.shopping'))->assertOk()->assertSee($url);
        Livewire::test(MealShopping::class)->call('openForm')->set('marketSearch', 'Aceite con foto')->assertSee($url);
        $this->assertSame(asset(ltrim($other, '/')), \App\Services\Meal\PurchaseThumbnail::url($item, $another));
        $variant->update(['is_preferred' => false]);
        $this->assertNull(\App\Services\Meal\PurchaseThumbnail::catalogUrl($item->load('variants')));
        $another->update(['photo_url' => null]);
        $this->assertSame($url, \App\Services\Meal\PurchaseThumbnail::catalogUrl($item->load('variants')));
        $item->update(['photo_url' => '/images/market/productos/general.webp']);
        $this->assertSame(asset('images/market/productos/general.webp'), \App\Services\Meal\PurchaseThumbnail::catalogUrl($item->load('variants')));
        $this->assertSame(50.0, $item->fresh()->stock);
    }

    public function test_cart_updates_only_list_and_ignores_repeated_or_foreign_actions(): void
    {
        $this->actingAs(User::factory()->create());
        $foreign = ShoppingItem::create(['status' => 'available', 'name' => 'Ajeno', 'base_unit' => 'unit', 'stock' => 3]);
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Aceite de prueba', 'base_unit' => 'ml', 'stock' => 50]);
        $item->aliases()->create(['alias' => 'vegetal', 'normalized_alias' => 'vegetal']);
        $ui = Livewire::test(MealShopping::class)->call('openForm')
            ->set('marketSearch', 'vegetal')->assertSee('Aceite de prueba')->assertDontSee('Ajeno')
            ->call('changeMarketQuantity', $foreign->id, null, 1)
            ->call('changeMarketQuantity', $item->id, null, 1)
            ->assertSee('Ver lista · 1 producto')
            ->call('changeMarketQuantity', $item->id, null, 1)
            ->call('changeMarketQuantity', $item->id, 1, 1);
        $this->assertSame(2.0, $item->fresh()->to_buy);
        $ui->call('changeMarketQuantity', $item->id, 2, -1)->call('closeForm')
            ->assertSee('Quitar Aceite de prueba de la lista');
        $this->assertSame(1.0, $item->fresh()->to_buy);
        $this->assertSame(50.0, $item->fresh()->stock);
        $this->assertFalse(ShoppingItem::withoutGlobalScopes()->findOrFail($foreign->id)->next_purchase);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('shopping_item_prices', 0);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
    }

    public function test_image_command_dry_run_and_applies_optimized_file_only_to_the_exact_owner(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP no disponible.');
        }
        Storage::fake('public');
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $other = User::factory()->create();
        $item = ShoppingItem::create(['status' => 'available', 'name' => 'Con imagen', 'base_unit' => 'unit']);
        $file = tempnam(sys_get_temp_dir(), 'miso-market-');
        try {
            imagepng(imagecreatetruecolor(900, 450), $file);
            $args = ['kind' => 'product', 'owner' => $owner->id, 'record' => $item->id, 'source' => $file];
            $this->artisan('market:image', $args)->assertSuccessful();
            $this->assertNull($item->fresh()->photo_path);
            $this->assertSame([], Storage::disk('public')->allFiles());
            $this->artisan('market:image', array_replace($args, ['owner' => $other->id, '--apply' => true]))->assertFailed();
            $this->artisan('market:image', $args + ['--apply' => true])->assertSuccessful();
            $path = $item->fresh()->photo_path;
            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame([480, 240, IMAGETYPE_WEBP], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 3));
        } finally {
            unlink($file);
        }
    }

    public function test_category_children_and_explicit_creation_without_variants(): void
    {
        $this->actingAs(User::factory()->create());
        $category = MealCategory::create(['key' => 'test-fruit', 'name' => 'Frutas del mercado', 'normalized_name' => 'frutas del mercado']);
        $child = MealCategory::create(['key' => 'test-apples', 'name' => 'Manzanas', 'normalized_name' => 'manzanas', 'parent_id' => $category->id]);
        ShoppingItem::create(['status' => 'available', 'name' => 'Manzana roja', 'base_unit' => 'unit', 'category_id' => $child->id]);
        ShoppingItem::create(['status' => 'available', 'name' => 'Bolsas grandes', 'base_unit' => 'unit']);
        Livewire::test(MealShopping::class)->call('openForm')->call('browseMarket', $category->id)
            ->assertSee('Manzana roja')->assertDontSee('Bolsas grandes')
            ->set('marketSearch', 'Pera de agua')->assertSee('No hay productos que coincidan.')
            ->call('newMarketItem')->call('createMarketItem')->assertHasNoErrors()
            ->assertSee('Ver lista · 1 producto')
            ->call('newMarketItem')->set('itemName', 'Péra de agua')->call('createMarketItem')
            ->assertHasErrors('itemName');
        $item = ShoppingItem::where('name', 'Pera de agua')->sole();
        $this->assertSame($category->id, $item->category_id);
        $this->assertTrue($item->next_purchase);
        $this->assertSame(0.0, $item->stock);
        $this->assertDatabaseCount('shopping_item_variants', 0);
    }
}

