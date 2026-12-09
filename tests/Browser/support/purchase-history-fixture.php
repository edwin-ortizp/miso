<?php

use App\Models\ShoppingItem;
use App\Models\Store;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Support\Str;

// The shared base fixture refuses anything but a dedicated SQLite database.
require __DIR__.'/purchase-fixture.php';

$store = Store::where('name', 'Tienda de prueba')->sole();
$item = ShoppingItem::where('name', 'Pan de prueba')->sole();
$recorder = app(PurchaseRecorder::class);
foreach (['CONFIRMADA', 'BORRADOR'] as $status) {
    $input = [
        'operation_key' => (string) Str::uuid(),
        'store_id' => $store->id,
        'purchased_at' => '2026-11-09 12:30:00',
        'ticket_reference' => 'FOLIO-'.$status,
        'lines' => [['shopping_item_id' => $item->id, 'packages' => 1, 'unit_price' => 6750]],
    ];
    if ($status === 'BORRADOR') {
        $recorder->saveDraft($input);
    } else {
        $recorder->save($input);
    }
}

