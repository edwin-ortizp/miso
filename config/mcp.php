<?php

return [

    // Browser origins are independent of OAuth redirect domains. Remote clients
    // without an Origin header remain supported.
    'allowed_origins' => [rtrim(env('APP_URL', 'http://localhost'), '/'), 'https://chatgpt.com'],

    // Diagnóstico temporal de conexiones (CHG-208): storage/logs/mcp-diagnostics.log.
    'diagnostics' => env('MCP_DIAGNOSTICS', false),

    /*
    |--------------------------------------------------------------------------
    | Redirect Domains
    |--------------------------------------------------------------------------
    |
    | These domains are the domains that OAuth clients are permitted to use
    | for redirect URIs. Each domain should be specified with its scheme
    | and host. Domains not in this list will raise validation errors.
    |
    | An "*" may be used to allow all domains.
    |
    */

    'redirect_domains' => [
        // Allowlist explícita: el valor por defecto del paquete es '*', que dejaría a
        // cualquiera registrar un cliente apuntando a donde quisiera. Si un cliente
        // legítimo se registra con otro host, /oauth/register lo rechaza con un error
        // de validación y basta con añadirlo aquí.
        'https://claude.ai',
        'https://claude.com',
        'https://chatgpt.com',
        'https://grok.com',
        // RFC 8252: callback local de clientes OAuth de escritorio, con puerto variable.
        'http://127.0.0.1',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Custom Schemes
    |--------------------------------------------------------------------------
    |
    | Native desktop OAuth clients like Cursor and VS Code use private-use URI
    | schemes (RFC 8252) for redirect callbacks instead of standard schemes
    | like HTTPS. Here, you may list which custom schemes you will allow.
    |
    */

    'custom_schemes' => [
        'claude',
        'cursor',
        'vscode',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization Server
    |--------------------------------------------------------------------------
    |
    | Here you may configure the OAuth authorization server issuer identifier
    | per RFC 8414. This value appears in your protected resource and auth
    | server metadata endpoints. When null, this defaults to `url('/')`.
    |
    */

    'authorization_server' => null,

    /*
    |--------------------------------------------------------------------------
    | Tool Search
    |--------------------------------------------------------------------------
    |
    | Here you may configure the limits enforced during tool search. The maximum
    | number of tool calls limits how many tools each search request can run
    | while the maximum output bytes value caps the size of every result.
    |
    */

    'tool_search' => [
        'max_tool_calls' => 10,
        'max_output_bytes' => 65_536,
    ],

];
