<?php

use App\Models\Game\GameCompanion;
use App\Models\Game\GameSpecies;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = str_replace('\\', '/', (string) config('database.connections.sqlite.database'));
$releaseFixture = ($argv[1] ?? '') === '--release-ui';
$testingDirectory = str_replace('\\', '/', storage_path('framework/testing'));
$fixturePrefix = preg_quote($testingDirectory.'/', '~');
$expected = $releaseFixture
    ? preg_match('~^'.$fixturePrefix.'health-release-[a-zA-Z0-9]{6}/health-guardian-browser\.sqlite$~D', $database)
    : $database === $testingDirectory.'/health-guardian-browser.sqlite';
if (! app()->environment('testing') || config('database.default') !== 'sqlite' || ! $expected) {
    throw new RuntimeException('Dedicated health-guardian testing database required.');
}
// This database is disposable; avoid disk sync on every migration statement.
config(['database.connections.sqlite.synchronous' => 'OFF', 'database.connections.sqlite.journal_mode' => 'MEMORY']);
Artisan::call('migrate:fresh', ['--force' => true]);
$user = User::factory()->create(['name' => 'Cuenta ficticia', 'email' => 'voice@example.test', 'password' => 'browser-test-password']);
auth()->login($user);
$species = GameSpecies::create(['number' => 1, 'name' => 'Compañero de prueba', 'line_key' => 'voice', 'stage' => 1, 'rarity' => 'common', 'types' => ['planta'], 'active' => true]);
GameCompanion::create(['species_id' => $species->id, 'line_key' => 'voice', 'first_met_at' => now()]);
\App\Models\HealthMeasurement::create(['type' => 'weight', 'value' => 70, 'unit' => 'kg', 'measured_at' => now()->subDays(50), 'source' => 'app']);
if ($releaseFixture) {
    \App\Models\HealthMeasurement::create([
        'type' => 'blood_pressure', 'value' => 160, 'value2' => 100, 'unit' => 'mmHg',
        'measured_at' => now()->subHour(), 'source' => 'app',
    ]);
}
echo json_encode(['ok' => true], JSON_THROW_ON_ERROR);
