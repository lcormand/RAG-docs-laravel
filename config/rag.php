<?php

return [

    /*
    | API compatible con OpenAI.
    | - Ollama (gratis, local): http://localhost:11434/v1  · api_key: ollama
    | - OpenAI:                 https://api.openai.com/v1  · api_key: sk-...
    */
    'base_url' => env('RAG_BASE_URL', 'http://localhost:11434/v1'),
    'api_key' => env('RAG_API_KEY', 'ollama'),
    'chat_model' => env('RAG_CHAT_MODEL', 'llama3.2'),
    'embedding_model' => env('RAG_EMBEDDING_MODEL', 'nomic-embed-text'),
    'timeout' => (int) env('RAG_TIMEOUT', 120),

    'chunk_size' => (int) env('RAG_CHUNK_SIZE', 800),
    'chunk_overlap' => (int) env('RAG_CHUNK_OVERLAP', 120),
    'min_score' => (float) env('RAG_MIN_SCORE', 0.2),

    // Token Bearer para el endpoint MCP HTTP (/mcp). Vacío = sin autenticación.
    'mcp_token' => env('RAG_MCP_TOKEN'),

];
