<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

// CHG-221: base dedicada y desechable para la captura rápida en el navegador.
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = str_replace('\\', '/', (string) config('database.connections.sqlite.database'));
if (! app()->environment('testing') || config('database.default') !== 'sqlite'
    || $database !== str_replace('\\', '/', storage_path('framework/testing/quick-capture-browser.sqlite'))) {
    throw new RuntimeException('Dedicated quick-capture testing database required.');
}
Artisan::call('migrate:fresh', ['--force' => true]);
$user = User::factory()->create(['name' => 'Cuenta ficticia', 'email' => 'capture@example.test', 'password' => 'browser-test-password']);
auth()->login($user);
$circle = $user->circles()->create(['name' => 'Amistades']);
foreach (['Ana Gómez', 'Juan Torres', 'Juan Díaz'] as $name) {
    $user->relationships()->create(['circle_id' => $circle->id, 'full_name' => $name, 'category' => 'amistad']);
}
$user->taskCategories()->create(['key' => 'trabajo', 'name' => 'Trabajo']);
echo json_encode(['ok' => true], JSON_THROW_ON_ERROR);
