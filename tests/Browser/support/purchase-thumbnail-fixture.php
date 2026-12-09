<?php

use App\Models\ShoppingItem;
use App\Models\Store;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Support\Str;

// The base fixture only accepts a freshly created, isolated SQLite database.
ob_start();
require __DIR__.'/purchase-fixture.php';
ob_end_clean();

$store = Store::where('name', 'Tienda de prueba')->sole();
$item = ShoppingItem::where('name', 'Pan de prueba')->sole();
$variant = $item->variants()->sole();
$variant->update(['photo_path' => 'market/'.auth()->id().'/variant/'.str_repeat('d', 64).'.webp']);
$plain = ShoppingItem::where('name', 'Leche de prueba')->sole();
$draft = app(PurchaseRecorder::class)->saveDraft([
    'operation_key' => (string) Str::uuid(),
    'store_id' => $store->id,
    'purchased_at' => '2026-12-08 12:30:00',
    'lines' => [
        ['shopping_item_id' => $item->id, 'shopping_item_variant_id' => $variant->id, 'packages' => 1, 'unit_price' => 6750],
        ['shopping_item_id' => $plain->id, 'packages' => 1, 'unit_price' => 3000],
    ],
]);
echo json_encode(['purchase' => $draft->id, 'variant' => $variant->id, 'item' => $item->id], JSON_THROW_ON_ERROR);
