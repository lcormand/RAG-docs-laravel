<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * Traduce los fallos del proveedor de IA a un error legible para el cliente MCP,
 * igual que hace bootstrap/app.php con la API HTTP.
 */
trait ReportsAiProviderErrors
{
    /**
     * @param  Closure(): (Response|ResponseFactory)  $callback
     */
    protected function withAiProvider(Closure $callback): Response|ResponseFactory
    {
        try {
            return $callback();
        } catch (ConnectionException) {
            return Response::error('No puedo conectar con el modelo de IA. ¿Está Ollama arrancado o es correcta RAG_BASE_URL?');
        } catch (RequestException $e) {
            return Response::error('El proveedor de IA ha devuelto un error ('.$e->response->status().'). Revisa la API key y los modelos del .env.');
        }
    }
}
