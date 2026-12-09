<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\InventoryMovementCreate;
use App\Models\MealCategory;
use App\Models\MealInventoryOperation;
use App\Models\ShoppingItem;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryCountBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_intersection_includes_children_and_preserves_manual_entry_and_blank_stock(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $kitchen = StorageLocation::create(['name' => 'Cocina']);
        $cabinet = StorageLocation::create(['name' => 'Gabinete', 'parent_id' => $kitchen->id]);
        $patio = StorageLocation::create(['name' => 'Patio']);
        $cleaning = MealCategory::where('normalized_name', 'limpieza')->sole();
        $soapType = MealCategory::create(['name' => 'Jabones', 'key' => 'jabones-test', 'normalized_name' => 'jabones', 'parent_id' => $cleaning->id]);
        $sponge = $this->ingredient('Esponja', $cabinet, $cleaning, 7);
        $soap = $this->ingredient('Jabón', $kitchen, $soapType, 8);
        $broom = $this->ingredient('Escoba', $patio, $cleaning, 5);
        $rice = $this->ingredient('Arroz', $kitchen, null, 6);
        $manual = $this->ingredient('Trapo', $patio, null, 3);

        $form = Livewire::test(InventoryMovementCreate::class, ['mode' => 'count'])
            ->set('movementLines.0.item', $manual->id)->set('movementLines.0.quantity', '2')
            ->set('countLocation', $kitchen->id)->set('countCategory', $cleaning->id)
            ->call('openCountBatch')->assertSet('showCountBatch', true)
            ->call('addCountBatch')->assertSet('showCountBatch', false)->assertSee('Se agregaron 2 ingredientes.')
            ->assertSet('movementLines.0.item', $manual->id)->assertSet('movementLines.0.quantity', '2')
            ->assertSet('movementLines.1.item', $sponge->id)->assertSet('movementLines.1.quantity', '')
            ->assertSet('movementLines.2.item', $soap->id)->assertSet('movementLines.2.quantity', '')
            ->set('movementLines.1.quantity', '0')
            ->call('addCountBatch')->assertSee('No hay ingredientes nuevos para agregar con esta selección.')
            ->assertSet('movementLines.1.quantity', '0');

        $form->set('countLocation', '')->call('addCountBatch')
            ->assertSet('movementLines.3.item', $broom->id)
            ->assertSet('movementLines.1.quantity', '0');
        $this->assertCount(4, $form->get('movementLines'));
        $form->call('saveMovement')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(0.0, $sponge->fresh()->stock);
        $this->assertSame(8.0, $soap->fresh()->stock);
        $this->assertSame(5.0, $broom->fresh()->stock);
        $this->assertSame(6.0, $rice->fresh()->stock);
        $this->assertSame(2.0, $manual->fresh()->stock);
        $this->assertCount(2, MealInventoryOperation::where('document_type', 'count')->sole()->document_lines);
    }

    public function test_location_group_greater_than_fifty_loads_without_truncating_and_wholly_blank_cannot_save(): void
    {
        $this->actingAs(User::factory()->create());
        $bathroom = StorageLocation::create(['name' => 'Baño']);
        foreach (range(1, 54) as $i) {
            $this->ingredient(sprintf('Producto %03d', $i), $bathroom);
        }
        $form = Livewire::test(InventoryMovementCreate::class, ['mode' => 'count'])
            ->set('countLocation', $bathroom->id)->call('addCountBatch')->assertSee('Se agregaron 54 ingredientes.')
            ->assertSet('movementLines.0.quantity', '');
        $this->assertCount(54, $form->get('movementLines'));
        $form->call('saveMovement')->assertHasErrors(['movementLines.0.quantity' => 'required']);
        $this->assertDatabaseCount('meal_inventory_operations', 0);

        foreach (range(55, 151) as $i) {
            $this->ingredient(sprintf('Producto %03d', $i), $bathroom);
        }
        $form->set('movementLines.0.quantity', '1')->call('openCountBatch')->call('addCountBatch')
            ->assertHasErrors(['countBatch'])->assertSee('No se agregó ninguno.')
            ->assertSet('movementLines.0.quantity', '1');
        $this->assertCount(54, $form->get('movementLines'));
    }

    public function test_category_alone_works_but_foreign_filters_cannot_load_another_catalog(): void
    {
        $this->actingAs(User::factory()->create());
        $foreignLocation = StorageLocation::create(['name' => 'Baño ajeno']);
        $foreignCategory = MealCategory::create(['name' => 'Limpieza ajena', 'key' => 'ajena-test', 'normalized_name' => 'limpieza ajena']);
        $this->ingredient('Ajeno', $foreignLocation, $foreignCategory);

        $this->actingAs(User::factory()->create());
        $category = MealCategory::where('normalized_name', 'limpieza')->sole();
        $own = $this->ingredient('Limpiador', null, $category);
        $emptyLocation = StorageLocation::create(['name' => 'Baño']);
        $form = Livewire::test(InventoryMovementCreate::class, ['mode' => 'count'])
            ->call('openCountBatch')->assertSee('Aún no hay ingredientes con ubicación habitual.')
            ->set('countLocation', $emptyLocation->id)->call('addCountBatch')
            ->assertSee('Prueba por categoría o asigna ubicaciones desde Ingredientes.')
            ->set('countLocation', $foreignLocation->id)->call('addCountBatch')->assertHasErrors(['countBatch'])
            ->set('countLocation', '')->set('countCategory', $foreignCategory->id)->call('addCountBatch')->assertHasErrors(['countBatch'])
            ->set('countCategory', $category->id)->call('addCountBatch')->assertHasNoErrors()->assertSet('movementLines.0.item', $own->id);
        $this->assertCount(1, $form->get('movementLines'));
    }

    private function ingredient(string $name, ?StorageLocation $location = null, ?MealCategory $category = null, int $stock = 4): ShoppingItem
    {
        return ShoppingItem::create(['name' => $name, 'base_unit' => 'unit', 'stock' => $stock, 'status' => 'available',
            'storage_location_id' => $location?->id, 'category_id' => $category?->id]);
    }
}
