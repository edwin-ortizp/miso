<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\MealIngredientEditor;
use App\Models\Recipe;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IngredientShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_links_to_owned_sections_and_preserves_return_filters(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['name' => 'Aceite vegetal', 'base_unit' => 'ml', 'stock' => 25, 'status' => 'available']);
        $recipe = Recipe::create(['name' => 'Aliño de prueba']);
        $recipe->recipeIngredients()->create(['shopping_item_id' => $item->id, 'quantity' => 10, 'unit' => 'ml']);
        $params = ['item' => $item->id, 'return' => ['screen' => 'ingredients', 'filters' => ['q' => 'Aceite', 'page' => '2']]];

        $this->get(route('meals.ingredients', ['q' => 'Aceite']))->assertOk()->assertSee(route('meals.ingredients.show', $item));
        $this->get(route('meals.ingredients.show', $params))->assertOk()->assertSee('Precios y tiendas')
            ->assertSee(route('meals.ingredients', ['q' => 'Aceite', 'page' => '2']));
        $this->get(route('meals.ingredients.movements', $params))->assertOk()->assertSee('Historial de stock');
        $this->get(route('meals.ingredients.usage', $params))->assertOk()->assertSee('Aliño de prueba');

        $this->actingAs(User::factory()->create());
        foreach (['show', 'movements', 'usage'] as $tab) {
            $this->get(route('meals.ingredients.'.$tab, $params))->assertNotFound();
        }
    }

    public function test_detail_shows_unranked_prices_and_the_exact_presentation_photo_without_duplicate_history(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = ShoppingItem::create(['name' => 'Aborrajados de prueba', 'base_unit' => 'unit', 'stock' => 1, 'status' => 'available']);
        $variant = $item->variants()->create(['photo_path' => 'market/'.$user->id.'/variant/'.str_repeat('a', 64).'.webp']);
        $store = Store::create(['name' => 'Tienda de prueba', 'country_code' => 'CO']);
        $base = ['store_id' => $store->id, 'source' => 'ticket', 'paid' => true];
        $variant->prices()->create($base + ['observed_on' => today()->subDays(2), 'amount' => 12300]);
        $variant->prices()->create($base + ['observed_on' => today()->subDay(), 'amount' => 13600]);

        $response = $this->get(route('meals.ingredients.show', $item))->assertOk()
            ->assertSee('Precios por tienda')->assertSee('$13.600')->assertSee('Falta contenido')
            ->assertSee('Precios anteriores')->assertSee('$12.300')
            ->assertSee(route('meals.purchase-thumbnails', ['item' => $item->id, 'variant' => $variant->id]));
        $this->assertSame(1, substr_count($response->getContent(), '$13.600'));
    }

    public function test_can_correct_only_a_price_that_is_not_linked_to_a_purchase(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = ShoppingItem::create(['name' => 'Aceite', 'base_unit' => 'ml', 'stock' => 25, 'status' => 'available']);
        $variant = $item->variants()->create(['content' => 500, 'packaging' => 'botella']);
        $store = Store::create(['name' => 'Tienda de prueba', 'country_code' => 'CO']);
        $price = $variant->prices()->create(['store_id' => $store->id, 'amount' => 1000, 'observed_on' => today(), 'source' => 'web', 'verified_at' => now(), 'verified_by' => $user->id, 'paid' => false]);
        $purchase = app(\App\Services\Meal\PurchaseRecorder::class)->save([
            'operation_key' => (string) \Illuminate\Support\Str::uuid(), 'store_id' => $store->id, 'purchased_at' => now(),
            'lines' => [['shopping_item_id' => $item->id, 'shopping_item_variant_id' => $variant->id, 'packages' => 1, 'unit_price' => 1500]],
        ]);
        $ticketPrice = $variant->prices()->where('purchase_line_id', $purchase->lines()->sole()->id)->sole();
        $quantity = $item->fresh()->stock;

        $editor = Livewire::test(MealIngredientEditor::class, ['ingredientId' => $item->id])
            ->call('openAtPrice', $price->id)->assertSet('initialSection', 'prices')->assertSet('priceTarget', $price->id);
        $index = collect($editor->get('prices'))->search(fn ($row) => $row['id'] === $price->id);
        $editor->set('prices.'.$index.'.amount', '1250')->call('save')->assertHasNoErrors()->assertSet('showForm', false)
            ->call('openAtPrice', $ticketPrice->id)->assertNotFound();

        $this->assertSame('1250.00', $price->fresh()->amount);
        $this->assertSame($store->id, $price->fresh()->store_id);
        $this->assertSame('web', $price->fresh()->source);
        $this->assertFalse($price->fresh()->paid);
        $this->assertSame('1500.00', $ticketPrice->fresh()->amount);
        $this->assertSame(2, $variant->prices()->count());
        $this->assertSame($quantity, $item->fresh()->stock);
    }

    public function test_editor_saves_product_and_exact_variant_photo_separately_without_moving_stock(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['name' => 'Pan', 'base_unit' => 'g', 'stock' => 25, 'to_buy' => 0, 'status' => 'available']);
        $variant = $item->variants()->create(['content' => 300, 'packaging' => 'bolsa']);
        $other = $item->variants()->create(['content' => 600, 'packaging' => 'bolsa']);
        $photo = '/images/market/productos/pan.webp';
        $exact = 'https://example.test/pan-300.webp';
        $editor = Livewire::test(MealIngredientEditor::class, ['ingredientId' => $item->id])->call('openForm');
        $index = array_search($variant->id, array_column($editor->get('variants'), 'id'), true);
        $editor->set('photoUrl', '//example.test/pan.webp')->call('save')->assertHasErrors(['photoUrl']);
        $editor->set('photoUrl', $photo)->set("variants.$index.photo_url", 'javascript:alert(1)')->call('save')
            ->assertHasErrors(["variants.$index.photo_url"]);
        $editor->set("variants.$index.photo_url", $exact)->call('save')->assertHasNoErrors()->assertSet('showForm', false);
        $this->assertSame($photo, $item->fresh()->photo_url);
        $this->assertSame(25.0, $item->fresh()->stock);
        $this->assertSame($exact, $variant->fresh()->photo_url);
        $this->assertNull($other->fresh()->photo_url);
        $this->assertSame($exact, \App\Services\Meal\PurchaseThumbnail::url($item->fresh(), $variant->fresh()));
        $this->assertSame(asset(ltrim($photo, '/')), \App\Services\Meal\PurchaseThumbnail::url($item->fresh(), $other->fresh()));
        $this->get(route('meals.ingredients'))->assertOk()->assertSee(asset(ltrim($photo, '/')));
        $editor->call('openForm')->assertSet('photoUrl', $photo)
            ->set('photoUrl', '')->call('save')->assertHasNoErrors();
        $this->assertNull($item->fresh()->photo_url);
        $this->assertSame($exact, $variant->fresh()->photo_url);
    }

    public function test_detail_editor_reuses_catalog_save_without_changing_stock(): void
    {
        $this->actingAs(User::factory()->create());
        $item = ShoppingItem::create(['name' => 'Aceite vegetal', 'base_unit' => 'ml', 'stock' => 25, 'to_buy' => 0, 'status' => 'available']);

        Livewire::test(MealIngredientEditor::class, ['ingredientId' => $item->id])
            ->call('openForm')->assertSet('editingId', $item->id)
            ->set('name', 'Aceite de cocina')->call('save')->assertHasNoErrors()
            ->assertDispatched('ingredient-detail-updated');

        $this->assertSame('Aceite de cocina', $item->fresh()->name);
        $this->assertSame(25.0, $item->fresh()->stock);
    }
}
