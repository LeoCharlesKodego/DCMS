<?php

namespace App\Console\Commands;

use App\Services\DocumentPreviewConverter;
use App\Services\LibreOfficePreviewConverter;
use Illuminate\Console\Command;
use RuntimeException;

class ConvertDocumentForPreview extends Command
{
    protected $signature = 'docs:convert-preview
        {source : Path to the DOCX or XLSX file to convert}
        {output : Path to write the resulting PDF to}';

    protected $description = 'Convert a DOCX or XLSX to a PDF with the LibreOffice preview converter, for eye comparison with Word. Refuses to write anywhere inside storage or record folders.';

    public function handle(DocumentPreviewConverter $converter): int
    {
        $source = (string) $this->argument('source');
        $output = (string) $this->argument('output');

        $this->refuseStorageAndRecordPaths($source, $output);

        if (! is_file($source)) {
            $this->error('Source file not found: '.$source);
            return self::FAILURE;
        }

        $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        if (! in_array($ext, ['docx', 'xlsx'], true)) {
            $this->error('Only DOCX and XLSX may be converted for preview.');
            return self::FAILURE;
        }

        if ($converter->isAvailable()) {
            $pdfPath = $converter->convert($source, dirname($output));
            if ($pdfPath !== $output) {
                rename($pdfPath, $output);
            }
            $this->info('Wrote PDF: '.$output);
            return self::SUCCESS;
        }

        $this->error('The document preview converter is not available on this Host. Set DOCUMENT_PREVIEW_LIBREOFFICE_PATH and DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE in .env.');
        return self::FAILURE;
    }

    private function refuseStorageAndRecordPaths(string $source, string $output): void
    {
        $storage = storage_path('');
        $recordPrefixes = [
            'documents/',
            'document_migration_batches/',
            'document_migration_items/',
        ];

        foreach ([$source, $output] as $path) {
            if (str_starts_with($path, $storage)) {
                throw new RuntimeException('Refusing to operate inside the storage directory: '.$path);
            }
            foreach ($recordPrefixes as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    throw new RuntimeException('Refusing to operate inside a record folder: '.$path);
                }
            }
        }
    }
}
