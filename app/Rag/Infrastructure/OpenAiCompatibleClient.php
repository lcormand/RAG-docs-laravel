<?php

declare(strict_types=1);

namespace App\Rag\Infrastructure;

use App\Rag\Domain\Contracts\ChatModel;
use App\Rag\Domain\Contracts\EmbeddingProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Cliente para cualquier API compatible con OpenAI: OpenAI, Ollama (local), LM Studio, Groq…
 * Solo cambia RAG_BASE_URL, RAG_API_KEY y los modelos en el .env.
 */
final readonly class OpenAiCompatibleClient implements ChatModel, EmbeddingProvider
{
    public function __construct(
        private string $baseUrl,
        private string $apiKey,
        private string $chatModel,
        private string $embeddingModel,
        private int $timeout = 60,
    ) {}

    public function embed(array $texts): array
    {
        $data = $this->http()
            ->post('/embeddings', ['model' => $this->embeddingModel, 'input' => $texts])
            ->throw()
            ->json('data');

        // OpenAI devuelve "index"; si un proveedor no lo manda, se mantiene el orden (usort es estable).
        usort($data, fn (array $a, array $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        return array_map(fn (array $item) => array_map(floatval(...), $item['embedding']), $data);
    }

    public function complete(string $system, string $user): string
    {
        return (string) $this->http()
            ->post('/chat/completions', [
                'model' => $this->chatModel,
                'temperature' => 0.2,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
            ])
            ->throw()
            ->json('choices.0.message.content', '');
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->withToken($this->apiKey)
            ->acceptJson()
            ->timeout($this->timeout)
            ->retry(2, 500, throw: false);
    }
}
