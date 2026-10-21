<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Rag\Application\AskQuestion;
use App\Rag\Domain\Contracts\ChatModel;
use App\Rag\Domain\Contracts\EmbeddingProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeChatModel;
use Tests\Fakes\FakeEmbeddingProvider;
use Tests\TestCase;

class RagFlowTest extends TestCase
{
    use RefreshDatabase;

    private FakeChatModel $chat;

    protected function setUp(): void
    {
        parent::setUp();

        // Sin red: sustituimos el proveedor real por fakes deterministas.
        $this->chat = new FakeChatModel('La bici eléctrica cuesta 45 € al día [1].');
        $this->app->instance(EmbeddingProvider::class, new FakeEmbeddingProvider);
        $this->app->instance(ChatModel::class, $this->chat);
    }

    #[Test]
    public function it_ingests_a_text_document_into_chunks(): void
    {
        $this->postJson('/api/documents', [
            'title' => 'Precios',
            'content' => 'La bici eléctrica cuesta 45 € al día. El casco es obligatorio.',
        ])
            ->assertCreated()
            ->assertJson(['title' => 'Precios', 'chunks_count' => 1]);

        $this->assertDatabaseCount('chunks', 1);
        $this->assertCount(8, Document::first()->chunks->first()->embedding);
    }

    #[Test]
    public function it_ingests_an_uploaded_markdown_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('faq.md', "# FAQ\n\nLa bici cuesta 25 €.");

        $this->post('/api/documents', ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJson(['title' => 'faq.md']);
    }

    #[Test]
    public function it_rejects_unsupported_files(): void
    {
        $file = UploadedFile::fake()->create('foto.png', 10, 'image/png');

        $this->post('/api/documents', ['file' => $file], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    #[Test]
    public function it_answers_with_the_most_relevant_sources(): void
    {
        $this->postJson('/api/documents', ['title' => 'Bicis', 'content' => 'La bici eléctrica cuesta 45 € al día.'])->assertCreated();
        $this->postJson('/api/documents', ['title' => 'RRHH', 'content' => 'Hay 25 días de vacaciones al año.'])->assertCreated();

        $response = $this->postJson('/api/ask', ['question' => '¿Cuánto cuesta la bici eléctrica?'])
            ->assertOk()
            ->assertJsonPath('answer', 'La bici eléctrica cuesta 45 € al día [1].');

        $this->assertSame('Bicis', $response->json('sources.0.document'));
        $this->assertStringContainsString('[1] (Bicis)', $this->chat->lastUserPrompt);
    }

    #[Test]
    public function it_does_not_call_the_llm_when_nothing_is_relevant(): void
    {
        $this->postJson('/api/documents', ['title' => 'RRHH', 'content' => 'Hay 25 días de vacaciones al año.'])->assertCreated();

        $this->postJson('/api/ask', ['question' => '¿Quién ganó el mundial de 2010?'])
            ->assertOk()
            ->assertJson(['answer' => AskQuestion::NO_CONTEXT, 'sources' => []]);

        $this->assertNull($this->chat->lastUserPrompt);
    }

    #[Test]
    public function deleting_a_document_removes_its_chunks(): void
    {
        $id = $this->postJson('/api/documents', ['title' => 'Bicis', 'content' => 'La bici cuesta 25 €.'])->json('id');

        $this->deleteJson("/api/documents/{$id}")->assertNoContent();

        $this->assertDatabaseCount('chunks', 0);
    }
}
