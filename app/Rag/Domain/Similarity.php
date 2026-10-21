<?php

declare(strict_types=1);

namespace App\Rag\Domain;

use InvalidArgumentException;

final class Similarity
{
    /**
     * Similitud coseno entre dos vectores: 1 = misma dirección, 0 = sin relación.
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            throw new InvalidArgumentException('Los vectores deben tener la misma dimensión.');
        }

        $dot = $normA = $normB = 0.0;

        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $normA += $value ** 2;
            $normB += $b[$i] ** 2;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
