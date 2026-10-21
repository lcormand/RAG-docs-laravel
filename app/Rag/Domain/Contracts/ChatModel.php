<?php

declare(strict_types=1);

namespace App\Rag\Domain\Contracts;

interface ChatModel
{
    /**
     * Genera una respuesta a partir de un prompt de sistema y el mensaje del usuario.
     */
    public function complete(string $system, string $user): string;
}
