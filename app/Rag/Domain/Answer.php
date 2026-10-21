<?php

declare(strict_types=1);

namespace App\Rag\Domain;

final readonly class Answer
{
    /** @param  list<RetrievedChunk>  $sources */
    public function __construct(
        public string $text,
        public array $sources,
    ) {}

    /** @return array{answer: string, sources: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return [
            'answer' => $this->text,
            'sources' => array_map(fn (RetrievedChunk $c) => $c->toArray(), $this->sources),
        ];
    }
}
