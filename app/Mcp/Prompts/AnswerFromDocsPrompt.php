<?php

declare(strict_types=1);

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('answer-from-docs')]
#[Title('Responder con los documentos')]
#[Description('Responde a una pregunta basándote solo en los documentos indexados y citando las fuentes.')]
class AnswerFromDocsPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:1000'],
        ]);

        return Response::text(<<<TEXT
            Responde a esta pregunta usando solo la base de conocimiento RAG Docs:

            {$validated['question']}

            1. Llama a `search-documents` con la pregunta (reformúlala si los resultados son pobres).
            2. Si un fragmento se queda corto, lee el documento completo con su `document_uri`.
            3. Redacta la respuesta citando cada dato con el título del documento entre corchetes.
            4. Si no hay fragmentos relevantes, di que los documentos no contienen esa información. No la inventes.
            TEXT);
    }

    public function arguments(): array
    {
        return [
            new Argument('question', 'La pregunta que quieres responder con los documentos.', required: true),
        ];
    }
}
