<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Rag\Domain\Contracts\ChatModel;

final class FakeChatModel implements ChatModel
{
    public ?string $lastUserPrompt = null;

    public function __construct(private string $reply = 'Respuesta de prueba [1]') {}

    public function complete(string $system, string $user): string
    {
        $this->lastUserPrompt = $user;

        return $this->reply;
    }
}
