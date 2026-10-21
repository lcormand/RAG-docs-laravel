<?php

declare(strict_types=1);

namespace App\Rag\Domain;

final class PromptBuilder
{
    public const SYSTEM = <<<'TXT'
        Eres un asistente que responde SOLO con la información de los fragmentos de contexto.
        - Responde en el idioma de la pregunta, de forma breve y clara.
        - Cita las fuentes con su número entre corchetes, por ejemplo [1] o [2].
        - Si el contexto no contiene la respuesta, di que no lo sabes. No inventes nada.
        TXT;

    /** @param  list<RetrievedChunk>  $chunks */
    public static function user(string $question, array $chunks): string
    {
        $context = implode("\n\n", array_map(
            fn (RetrievedChunk $chunk, int $i) => sprintf("[%d] (%s)\n%s", $i + 1, $chunk->documentTitle, $chunk->content),
            $chunks,
            array_keys($chunks),
        ));

        return "Contexto:\n{$context}\n\nPregunta: {$question}";
    }
}
