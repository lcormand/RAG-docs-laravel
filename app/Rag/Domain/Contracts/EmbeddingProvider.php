<?php

declare(strict_types=1);

namespace App\Rag\Domain\Contracts;

interface EmbeddingProvider
{
    /**
     * Convierte textos en vectores. Devuelve un vector por texto, en el mismo orden.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array;
}
