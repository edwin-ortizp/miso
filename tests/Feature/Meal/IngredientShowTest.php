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
