<?php

declare(strict_types=1);

namespace App\Rag\Domain;

final readonly class RetrievedChunk
{
    public function __construct(
        public int $chunkId,
        public int $documentId,
        public string $documentTitle,
        public string $content,
        public float $score,
    ) {}

    /** @return array{chunk_id: int, document_id: int, document: string, content: string, score: float} */
    public function toArray(): array
    {
        return [
            'chunk_id' => $this->chunkId,
            'document_id' => $this->documentId,
            'document' => $this->documentTitle,
            'content' => $this->content,
            'score' => round($this->score, 4),
        ];
    }
}
