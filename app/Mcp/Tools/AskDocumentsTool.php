<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ReportsAiProviderErrors;
use App\Rag\Application\AskQuestion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('ask-documents')]
#[Title('Preguntar a los documentos')]
#[Description('Responde a una pregunta usando solo los documentos indexados. Devuelve la respuesta redactada por el modelo de la aplicación, con citas [n], y las fuentes usadas. Si no hay información relevante, lo indica sin inventar.')]
#[IsReadOnly]
class AskDocumentsTool extends Tool
{
    use ReportsAiProviderErrors;

    public function handle(Request $request, AskQuestion $ask): Response|ResponseFactory
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return $this->withAiProvider(
            fn () => Response::structured($ask($validated['question'])->toArray()),
        );
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()
                ->description('La pregunta, en lenguaje natural.')
                ->required(),
        ];
    }
}
