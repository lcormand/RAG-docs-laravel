<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Document;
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

#[Name('list-documents')]
#[Title('Listar documentos')]
#[Description('Lista los documentos indexados en la base de conocimiento, con su número de fragmentos y la URI para leer el texto completo.')]
#[IsReadOnly]
#[IsIdempotent]
class ListDocumentsTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $documents = Document::query()
            ->withCount('chunks')
            ->latest()
            ->get(['id', 'title', 'created_at'])
            ->map(fn (Document $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'chunks_count' => $document->chunks_count,
                'created_at' => $document->created_at?->toIso8601String(),
                'uri' => "rag://documents/{$document->id}",
            ])
            ->all();

        return Response::structured(['documents' => $documents]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
