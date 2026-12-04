<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Diagnóstico temporal de conexiones MCP (CHG-208), apagado por defecto.
 *
 * Registra una lista cerrada de campos: nunca tokens, códigos, cookies,
 * parámetros de la URL ni contenido de las herramientas.
 */
class LogMcpDiagnostics
{
    private const PATHS = [
        'miso', 'miso/*', 'life-tracker', 'life-tracker/*', '.well-known/*',
        'oauth/register', 'oauth/authorize', 'oauth/token',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('mcp.diagnostics') || ! $request->is(...self::PATHS)) {
            return $response;
        }

        try {
            Log::channel('mcp-diagnostics')->info('mcp', $this->entry($request, $response));
        } catch (Throwable) {
            // Un fallo del diagnóstico no debe impedir la conexión.
        }

        return $response;
    }

    /** @return array<string, mixed> */
    private function entry(Request $request, Response $response): array
    {
        $isMcp = $request->is('miso', 'life-tracker');
        $entry = [
            'method' => $request->method(),
            'path' => $this->short($request->path()),
            'status' => $response->getStatusCode(),
            'origin' => $this->short($request->header('Origin')),
            'protocol' => $this->short($request->header('MCP-Protocol-Version')),
            'agent' => $this->short($request->userAgent()),
            'has_bearer' => $request->bearerToken() !== null,
            'rpc' => $isMcp && $request->isMethod('POST') ? $this->short($request->json('method')) : null,
        ];

        if ($request->is('oauth/register')) {
            $uris = $request->json('redirect_uris');
            $entry['redirect_hosts'] = collect(is_array($uris) ? $uris : [])
                ->filter(fn ($uri): bool => is_string($uri))
                ->take(10)
                ->map(fn (string $uri): ?string => $this->short(parse_url($uri, PHP_URL_HOST) ?: null))
                ->values()->all();
        }

        if ($request->is('oauth/register', 'oauth/authorize', 'oauth/token') && $response->getStatusCode() >= 400) {
            $body = json_decode((string) $response->getContent(), true);
            $entry['error'] = $this->short(is_array($body) ? ($body['error'] ?? null) : null);
        }

        return $entry;
    }

    private function short(mixed $value): ?string
    {
        return is_string($value) ? mb_substr($value, 0, 120) : null;
    }
}
