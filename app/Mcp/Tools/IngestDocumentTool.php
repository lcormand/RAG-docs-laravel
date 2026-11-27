<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ReportsAiProviderErrors;
use App\Rag\Application\IngestDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('ingest-document')]
#[Title('Indexar documento')]
#[Description('Añade un documento de texto o Markdown a la base de conocimiento: lo trocea, calcula sus embeddings y lo deja disponible para búsquedas.')]
class IngestDocumentTool extends Tool
{
    use ReportsAiProviderErrors;

    public function handle(Request $request, IngestDocument $ingest): Response|ResponseFactory
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:200000'],
        ]);

        return $this->withAiProvider(function () use ($ingest, $validated) {
            try {
                $document = $ingest($validated['title'], $validated['content']);
            } catch (InvalidArgumentException $e) {
                return Response::error($e->getMessage());
            }

            return Response::structured([
                'id' => $document->id,
                'title' => $document->title,
                'chunks_count' => $document->chunks_count,
                'uri' => "rag://documents/{$document->id}",
            ]);
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description('Título del documento; aparece como fuente en las citas.')
                ->required(),
            'content' => $schema->string()
                ->description('Texto completo del documento (texto plano o Markdown, máx. 200.000 caracteres).')
                ->required(),
        ];
    }
}
