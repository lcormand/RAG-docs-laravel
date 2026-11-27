<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use App\Models\Document;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Contracts\HasUriTemplate;
use Laravel\Mcp\Server\Resource;
use Laravel\Mcp\Support\UriTemplate;

#[Name('document')]
#[Title('Documento')]
#[Description('Texto completo de un documento indexado. El id aparece en list-documents y en los resultados de search-documents.')]
#[MimeType('text/markdown')]
class DocumentResource extends Resource implements HasUriTemplate
{
    public function uriTemplate(): UriTemplate
    {
        return new UriTemplate('rag://documents/{id}');
    }

    public function handle(Request $request): Response
    {
        $document = ctype_digit((string) $request->get('id'))
            ? Document::find((int) $request->get('id'))
            : null;

        if ($document === null) {
            return Response::error('No existe ningún documento con ese id.');
        }

        return Response::text("# {$document->title}\n\n{$document->content}");
    }
}
