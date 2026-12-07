<?php

namespace App\Console\Commands;

use App\Services\DocumentPreviewService;
use Illuminate\Console\Command;

class DocumentPreviewCleanupCommand extends Command
{
    protected $signature = 'docs:preview-cleanup
        {--force : run even when the converter is not available}';

    protected $description = 'Remove document-preview temp PDFs older than the configured age. Run on application start and on a schedule.';

    public function handle(DocumentPreviewService $service): int
    {
        $deleted = $service->cleanupOldTempFiles();
        $this->info('Removed '.$deleted.' old temp PDF(s).');
        return self::SUCCESS;
    }
}
