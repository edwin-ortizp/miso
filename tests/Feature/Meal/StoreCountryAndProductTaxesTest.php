<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\MealIngredients;
use App\Livewire\Meal\StoreCatalog;
use App\Mcp\Servers\LifeTrackerServer;
use App\Mcp\Tools\Shopping\ManageStoreTool;
use App\Models\Country;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Models\Tax;
use App\Models\User;
use App\Services\Meal\ProductTaxes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** CHG-203 */
class StoreCountryAndProductTaxesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        Country::insertOrIgnore(['code' => 'MX', 'name' => 'México']);
    }

    public function test_store_defaults_to_colombia_and_edits_country_and_logo(): void
    {
        Storage::fake('public');
        $store = Store::create(['name' => 'Éxito']);
        $this->assertSame('CO', $store->fresh()->country_code);

        Livewire::test(StoreCatalog::class)->call('show')->call('startRename', $store->id)
            ->set('editingCountry', 'MX')->set('editingLogo', UploadedFile::fake()->image('logo.png', 64, 64))
            ->call('rename')->assertHasNoErrors();

        $store->refresh();
        $this->assertSame('MX', $store->country_code);
        Storage::disk('public')->assertExists($store->logo_path);
        $this->assertNotNull($store->logoUrl());
    }

    public function test_mcp_sets_store_country(): void
    {
        $user = auth()->user();
        $store = Store::create(['name' => 'Oxxo']);
        LifeTrackerServer::actingAs($user)->tool(ManageStoreTool::class, ['action' => 'set_country', 'store' => 'Oxxo', 'country_code' => 'MX'])->assertOk();
        $this->assertSame('MX', $store->fresh()->country_code);
    }

    public function test_product_keeps_zero_one_or_mixed_taxes(): void
    {
        $iva = Tax::where('code', 'IVA19')->first();
        $bag = Tax::where('code', 'INCBOL')->first();
        $iva5 = Tax::where('code', 'IVA5')->first();

        Livewire::test(MealIngredients::class)->call('openForm')
            ->set('name', 'Leche')->set('baseUnit', 'ml')->set('taxIds', [$iva->id, $iva5->id, $bag->id])
            ->call('save')->assertHasNoErrors();
        $item = ShoppingItem::where('name', 'Leche')->first();
        $this->assertEqualsCanonicalizing([$iva->id, $iva5->id, $bag->id], $item->taxes->pluck('id')->all());

        $form = Livewire::test(MealIngredients::class)->call('openForm', $item->id);
        $this->assertCount(3, $form->get('taxIds'));
        $form->set('taxIds', [])->call('save')->assertHasNoErrors();
        $this->assertCount(0, $item->fresh()->taxes);
    }

    public function test_inactive_tax_is_not_offered_nor_newly_attached_but_kept_if_already_set(): void
    {
        $item = ShoppingItem::create(['name' => 'Pan', 'base_unit' => 'unit', 'stock' => 0, 'to_buy' => 0, 'status' => 'available']);
        $tax = Tax::where('code', 'IVA5')->first();
        $item->taxes()->attach($tax);
        $other = Tax::where('code', 'INC8')->first();
        $tax->update(['active' => false]);
        $other->update(['active' => false]);

        $this->assertArrayNotHasKey($other->id, ProductTaxes::options()['Colombia']);
        $this->assertArrayHasKey($tax->id, ProductTaxes::options([$tax->id])['Colombia']);

        ProductTaxes::sync($item, [$tax->id, $other->id]);
        $this->assertSame([$tax->id], $item->fresh()->taxes->pluck('id')->all());
    }
}
