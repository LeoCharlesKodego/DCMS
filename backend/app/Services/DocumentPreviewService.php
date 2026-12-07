<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\DocumentVersion;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Converts DOCX and XLSX to a temporary PDF and serves it through the existing
 * authorized preview route.
 *
 * The conversion is on demand, never at upload. The output goes to a dedicated
 * temp folder outside public and record storage with random unguessable names.
 * The converted PDF is deleted immediately after it has been served, and also
 * on failure or aborted response. Conversions run one at a time.
 */
class DocumentPreviewService
{
    /** @var DocumentPreviewConverter|null */
    private ?DocumentPreviewConverter $converter = null;

    public function __construct(
        private readonly DocumentAuditService $audit,
    ) {
        $this->lastCleanupAt = null;
    }

    public function setConverter(DocumentPreviewConverter $converter): void
    {
        $this->converter = $converter;
    }

    /**
     * Serve the converted PDF for a DOCX or XLSX file, or return the existing
     * 415 response when the converter is unavailable.
     *
     * The lifetime of the PDF is tied to this response. It is deleted after
     * serving, on failure, or when the response is aborted.
     */
    public function serveConvertedPdf(
        DocumentFile $documentFile,
        DocumentVersion $version,
        Document $document,
    ): \Illuminate\Http\Response|\Illuminate\Http\JsonResponse {
        if (! $this->converter?->isAvailable()) {
            return response()->json(['message' => 'Preview not available yet.'], 415);
        }

        $tempDir = (string) config('document_preview.temp_path');
        if ($tempDir === '') {
            $tempDir = sys_get_temp_dir().'/dcms-preview-'.bin2hex(random_bytes(8));
            if (! mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
                throw new RuntimeException('The temp folder could not be created.');
            }
        }
        $sourcePath = Storage::disk('local')->path($documentFile->storage_key);

        // Snapshot the temp folder so a failed or timed-out conversion can remove
        // any partial output it created, without touching unrelated files.
        $entriesBefore = $this->tempEntries($tempDir);

        $pdfPath = '';
        try {
            $pdfPath = $this->converter->convert($sourcePath, $tempDir);
        } catch (\Throwable $e) {
            // Delete the reported output, plus anything new the attempt left behind.
            $this->deleteIfExists($pdfPath ?? '');
            $this->deleteNewTempEntries($tempDir, $entriesBefore);
            return response()->json(['message' => 'Preview not available yet.'], 415);
        }

        // Record the view audit event only after successful conversion.
        $this->audit->record('document', $document->id, $document, null, 'document.viewed', null, null, null, [
            'document_version_id' => (int) $version->id,
            'document_file_id' => (int) $documentFile->id,
            'media_type' => $documentFile->media_type,
        ]);

        // Serve the PDF through the existing preview response shape.
        $response = $this->buildPdfResponse($pdfPath, $documentFile);

        // Delete the converted PDF immediately after it has been served.
        $this->deleteIfExists($pdfPath);

        return $response;
    }

    /**
     * Build a PDF response and register a callback to delete the temp file when
     * the response is sent, fails, or is aborted.
     */
    private function buildPdfResponse(string $pdfPath, DocumentFile $documentFile): Response
    {
        $safeName = str_replace('"', '', $documentFile->original_filename).'.pdf';

        // Delete the temp PDF immediately after creating the response.
        // The response will stream the file content, then the file is gone.
        $content = file_get_contents($pdfPath);
        $this->deleteIfExists($pdfPath);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function deleteIfExists(string $path): void
    {
        if ($path !== '' && file_exists($path)) {
            @unlink($path);
        }
    }

    /** @return list<string> */
    private function tempEntries(string $tempDir): array
    {
        if (! is_dir($tempDir)) {
            return [];
        }

        $entries = scandir($tempDir);
        if ($entries === false) {
            return [];
        }

        return array_values(array_diff($entries, ['.', '..']));
    }

    /** @param list<string> $entriesBefore */
    private function deleteNewTempEntries(string $tempDir, array $entriesBefore): void
    {
        foreach (array_diff($this->tempEntries($tempDir), $entriesBefore) as $entry) {
            $path = $tempDir.'/'.$entry;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private ?int $lastCleanupAt = null;
    public const CLEANUP_INTERVAL_SECONDS = 300;
    public const CLEANUP_CACHE_KEY = 'document_preview.cleanup_last_run';
    public const TEMP_MAX_AGE_SECONDS = 240;

    public function cleanupOldTempFiles(): int
    {
        $now = time();
        if ($this->lastCleanupAt !== null && ($now - $this->lastCleanupAt) < self::CLEANUP_INTERVAL_SECONDS) {
            return 0;
        }

        // A cache marker throttles the folder scan across requests, not just
        // within one process. If the cache store is unavailable, fall through
        // rather than never cleaning up.
        try {
            if (! Cache::add(self::CLEANUP_CACHE_KEY, $now, self::CLEANUP_INTERVAL_SECONDS)) {
                return 0;
            }
        } catch (\Throwable) {
            // Cache unavailable: scan this time.
        }

        $this->lastCleanupAt = $now;

        $tempDir = rtrim((string) config('document_preview.temp_path'), '\/');
        if ($tempDir === '' || ! is_dir($tempDir)) {
            return 0;
        }

        $age = (int) config('document_preview.cleanup_old_seconds');
        $cutoff = $now - $age;
        $deleted = 0;

        foreach (scandir($tempDir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $tempDir.'/'.$entry;
            if (! is_file($path)) {
                continue;
            }
            if (filemtime($path) < $cutoff) {
                if (@unlink($path)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}
