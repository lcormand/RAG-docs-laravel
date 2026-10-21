<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rag;

use App\Http\Controllers\Controller;
use App\Rag\Application\AskQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AskController extends Controller
{
    public function __invoke(Request $request, AskQuestion $ask): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return response()->json($ask($validated['question'])->toArray());
    }
}
