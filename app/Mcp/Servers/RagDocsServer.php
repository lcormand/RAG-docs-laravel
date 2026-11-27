<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Prompts\AnswerFromDocsPrompt;
use App\Mcp\Resources\DocumentResource;
use App\Mcp\Tools\AskDocumentsTool;
use App\Mcp\Tools\IngestDocumentTool;
use App\Mcp\Tools\ListDocumentsTool;
use App\Mcp\Tools\SearchDocumentsTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Expone la base de conocimiento del RAG a cualquier cliente MCP
 * (Claude, ChatGPT, Cursor, VS Code…). Reutiliza los mismos casos de uso
 * que la API HTTP: el MCP es solo otra "puerta de entrada".
 */
#[Name('RAG Docs')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
    Base de conocimiento con los documentos internos indexados en esta aplicación.

    Cómo usarla:
    - `search-documents`: devuelve los fragmentos más relevantes para una consulta, con su puntuación.
      Es la opción preferida: tú redactas la respuesta y citas el documento de cada fragmento.
    - `ask-documents`: si prefieres una respuesta ya redactada por el modelo de la aplicación, con citas [n].
    - `list-documents`: qué documentos hay indexados.
    - Recurso `rag://documents/{id}`: texto completo de un documento, cuando un fragmento no basta.
    - `ingest-document`: añade un documento nuevo (texto o Markdown) a la base de conocimiento.

    Responde solo con lo que digan los documentos. Si la búsqueda no devuelve fragmentos,
    di que los documentos no contienen esa información en vez de inventarla.
    MARKDOWN)]
class RagDocsServer extends Server
{
    protected array $tools = [
        SearchDocumentsTool::class,
        AskDocumentsTool::class,
        ListDocumentsTool::class,
        IngestDocumentTool::class,
    ];

    protected array $resources = [
        DocumentResource::class,
    ];

    protected array $prompts = [
        AnswerFromDocsPrompt::class,
    ];
}
