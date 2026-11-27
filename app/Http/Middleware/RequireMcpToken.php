<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege el endpoint MCP con un token Bearer cuando RAG_MCP_TOKEN está definido.
 * Sin token configurado el endpoint queda abierto (como la API), útil en local.
 */
class RequireMcpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('rag.mcp_token');

        if ($token !== '' && ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
