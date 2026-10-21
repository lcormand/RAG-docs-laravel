<?php

namespace App\Providers;

use App\Rag\Application\Retriever;
use App\Rag\Domain\Contracts\ChatModel;
use App\Rag\Domain\Contracts\EmbeddingProvider;
use App\Rag\Domain\Contracts\VectorStore;
use App\Rag\Domain\TextChunker;
use App\Rag\Infrastructure\EloquentVectorStore;
use App\Rag\Infrastructure\OpenAiCompatibleClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OpenAiCompatibleClient::class, fn () => new OpenAiCompatibleClient(
            baseUrl: config('rag.base_url'),
            apiKey: config('rag.api_key'),
            chatModel: config('rag.chat_model'),
            embeddingModel: config('rag.embedding_model'),
            timeout: config('rag.timeout'),
        ));

        // El dominio depende de contratos; aquí decidimos la implementación.
        $this->app->bind(EmbeddingProvider::class, OpenAiCompatibleClient::class);
        $this->app->bind(ChatModel::class, OpenAiCompatibleClient::class);
        $this->app->bind(VectorStore::class, EloquentVectorStore::class);

        $this->app->bind(TextChunker::class, fn () => new TextChunker(
            maxChars: config('rag.chunk_size'),
            overlapChars: config('rag.chunk_overlap'),
        ));

        $this->app->bind(Retriever::class, fn ($app) => new Retriever(
            embeddings: $app->make(EmbeddingProvider::class),
            store: $app->make(VectorStore::class),
            minScore: config('rag.min_score'),
        ));
    }

    public function boot(): void
    {
        //
    }
}
