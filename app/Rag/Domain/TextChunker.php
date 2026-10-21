<?php

declare(strict_types=1);

namespace App\Rag\Domain;

use InvalidArgumentException;

/**
 * Trocea un texto en fragmentos de tamaño parecido, respetando párrafos y frases,
 * con un pequeño solapamiento para no perder contexto entre fragmentos.
 */
final readonly class TextChunker
{
    public function __construct(
        private int $maxChars = 800,
        private int $overlapChars = 120,
    ) {
        if ($overlapChars >= $maxChars) {
            throw new InvalidArgumentException('El solapamiento debe ser menor que el tamaño del fragmento.');
        }
    }

    /** @return list<string> */
    public function split(string $text): array
    {
        $text = trim(preg_replace("/\r\n?/", "\n", $text) ?? '');

        if ($text === '') {
            return [];
        }

        $chunks = [];
        $current = '';

        foreach ($this->sentences($text) as $sentence) {
            $candidate = $current === '' ? $sentence : $current.' '.$sentence;

            if (mb_strlen($candidate) <= $this->maxChars) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
                $current = $this->tail($current).' '.$sentence;
            } else {
                $current = $sentence;
            }

            // Una sola frase más larga que el máximo: se corta a la fuerza.
            while (mb_strlen($current) > $this->maxChars) {
                $chunks[] = mb_substr($current, 0, $this->maxChars);
                $current = mb_substr($current, $this->maxChars - $this->overlapChars);
            }
        }

        if (trim($current) !== '') {
            $chunks[] = $current;
        }

        return array_values(array_map(trim(...), $chunks));
    }

    /** @return list<string> */
    private function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+|\n{2,}/u', $text) ?: [];

        return array_values(array_filter(
            array_map(fn (string $s) => trim(preg_replace('/\s+/u', ' ', $s) ?? ''), $parts),
            fn (string $s) => $s !== '',
        ));
    }

    /** Últimos caracteres del fragmento anterior, cortados en un límite de palabra. */
    private function tail(string $chunk): string
    {
        $tail = mb_substr($chunk, -$this->overlapChars);
        $firstSpace = mb_strpos($tail, ' ');

        return $firstSpace === false ? $tail : mb_substr($tail, $firstSpace + 1);
    }
}
