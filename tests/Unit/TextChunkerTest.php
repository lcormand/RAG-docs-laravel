<?php

namespace Tests\Unit;

use App\Rag\Domain\TextChunker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TextChunkerTest extends TestCase
{
    #[Test]
    public function it_returns_no_chunks_for_empty_text(): void
    {
        $this->assertSame([], (new TextChunker)->split("  \n\n "));
    }

    #[Test]
    public function short_text_stays_in_a_single_chunk(): void
    {
        $chunks = (new TextChunker(maxChars: 200, overlapChars: 20))->split('Hola. Esto es corto.');

        $this->assertSame(['Hola. Esto es corto.'], $chunks);
    }

    #[Test]
    public function long_text_is_split_without_exceeding_the_limit(): void
    {
        $text = str_repeat('Esta es una frase de prueba bastante normal. ', 60);

        $chunks = (new TextChunker(maxChars: 300, overlapChars: 50))->split($text);

        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(300, mb_strlen($chunk));
        }
    }

    #[Test]
    public function consecutive_chunks_overlap(): void
    {
        $text = implode(' ', array_map(fn ($i) => "Frase número {$i} del documento.", range(1, 40)));

        [$first, $second] = (new TextChunker(maxChars: 200, overlapChars: 60))->split($text);

        $lastWordsOfFirst = mb_substr($first, -25);
        $this->assertStringContainsString(trim(mb_substr($lastWordsOfFirst, (int) mb_strpos($lastWordsOfFirst, ' '))), $second);
    }

    #[Test]
    public function a_single_huge_sentence_is_hard_split(): void
    {
        $chunks = (new TextChunker(maxChars: 100, overlapChars: 10))->split(str_repeat('a', 350));

        $this->assertCount(4, $chunks);
        $this->assertSame(100, mb_strlen($chunks[0]));
    }

    #[Test]
    public function overlap_must_be_smaller_than_chunk_size(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TextChunker(maxChars: 100, overlapChars: 100);
    }
}
