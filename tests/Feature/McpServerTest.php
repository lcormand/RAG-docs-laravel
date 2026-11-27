<?php

namespace Tests\Feature;

use App\Mcp\Prompts\AnswerFromDocsPrompt;
use App\Mcp\Resources\DocumentResource;
use App\Mcp\Servers\RagDocsServer;
use App\Mcp\Tools\AskDocumentsTool;
use App\Mcp\Tools\IngestDocumentTool;
use App\Mcp\Tools\ListDocumentsTool;
use App\Mcp\Tools\SearchDocumentsTool;
use App\Rag\Application\AskQuestion;
use App\Rag\Application\IngestDocument;
use App\Rag\Domain\Contracts\ChatModel;
use App\Rag\Domain\Contracts\EmbeddingProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeChatModel;
use Tests\Fakes\FakeEmbeddingProvider;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private FakeChatModel $chat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chat = new FakeChatModel('La bici eléctrica cuesta 45 € al día [1].');
        $this->app->instance(EmbeddingProvider::class, new FakeEmbeddingProvider);
        $this->app->instance(ChatModel::class, $this->chat);
    }

    private function ingest(string $title, string $content): int
    {
        return app(IngestDocument::class)($title, $content)->id;
    }

    #[Test]
    public function search_returns_the_most_relevant_chunks_without_calling_the_llm(): void
    {
        $bicis = $this->ingest('Bicis', 'La bici eléctrica cuesta 45 € al día.');
        $this->ingest('RRHH', 'Hay 25 días de vacaciones al año.');

        RagDocsServer::tool(SearchDocumentsTool::class, ['query' => '¿Cuánto cuesta la bici eléctrica?'])
            ->assertOk()
            ->assertStructuredContentPath('results.0.document', 'Bicis')
            ->assertStructuredContentPath('results.0.document_uri', "rag://documents/{$bicis}");

        $this->assertNull($this->chat->lastUserPrompt);
    }

    #[Test]
    public function search_validates_its_arguments(): void
    {
        RagDocsServer::tool(SearchDocumentsTool::class, ['query' => 'x', 'limit' => 50])
            ->assertHasErrors();
    }

    #[Test]
    public function ask_answers_with_sources(): void
    {
        $this->ingest('Bicis', 'La bici eléctrica cuesta 45 € al día.');

        RagDocsServer::tool(AskDocumentsTool::class, ['question' => '¿Cuánto cuesta la bici eléctrica?'])
            ->assertOk()
            ->assertStructuredContentPath('answer', 'La bici eléctrica cuesta 45 € al día [1].')
            ->assertStructuredContentPath('sources.0.document', 'Bicis');
    }

    #[Test]
    public function ask_says_it_does_not_know_when_nothing_is_relevant(): void
    {
        $this->ingest('RRHH', 'Hay 25 días de vacaciones al año.');

        RagDocsServer::tool(AskDocumentsTool::class, ['question' => '¿Quién ganó el mundial de 2010?'])
            ->assertOk()
            ->assertStructuredContentPath('answer', AskQuestion::NO_CONTEXT);

        $this->assertNull($this->chat->lastUserPrompt);
    }

    #[Test]
    public function ask_reports_a_clear_error_when_the_ai_provider_is_down(): void
    {
        $this->app->instance(ChatModel::class, new class implements ChatModel
        {
            public function complete(string $system, string $user): string
            {
                throw new ConnectionException('Connection refused');
            }
        });
        $this->ingest('Bicis', 'La bici eléctrica cuesta 45 € al día.');

        RagDocsServer::tool(AskDocumentsTool::class, ['question' => '¿Cuánto cuesta la bici eléctrica?'])
            ->assertHasErrors(['No puedo conectar con el modelo de IA']);
    }

    #[Test]
    public function it_lists_documents(): void
    {
        $id = $this->ingest('Bicis', 'La bici cuesta 25 €.');

        RagDocsServer::tool(ListDocumentsTool::class)
            ->assertOk()
            ->assertStructuredContentPath('documents.0.title', 'Bicis')
            ->assertStructuredContentPath('documents.0.uri', "rag://documents/{$id}");
    }

    #[Test]
    public function it_ingests_a_document(): void
    {
        RagDocsServer::tool(IngestDocumentTool::class, ['title' => 'Precios', 'content' => 'La bici eléctrica cuesta 45 € al día.'])
            ->assertOk()
            ->assertStructuredContentPath('title', 'Precios')
            ->assertStructuredContentPath('chunks_count', 1);

        $this->assertDatabaseCount('chunks', 1);
    }

    #[Test]
    public function it_rejects_an_empty_document(): void
    {
        RagDocsServer::tool(IngestDocumentTool::class, ['title' => 'Vacío', 'content' => "   \n  "])
            ->assertHasErrors();

        $this->assertDatabaseCount('documents', 0);
    }

    #[Test]
    public function the_document_resource_returns_the_full_text(): void
    {
        $id = $this->ingest('Bicis', 'La bici eléctrica cuesta 45 € al día.');

        RagDocsServer::resource(DocumentResource::class, ['id' => $id])
            ->assertOk()
            ->assertSee(['# Bicis', 'La bici eléctrica cuesta 45 € al día.']);
    }

    #[Test]
    public function the_document_resource_handles_unknown_ids(): void
    {
        RagDocsServer::resource(DocumentResource::class, ['id' => 999])
            ->assertHasErrors(['No existe ningún documento con ese id.']);
    }

    #[Test]
    public function the_prompt_guides_the_client_to_search_and_cite(): void
    {
        RagDocsServer::prompt(AnswerFromDocsPrompt::class, ['question' => '¿Cuántos días de vacaciones hay?'])
            ->assertOk()
            ->assertSee(['¿Cuántos días de vacaciones hay?', 'search-documents']);
    }

    #[Test]
    public function the_http_endpoint_requires_the_token_when_configured(): void
    {
        config(['rag.mcp_token' => 'secreto']);

        $initialize = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => new \stdClass,
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ];

        $this->postJson('/mcp', $initialize)->assertUnauthorized();

        $this->postJson('/mcp', $initialize, ['Authorization' => 'Bearer secreto'])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'RAG Docs');
    }
}
