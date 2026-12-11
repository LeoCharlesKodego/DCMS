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

        // Two download rights, never overlapping: the Process Owner downloads
        // for editing while Drafting/Returned (editor provider 'none'), and
        // KMT: Registration and Archiving downloads registered versions
        // (released/superseded) for archiving or printing (D-088).
        $forEdit = $policy->canDownloadForEdit($request->user(), $version);
        $registered = $policy->canDownloadRegistered($request->user(), $version);
        abort_unless($forEdit || $registered, 403, 'You may not download this document.');

        // Write an audit event per download. Do not modify the file.
        $audit->record('document_file', $documentFile->id, $document, $request->user(),
            $forEdit ? 'document.downloaded_for_edit' : 'document.downloaded_registered', null, null, null, [
                'document_version_id' => $version->id,
                'document_file_id' => $documentFile->id,
                'media_type' => $documentFile->media_type,
                'original_filename' => $documentFile->original_filename,
                'download_kind' => $forEdit ? 'edit' : 'registered',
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

        $forEdit = $policy->canDownloadForEdit($request->user(), $version);
        $registered = $policy->canDownloadRegistered($request->user(), $version);
        abort_unless($forEdit || $registered, 403, 'You may not download this document.');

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
            'can_download_for_edit' => $forEdit,
            'can_download_registered' => $registered,
            'detected_fonts' => $fonts,
        ];
    }
}
