<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rag;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Rag\Application\IngestDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    public function index(): JsonResponse
    {
        $documents = Document::query()
            ->withCount('chunks')
            ->latest()
            ->get(['id', 'title', 'created_at']);

        return response()->json($documents);
    }

    public function store(Request $request, IngestDocument $ingest): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required_without:content', 'file', 'extensions:txt,md', 'max:2048'],
            'title' => ['required_without:file', 'nullable', 'string', 'max:255'],
            'content' => ['required_without:file', 'nullable', 'string', 'max:200000'],
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $title = $validated['title'] ?? $file->getClientOriginalName();
            $content = $file->get();
        } else {
            $title = $validated['title'];
            $content = $validated['content'];
        }

        $document = $ingest($title, $content);

        return response()->json($document->only(['id', 'title', 'chunks_count']), 201);
    }

    public function destroy(Document $document): Response
    {
        $document->delete();

        return response()->noContent();
    }
}
