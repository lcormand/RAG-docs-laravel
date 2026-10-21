<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Errores del proveedor de IA: mensaje claro en vez de un 500 genérico.
        $exceptions->render(fn (ConnectionException $e, Request $request) => response()->json([
            'message' => 'No puedo conectar con el modelo de IA. ¿Está Ollama arrancado o es correcta RAG_BASE_URL?',
        ], 503));

        $exceptions->render(fn (RequestException $e, Request $request) => response()->json([
            'message' => 'El proveedor de IA ha devuelto un error ('.$e->response->status().'). Revisa la API key y los modelos del .env.',
        ], 502));

        $exceptions->render(fn (InvalidArgumentException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $e->getMessage()], 422)
            : null);
    })->create();
