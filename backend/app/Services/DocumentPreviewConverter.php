<?php

namespace App\Services;

/**
 * Converts an Office document (DOCX or XLSX) to a PDF for read-only preview.
 *
 * The implementation must never touch the uploaded source file, its SHA-256,
 * its snapshots, or its audit trail. The converted PDF is a temporary,
 * on-demand artifact: it is never a record, never stored as a record, and
 * never gets a database row. It is served once and then deleted.
 */
interface DocumentPreviewConverter
{
    /**
     * Whether this converter is available on this Host.
     */
    public function isAvailable(): bool;

    /**
     * Convert a DOCX or XLSX file stored at $sourcePath to a PDF and write it
     * to $tempDir under a random unguessable name. Return the absolute path to
     * the written PDF, or throw on failure or timeout.
     *
     * $sourcePath is the path to an already-stored document file. The converter
     * must not modify the source file or its storage location.
     *
     * $tempDir is a dedicated temp folder outside public and record storage.
     */
    public function convert(string $sourcePath, string $tempDir): string;
}
