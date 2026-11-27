<?php

use App\Http\Middleware\RequireMcpToken;
use App\Mcp\Servers\RagDocsServer;
use Laravel\Mcp\Facades\Mcp;

// HTTP (Streamable HTTP): Claude, ChatGPT, Cursor, VS Code… → http(s)://tu-app/mcp
Mcp::web('/mcp', RagDocsServer::class)
    ->middleware([RequireMcpToken::class, 'throttle:60,1']);

// STDIO para clientes locales: `php artisan mcp:start rag-docs`
Mcp::local('rag-docs', RagDocsServer::class);
