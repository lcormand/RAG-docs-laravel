# RAG Docs · Laravel + Vue

Mini proyecto de **RAG (Retrieval-Augmented Generation)**: subes documentos y haces preguntas en un chat. La respuesta se genera **solo con la información de tus documentos** y cita las fuentes (`[1]`, `[2]`…).

- **Backend:** Laravel 13 (PHP 8.3+), arquitectura por capas (dominio / aplicación / infraestructura) y tests.
- **Frontend:** Vue 3 (Composition API) + Tailwind 4, servido con Vite.
- **IA:** cualquier API compatible con OpenAI. Por defecto **Ollama**, gratis y en local, o **OpenAI** cambiando el `.env`.
- **Vectores:** guardados en SQLite y búsqueda por similitud coseno en PHP, sin servicios extra.

---

## Cómo funciona

```
INDEXAR                                   PREGUNTAR
documento.md                              "¿Cuánto cuesta la bici eléctrica?"
   │                                          │
   ▼ TextChunker                              ▼ EmbeddingProvider
fragmentos de ~800 caracteres             vector de la pregunta
(con solapamiento)                            │
   │                                          ▼ VectorStore (similitud coseno)
   ▼ EmbeddingProvider                    los 4 fragmentos más parecidos
un vector por fragmento                       │   (si ninguno supera RAG_MIN_SCORE → "no lo sé",
   │                                          │    sin llamar al LLM)
   ▼                                          ▼ PromptBuilder + ChatModel
tabla chunks (SQLite)                     respuesta con citas [1] + fuentes
```

## Estructura

```
app/Rag/
├── Domain/                      ← lógica pura, sin Laravel (fácil de testear)
│   ├── Contracts/               EmbeddingProvider · ChatModel · VectorStore
│   ├── TextChunker.php          trocea respetando frases, con solapamiento
│   ├── Similarity.php           similitud coseno
│   ├── PromptBuilder.php        prompt con contexto numerado y reglas anti-alucinación
│   └── RetrievedChunk.php / Answer.php
├── Application/                 ← casos de uso
│   ├── IngestDocument.php       trocear → embeddings → guardar (en una transacción)
│   ├── Retriever.php            buscar fragmentos relevantes
│   └── AskQuestion.php          recuperar + generar respuesta
└── Infrastructure/              ← detalles intercambiables
    ├── OpenAiCompatibleClient.php   OpenAI / Ollama / LM Studio / Groq
    └── EloquentVectorStore.php      vectores en SQLite (JSON)

app/Http/Controllers/Rag/        DocumentController · AskController
app/Mcp/                         servidor MCP: Servers · Tools · Resources · Prompts
routes/api.php                   GET/POST/DELETE /api/documents · POST /api/ask
routes/ai.php                    servidor MCP: POST /mcp y `mcp:start rag-docs`
resources/js/                    App.vue · components/ · composables/ · api.js
resources/samples/               documentos de ejemplo (empresas ficticias)
tests/                           Unit (chunker, similitud) · Feature (flujo completo y MCP, con fakes)
```

El dominio depende de **contratos**, y `AppServiceProvider` decide la implementación. Por ejemplo, para pasar a pgvector o Qdrant solo hay que escribir otro `VectorStore`.

---

## Puesta en marcha

### 1. Requisitos
- PHP 8.3+ y Composer
- Node 20+
- [Ollama](https://ollama.com) (opción gratis) **o** una API key de OpenAI

### 2. Modelos de Ollama (solo la primera vez)
```bash
ollama pull nomic-embed-text   # embeddings (~270 MB)
ollama pull llama3.2           # chat (~2 GB)
```
Ollama tiene que estar abierto mientras uses la app.

> **Con OpenAI:** en el `.env`, comenta el bloque de Ollama y descomenta el de OpenAI con tu `sk-...`.

### 3. Instalar y arrancar
```bash
composer run setup        # instala dependencias, crea .env y la BD, migra y compila el front
php artisan rag:samples   # indexa los 2 documentos de ejemplo
composer run dev          # servidor + Vite
```
Abre **http://localhost:8000**.

Preguntas para probar:
- ¿Cuánto cuesta alquilar una bici eléctrica?
- ¿Hasta cuándo puedo cancelar gratis?
- ¿Cuántos días de vacaciones hay?
- ¿Quién ganó el mundial? → debe responder que no lo sabe

### 4. Tests
```bash
php artisan test
```
Los tests no llaman a ninguna IA: usan `FakeEmbeddingProvider` y `FakeChatModel` (`tests/Fakes`).

---

## Servidor MCP

La base de conocimiento también se puede consultar desde cualquier cliente [MCP](https://modelcontextprotocol.io) (Claude, ChatGPT, Cursor, VS Code…), gracias a [`laravel/mcp`](https://laravel.com/docs/mcp). Usa los mismos casos de uso que la API (`app/Mcp/`).

| Primitiva | Nombre | Qué hace |
|---|---|---|
| Tool | `search-documents` | Devuelve los fragmentos más relevantes con su puntuación, sin llamar al LLM. El cliente redacta la respuesta. |
| Tool | `ask-documents` | Respuesta redactada por el modelo de la app, con citas `[n]` y fuentes. |
| Tool | `list-documents` | Documentos indexados y su URI. |
| Tool | `ingest-document` | Indexa un texto o Markdown nuevo. |
| Resource | `rag://documents/{id}` | Texto completo de un documento. |
| Prompt | `answer-from-docs` | Plantilla: buscar → leer → responder citando. |

**Dos transportes** (`routes/ai.php`):

- **STDIO (local):** `php artisan mcp:start rag-docs`. Para Claude Desktop, Claude Code, Cursor y VS Code en tu máquina.
- **HTTP:** `POST /mcp` (Streamable HTTP). Para clientes remotos como ChatGPT o claude.ai. Necesita una URL pública con HTTPS (un despliegue o un túnel como `ngrok`).

Si expones `/mcp` fuera de local, define `RAG_MCP_TOKEN` en el `.env`. Así se exige `Authorization: Bearer <token>`.

### Conectar clientes

**Claude Code**
```bash
claude mcp add rag-docs -- php /ruta/al/proyecto/artisan mcp:start rag-docs
# o por HTTP:
claude mcp add --transport http rag-docs http://localhost:8000/mcp
```

**Claude Desktop / Cursor** (`claude_desktop_config.json` / `.cursor/mcp.json`)
```json
{
  "mcpServers": {
    "rag-docs": {
      "command": "php",
      "args": ["/ruta/al/proyecto/artisan", "mcp:start", "rag-docs"]
    }
  }
}
```

**VS Code** (`.vscode/mcp.json`)
```json
{
  "servers": {
    "rag-docs": { "type": "http", "url": "http://localhost:8000/mcp" }
  }
}
```

**ChatGPT** (Ajustes → Conectores → crear): URL `https://tu-dominio/mcp`.

**Probarlo a mano:** `php artisan mcp:inspector rag-docs` abre el MCP Inspector.

---

## Comandos útiles
| Comando | Qué hace |
|---|---|
| `php artisan rag:samples` | Indexa `resources/samples/*` |
| `php artisan rag:samples --fresh` | Borra todo y vuelve a indexar |
| `php artisan test` | Ejecuta los tests |

Si cambias de modelo de embeddings, ejecuta `rag:samples --fresh` (o vuelve a subir tus documentos). Cada modelo genera vectores de un tamaño distinto y no se pueden mezclar.

## Configuración (`.env`)
| Variable | Por defecto | Para qué |
|---|---|---|
| `RAG_BASE_URL` | `http://localhost:11434/v1` | API compatible con OpenAI |
| `RAG_API_KEY` | `ollama` | Clave de la API |
| `RAG_CHAT_MODEL` | `llama3.2` | Modelo que redacta la respuesta |
| `RAG_EMBEDDING_MODEL` | `nomic-embed-text` | Modelo de embeddings |
| `RAG_CHUNK_SIZE` / `RAG_CHUNK_OVERLAP` | `800` / `120` | Tamaño y solapamiento de fragmentos |
| `RAG_MIN_SCORE` | `0.2` | Similitud mínima para usar un fragmento |
| `RAG_MCP_TOKEN` | *(vacío)* | Token Bearer para `/mcp`; vacío = sin auth |

---

## Ideas para seguir
- **Streaming** de la respuesta (SSE) para verla escribirse en tiempo real.
- **PDF y DOCX** con `smalot/pdfparser` o `phpoffice/phpword`.
- **Cola** (`ShouldQueue`) para indexar documentos grandes sin bloquear la petición.
- **pgvector o Qdrant** como `VectorStore` cuando haya miles de fragmentos.
- **OAuth** en el servidor MCP (`Mcp::oauthRoutes()` + Passport) para clientes que lo exigen.
- **Historial de conversación** y reescritura de la pregunta con el contexto anterior.
