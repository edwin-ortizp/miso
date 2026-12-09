<?php

use App\Models\MealCategory;
use App\Models\MealInventoryOperation;
use App\Models\ShoppingItem;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$path = str_replace('\\', '/', (string) config('database.connections.sqlite.database'));
if (config('database.default') !== 'sqlite' || ! str_ends_with($path, '/inventory-count-batch-browser.sqlite')) {
    throw new RuntimeException('La prueba requiere su archivo SQLite aislado.');
}

if (($argv[1] ?? '') === '--state') {
    $user = User::where('email', 'inventory-count-batch@example.test')->sole();
    $operation = MealInventoryOperation::where('user_id', $user->id)
        ->where('reason', "Conteo prueba ".$argv[2])->sole();
    $stock = ShoppingItem::where('user_id', $user->id)->pluck('stock', 'name');
    echo json_encode(['lines' => count($operation->document_lines), 'stock' => $stock], JSON_THROW_ON_ERROR);
    exit(0);
}
Artisan::call('migrate', ['--force' => true]);

$user = User::factory()->create([
    'email' => 'inventory-count-batch@example.test',
    'password' => Hash::make('browser-test-password'),
]);
auth()->login($user);
$kitchen = StorageLocation::create(['name' => 'Cocina']);
$drawer = StorageLocation::create(['name' => 'Gabinete', 'parent_id' => $kitchen->id]);
$bathroom = StorageLocation::create(['name' => 'Baño']);
$cleaning = MealCategory::where('normalized_name', 'limpieza')->sole();
foreach ([
    ['Esponja', $drawer, $cleaning, 5],
    ['Jabón', $kitchen, $cleaning, 6],
    ['Arroz', $kitchen, null, 7],
    ['Limpiador baño', $bathroom, $cleaning, 8],
] as [$name, $location, $category, $stock]) {
    ShoppingItem::create(['name' => $name, 'base_unit' => 'unit', 'stock' => $stock, 'status' => 'available',
        'storage_location_id' => $location->id, 'category_id' => $category?->id]);
}

ShoppingItem::where('name', 'Jabón')->sole()->variants()->create(['content' => 6, 'units_per_pack' => 6, 'packaging' => 'caja']);
