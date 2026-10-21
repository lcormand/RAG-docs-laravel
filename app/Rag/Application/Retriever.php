<?php

declare(strict_types=1);

namespace App\Rag\Application;

use App\Rag\Domain\Contracts\EmbeddingProvider;
use App\Rag\Domain\Contracts\VectorStore;
use App\Rag\Domain\RetrievedChunk;

final readonly class Retriever
{
    public function __construct(
        private EmbeddingProvider $embeddings,
        private VectorStore $store,
        private float $minScore = 0.2,
    ) {}

    /** @return list<RetrievedChunk> */
    public function retrieve(string $question, int $limit = 4): array
    {
        [$queryEmbedding] = $this->embeddings->embed([$question]);

        return array_values(array_filter(
            $this->store->search($queryEmbedding, $limit),
            fn (RetrievedChunk $chunk) => $chunk->score >= $this->minScore,
        ));
    }
}
