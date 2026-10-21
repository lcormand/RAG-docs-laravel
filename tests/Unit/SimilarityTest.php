<?php

namespace Tests\Unit;

use App\Rag\Domain\Similarity;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SimilarityTest extends TestCase
{
    #[Test]
    public function identical_vectors_have_similarity_one(): void
    {
        $this->assertEqualsWithDelta(1.0, Similarity::cosine([1, 2, 3], [1, 2, 3]), 1e-9);
    }

    #[Test]
    public function orthogonal_vectors_have_similarity_zero(): void
    {
        $this->assertEqualsWithDelta(0.0, Similarity::cosine([1, 0], [0, 1]), 1e-9);
    }

    #[Test]
    public function magnitude_does_not_matter(): void
    {
        $this->assertEqualsWithDelta(1.0, Similarity::cosine([1, 1], [5, 5]), 1e-9);
    }

    #[Test]
    public function zero_vector_returns_zero(): void
    {
        $this->assertSame(0.0, Similarity::cosine([0, 0], [1, 1]));
    }

    #[Test]
    public function different_dimensions_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Similarity::cosine([1, 2], [1, 2, 3]);
    }
}
