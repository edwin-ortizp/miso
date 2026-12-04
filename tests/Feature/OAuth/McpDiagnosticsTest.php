<?php

namespace Tests\Feature\OAuth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class McpDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = storage_path('framework/testing/mcp-diagnostics-'.uniqid().'.log');
        config(['logging.channels.mcp-diagnostics.path' => $this->path]);
        Log::forgetChannel('mcp-diagnostics');
    }

    protected function tearDown(): void
    {
        Log::forgetChannel('mcp-diagnostics');
        File::delete($this->path);
        parent::tearDown();
    }

    public function test_it_is_off_by_default(): void
    {
        $this->postJson('/miso', []);
        $this->assertFileDoesNotExist($this->path);
    }

    public function test_it_records_the_steps_without_secrets(): void
    {
        config(['mcp.diagnostics' => true]);

        $this->postJson('/miso', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['x' => 'SECRETO-PARAM']],
            ['Origin' => 'https://chatgpt.com', 'Authorization' => 'Bearer lt_ai_SECRETO-TOKEN', 'Cookie' => 'a=SECRETO-COOKIE']);
        $this->postJson('/oauth/register', ['client_name' => 'SECRETO-NOMBRE', 'redirect_uris' => ['https://ajeno.example/SECRETO-RUTA']])
            ->assertStatus(400);
        $this->post('/oauth/token', ['grant_type' => 'authorization_code', 'code' => 'SECRETO-CODIGO', 'client_id' => 'x']);
        $this->get('/oauth/authorize?state=SECRETO-ESTADO&client_id=x');
        $this->get('/login?x=fuera');

        $log = File::get($this->path);
        $this->assertStringNotContainsString('SECRETO', $log);
        $this->assertStringNotContainsString('login', $log);
        $this->assertStringContainsString('"rpc":"initialize"', $log);
        $this->assertStringContainsString('ajeno.example', $log);
        $this->assertStringContainsString('invalid_redirect_uri', $log);
        $this->assertStringContainsString('oauth/token', $log);
        $this->assertStringContainsString('oauth/authorize', $log);
    }
}
