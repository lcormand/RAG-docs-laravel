<?php

use App\Models\Document;
use App\Rag\Application\IngestDocument;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Artisan::command('rag:samples {--fresh : Borra antes los documentos existentes}', function (IngestDocument $ingest) {
    if ($this->option('fresh')) {
        Document::query()->delete();
        $this->components->info('Documentos anteriores borrados.');
    }

    foreach (File::files(resource_path('samples')) as $file) {
        $this->components->task(
            "Indexando {$file->getFilename()}",
            fn () => $ingest($file->getFilenameWithoutExtension(), $file->getContents()),
        );
    }
})->purpose('Indexa los documentos de ejemplo de resources/samples');
