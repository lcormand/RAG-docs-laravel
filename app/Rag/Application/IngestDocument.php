<?php

declare(strict_types=1);

namespace App\Rag\Application;

use App\Models\Document;
use App\Rag\Domain\Contracts\EmbeddingProvider;
use App\Rag\Domain\TextChunker;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class IngestDocument
{
    private const BATCH_SIZE = 32;

    public function __construct(
        private TextChunker $chunker,
        private EmbeddingProvider $embeddings,
    ) {}

    public function __invoke(string $title, string $content): Document
    {
        $pieces = $this->chunker->split($content);

        if ($pieces === []) {
            throw new InvalidArgumentException('El documento está vacío.');
        }

        // Primero los embeddings (llamadas externas) y después una sola transacción.
        $vectors = [];
        foreach (array_chunk($pieces, self::BATCH_SIZE) as $batch) {
            array_push($vectors, ...$this->embeddings->embed($batch));
        }

        return DB::transaction(function () use ($title, $content, $pieces, $vectors): Document {
            $document = Document::create(['title' => $title, 'content' => $content]);

            $document->chunks()->createMany(array_map(
                fn (string $piece, int $i) => [
                    'position' => $i,
                    'content' => $piece,
                    'embedding' => $vectors[$i],
                ],
                $pieces,
                array_keys($pieces),
            ));

            return $document->loadCount('chunks');
        });
    }
}
