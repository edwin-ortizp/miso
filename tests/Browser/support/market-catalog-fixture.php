<?php

use App\Models\MealCategory;
use App\Models\MealInventoryOperation;
use App\Models\ShoppingItem;
use App\Models\StorageLocation;
use App\Models\User;
use App\Models\Store;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$path = str_replace('\\', '/', (string) config('database.connections.sqlite.database'));
if (config('database.default') !== 'sqlite' || ! str_ends_with($path, '/market-catalog-browser.sqlite')) {
    throw new RuntimeException('La prueba requiere su archivo SQLite aislado.');
}

Artisan::call('migrate', ['--force' => true]);

$user = User::factory()->create([
    'email' => 'market-catalog@example.test',
    'password' => Hash::make('browser-test-password'),
]);
auth()->login($user);

$fruit = MealCategory::create(['key' => 'test-fruit', 'name' => 'Frutas del mercado', 'normalized_name' => 'frutas del mercado']);
ShoppingItem::create(['status' => 'available', 'name' => 'Manzana', 'base_unit' => 'unit', 'category_id' => $fruit->id, 'stock' => 5]);
$oil = ShoppingItem::create(['status' => 'available', 'name' => 'Aceite', 'base_unit' => 'ml', 'stock' => 200]);
$oil->aliases()->create(['alias' => 'vegetal', 'normalized_alias' => 'vegetal']);

$store = Store::create(['name' => 'Tienda de prueba', 'country_code' => 'CO']);
$oil->variants()->create(['content' => 500, 'packaging' => 'botella'])->prices()->create([
    'store_id' => $store->id, 'amount' => 6800, 'source' => 'manual', 'observed_on' => today()->toDateString(),
]);

$scan = ShoppingItem::create(['status' => 'available', 'name' => 'Leche del escáner', 'base_unit' => 'ml', 'stock' => 300]);
$scan->variants()->create(['content' => 1000, 'packaging' => 'botella', 'barcode' => '5099900000000']);

$jam = ShoppingItem::create(['status' => 'available', 'name' => 'Mermelada de prueba', 'base_unit' => 'g', 'stock' => 300]);
$jam->variants()->create([
    'content' => 300, 'packaging' => 'frasco', 'is_preferred' => true,
    'photo_url' => '/images/market/productos/d1-mermelada-frutos-rojos-ainoa-300-g-plu-12007613.webp',
]);
