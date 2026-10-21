<?php

declare(strict_types=1);

namespace App\Rag\Application;

use App\Rag\Domain\Answer;
use App\Rag\Domain\Contracts\ChatModel;
use App\Rag\Domain\PromptBuilder;

final readonly class AskQuestion
{
    public const NO_CONTEXT = 'No he encontrado información sobre eso en los documentos.';

    public function __construct(
        private Retriever $retriever,
        private ChatModel $chat,
    ) {}

    public function __invoke(string $question): Answer
    {
        $chunks = $this->retriever->retrieve($question);

        // Sin contexto relevante no llamamos al LLM: así no puede inventarse la respuesta.
        if ($chunks === []) {
            return new Answer(self::NO_CONTEXT, []);
        }

        $text = $this->chat->complete(PromptBuilder::SYSTEM, PromptBuilder::user($question, $chunks));

        return new Answer(trim($text), $chunks);
    }
}
