<?php

namespace App\Http\Controllers;

use App\Models\DocumentFile;
use App\Models\DocumentVersion;
use App\Services\DocumentAuditService;
use App\Services\DocumentPermissionPolicy;
use App\Services\DocumentVersionStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentFileDownloadController extends Controller
{
    public function download(
        Request $request,
        DocumentFile $documentFile,
        DocumentPermissionPolicy $policy,
        DocumentAuditService $audit,
        DocumentVersionStorageService $storage,
\App\Services\DocumentFontReader $fontReader
    ): mixed {
        $version = $documentFile->version()->with('document')->firstOrFail();
        $document = $version->document;

        // Only the Process Owner may download, and only while Drafting or
        // Returned, and only when the editor provider is 'none'.
        abort_unless(
            $policy->canDownloadForEdit($request->user(), $version),
            403,
            'You may not download this document.',
        );

        // Write an audit event per download. Do not modify the file.
        $audit->record('document_file', $documentFile->id, $document, $request->user(),
            'document.downloaded_for_edit', null, null, null, [
                'document_version_id' => $version->id,
                'document_file_id' => $documentFile->id,
                'media_type' => $documentFile->media_type,
                'original_filename' => $documentFile->original_filename,
            ]);

        return $storage->download($documentFile);
    }

    public function context(
        Request $request,
        DocumentFile $documentFile,
        DocumentPermissionPolicy $policy,
        DocumentVersionStorageService $storage,
        \App\Services\DocumentFontReader $fontReader
    ): array {
        $version = $documentFile->version()->with('document')->firstOrFail();
        $document = $version->document;

        abort_unless(
            $policy->canDownloadForEdit($request->user(), $version),
            403,
            'You may not download this document.',
        );

        // Fonts are informational and only readable from DOCX. Any failure to
        // read them must not block the download decision.
        $fonts = [];
        if ($documentFile->media_type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            try {
                $fonts = $fontReader->detectedFonts($storage->localPath($documentFile));
            } catch (\Throwable $e) {
                $fonts = [];
            }
        }

        return [
            'can_download_for_edit' => true,
            'detected_fonts' => $fonts,
        ];
    }
}
