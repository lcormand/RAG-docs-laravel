<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Rag\Domain\Contracts\EmbeddingProvider;

/**
 * Embeddings deterministas sin red: cuenta palabras clave por dimensión.
 * Textos que comparten palabras quedan "cerca", suficiente para probar el flujo.
 */
final class FakeEmbeddingProvider implements EmbeddingProvider
{
    private const VOCABULARY = ['bici', 'eléctrica', 'precio', 'cuesta', 'vacaciones', 'días', 'cancelar', 'casco'];

    public int $calls = 0;

    public function embed(array $texts): array
    {
        $this->calls++;

        return array_map(function (string $text): array {
            $text = mb_strtolower($text);

            return array_map(
                fn (string $word) => (float) substr_count($text, $word),
                self::VOCABULARY,
            );
        }, $texts);
    }
}
