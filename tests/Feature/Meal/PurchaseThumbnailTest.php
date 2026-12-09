<?php

namespace Tests\Feature\Meal;

use App\Livewire\Meal\PurchaseInvoice;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Models\User;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_uses_exact_thumbnail_and_omits_missing_photos_on_both_screens(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $item = ShoppingItem::create(['name' => 'Aceite de prueba', 'base_unit' => 'ml', 'status' => 'available',
            'photo_path' => 'market/'.$owner->id.'/product/'.str_repeat('a', 64).'.webp']);
        $variant = $item->variants()->create(['content' => 500, 'packaging' => 'botella',
            'photo_path' => 'market/'.$owner->id.'/variant/'.str_repeat('b', 64).'.webp']);
        $plain = ShoppingItem::create(['name' => 'Pan sin foto', 'base_unit' => 'unit', 'status' => 'available']);
        $store = Store::create(['name' => 'Tienda de prueba']);
        $photo = route('meals.purchase-thumbnails', ['item' => $item->id, 'variant' => $variant->id]);
        $plainPhoto = route('meals.purchase-thumbnails', ['item' => $plain->id]);

        $this->get(route('meals.purchases.create'))->assertOk()->assertDontSee($photo);
        Livewire::test(PurchaseInvoice::class)->call('addLine')
            ->set('lines.0.product', $item->id.':'.$variant->id)
            ->assertSee($photo)->assertDontSee($plainPhoto)
            ->set('lines.0.product', $plain->id)->assertDontSee($photo)->assertDontSee($plainPhoto);

        $draft = app(PurchaseRecorder::class)->saveDraft([
            'store_id' => $store->id,
            'purchased_at' => '2026-12-08 10:00:00',
            'operation_key' => (string) Str::uuid(),
            'lines' => [
                ['shopping_item_id' => $item->id, 'shopping_item_variant_id' => $variant->id, 'packages' => 1, 'unit_price' => 2500],
                ['shopping_item_id' => $plain->id, 'packages' => 1, 'unit_price' => 1000],
            ],
        ]);

        $this->get(route('meals.purchases.edit', $draft->id))->assertOk()->assertSee($photo)->assertDontSee($plainPhoto);
        $this->get(route('meals.purchases.show', $draft->id))->assertOk()->assertSee($photo)->assertDontSee($plainPhoto)
            ->assertSee('Aceite de prueba')->assertSee('Pan sin foto');
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertDatabaseCount('meal_inventory_movements', 0);
    }

    public function test_private_variant_image_requires_exact_owner_and_product_and_is_not_placed_on_public_disk(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP no disponible.');
        }

        Storage::fake('public');
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);
        $item = ShoppingItem::create(['name' => 'Con foto', 'base_unit' => 'unit', 'status' => 'available']);
        $plain = ShoppingItem::create(['name' => 'Otro producto', 'base_unit' => 'unit', 'status' => 'available']);
        $variant = $item->variants()->create(['content' => 1, 'packaging' => 'lata']);
        $genericOnly = $item->variants()->create(['content' => 6, 'packaging' => 'caja']);
        $source = tempnam(sys_get_temp_dir(), 'miso-thumbnail-');
        try {
            imagepng(imagecreatetruecolor(900, 450), $source);
            $args = ['kind' => 'variant', 'owner' => $owner->id, 'record' => $variant->id, 'source' => $source];
            $this->artisan('market:image', $args)->assertSuccessful();
            $this->assertNull($variant->fresh()->photo_path);
            $this->artisan('market:image', array_replace($args, ['owner' => $other->id, '--apply' => true]))->assertFailed();
            $this->artisan('market:image', $args + ['--apply' => true])->assertSuccessful();
            $variantPath = $variant->fresh()->photo_path;
            Storage::disk('public')->assertMissing($variantPath);
            $this->assertSame([480, 240, IMAGETYPE_WEBP], array_slice(getimagesize(Storage::disk('local')->path($variantPath)), 0, 3));

            $genericPath = 'market/'.$owner->id.'/product/'.str_repeat('e', 64).'.webp';
            Storage::disk('public')->put($genericPath, 'generic-product-test-image');
            $item->update(['photo_path' => $genericPath]);

            $url = fn ($product, $presentation = null) => route('meals.purchase-thumbnails', ['item' => $product->id, 'variant' => $presentation?->id]);
            $this->get($url($item, $variant))->assertOk()->assertHeader('Content-Type', 'image/webp')
                ->assertStreamedContent(Storage::disk('local')->get($variantPath));
            $this->get($url($item, $genericOnly))->assertOk()->assertStreamedContent('generic-product-test-image');
            $this->get($url($plain, $variant))->assertNotFound();
            $item->update(['photo_path' => 'market/'.$other->id.'/product/'.str_repeat('e', 64).'.webp']);
            Storage::disk('public')->put($item->fresh()->photo_path, 'nota de otra cuenta');
            $this->get($url($item, $genericOnly))->assertNotFound();
            $this->actingAs($other)->get($url($item, $variant))->assertNotFound();
        } finally {
            unlink($source);
        }
    }
}
