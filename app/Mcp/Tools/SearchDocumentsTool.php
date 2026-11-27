<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ReportsAiProviderErrors;
use App\Rag\Application\Retriever;
use App\Rag\Domain\RetrievedChunk;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search-documents')]
#[Title('Buscar en los documentos')]
#[Description('Busca en los documentos indexados y devuelve los fragmentos más relevantes para la consulta, ordenados por similitud. No genera texto: úsalo para redactar tú la respuesta citando cada fuente.')]
#[IsReadOnly]
#[IsIdempotent]
class SearchDocumentsTool extends Tool
{
    use ReportsAiProviderErrors;

    public function handle(Request $request, Retriever $retriever): Response|ResponseFactory
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:1000'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:10'],
        ]);

        return $this->withAiProvider(function () use ($retriever, $validated) {
            $chunks = $retriever->retrieve($validated['query'], $validated['limit'] ?? 4);

            return Response::structured([
                'results' => array_map(fn (RetrievedChunk $chunk) => [
                    ...$chunk->toArray(),
                    'document_uri' => "rag://documents/{$chunk->documentId}",
                ], $chunks),
            ]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Pregunta o términos de búsqueda en lenguaje natural.')
                ->required(),
            'limit' => $schema->integer()
                ->description('Número máximo de fragmentos (1-10). Por defecto 4.')
                ->min(1)
                ->max(10),
        ];
    }
}
