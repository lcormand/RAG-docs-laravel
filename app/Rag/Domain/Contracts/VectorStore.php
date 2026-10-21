<?php

declare(strict_types=1);

namespace App\Rag\Domain\Contracts;

use App\Rag\Domain\RetrievedChunk;

interface VectorStore
{
    /**
     * Devuelve los fragmentos más parecidos al vector de la pregunta.
     *
     * @param  list<float>  $queryEmbedding
     * @return list<RetrievedChunk>
     */
    public function search(array $queryEmbedding, int $limit): array;
}
