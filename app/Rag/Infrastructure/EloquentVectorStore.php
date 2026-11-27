<?php

declare(strict_types=1);

namespace App\Rag\Infrastructure;

use App\Models\Chunk;
use App\Rag\Domain\Contracts\VectorStore;
use App\Rag\Domain\RetrievedChunk;
use App\Rag\Domain\Similarity;

/**
 * Búsqueda por similitud en PHP sobre los vectores guardados en SQLite.
 * Suficiente para unos miles de fragmentos; para más, cambiar esta clase
 * por una con pgvector o Qdrant sin tocar el resto (por eso hay un contrato).
 */
final class EloquentVectorStore implements VectorStore
{
    public function search(array $queryEmbedding, int $limit): array
    {
        $results = [];

        Chunk::query()
            ->with('document:id,title')
            ->select(['id', 'document_id', 'content', 'embedding'])
            ->lazyById(200)
            ->each(function (Chunk $chunk) use ($queryEmbedding, &$results): void {
                $results[] = new RetrievedChunk(
                    chunkId: $chunk->id,
                    documentId: $chunk->document_id,
                    documentTitle: $chunk->document->title,
                    content: $chunk->content,
                    score: Similarity::cosine($queryEmbedding, $chunk->embedding),
                );
            });

        usort($results, fn (RetrievedChunk $a, RetrievedChunk $b) => $b->score <=> $a->score);

        return array_slice($results, 0, $limit);
    }
}
