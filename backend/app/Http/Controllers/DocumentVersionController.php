<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\DocumentVersion;
use App\Models\SubmissionValidationRun;
use App\Services\AuthorizationService;
use App\Services\DocumentPermissionPolicy;
use App\Services\DocumentVersionStorageService;
use App\Services\DocumentAuditService;
use App\Services\DocumentPreviewService;
use Illuminate\Support\Facades\Storage;
use App\Services\DocumentDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentVersionController extends Controller
{
    public function replaceFiles(Request $request, Document $document, DocumentVersion $documentVersion, DocumentPermissionPolicy $policy, DocumentVersionStorageService $storage, DocumentAuditService $audit): JsonResponse
    {
        abort_unless((int) $documentVersion->document_id === (int) $document->id, 404);
        abort_unless($policy->canEdit($request->user(), $documentVersion), 403, 'You may not edit this document.');
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:'.config('app.upload_max_kb', 51200)],
        ]);
        $version = $storage->replaceCurrentFiles($documentVersion, $request->user(), $request->file('files', []), $audit);
        $audit->record('document_version', $version->id, $document, $request->user(), 'version.edited', $version->status, $version->status, null, [
            'files_count' => count($request->file('files', [])),
            'save_edit' => false,
        ]);
        return response()->json(['data' => $this->versionPayload($version)]);
    }

    public function saveEdit(Request $request, Document $document, DocumentVersion $documentVersion, DocumentPermissionPolicy $policy, DocumentVersionStorageService $storage, DocumentAuditService $audit): JsonResponse
    {
        abort_unless((int) $documentVersion->document_id === (int) $document->id, 404);
        abort_unless($policy->canEdit($request->user(), $documentVersion), 403, 'You may not edit this document.');
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:'.config('app.upload_max_kb', 51200)],
        ]);
        $version = $storage->replaceCurrentFiles($documentVersion, $request->user(), $request->file('files', []), $audit);
        $audit->record('document_version', $version->id, $document, $request->user(), 'version.edited', $version->status, $version->status, null, [
            'files_count' => count($request->file('files', [])),
            'save_edit' => true,
        ]);
        return response()->json(['data' => $this->versionPayload($version)]);
    }

    public function preview(Request $request, DocumentFile $documentFile, DocumentPermissionPolicy $policy, DocumentAuditService $audit, DocumentVersionStorageService $storage, DocumentPreviewService $previewService): mixed
    {
        $version = $documentFile->version()->with('document')->firstOrFail();
        $document = $version->document;
        abort_unless($policy->canView($request->user(), $version), 403, 'You may not preview this document.');

        $mediaType = strtolower((string) $documentFile->media_type);
        $previewable = in_array($mediaType, ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'], true);

        if ($mediaType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            || $mediaType === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
            // DOCX or XLSX -> convert with LibreOffice and serve the PDF.
            return $previewService->serveConvertedPdf($documentFile, $version, $document);
        }

        if (! $previewable) {
            return response()->json(['message' => 'Preview not available yet.'], 415);
        }

        abort_unless(Storage::disk('local')->exists($documentFile->storage_key), 404, 'The stored document file is missing.');
        $storedSha256 = hash_file('sha256', Storage::disk('local')->path($documentFile->storage_key));
        abort_unless($storedSha256 !== false && hash_equals($documentFile->sha256, $storedSha256), 500, 'The stored document file failed its integrity check.');

        $audit->record('document', $document->id, $document, $request->user(), 'document.viewed', null, null, null, [
            'document_version_id' => (int) $version->id,
            'document_file_id' => (int) $documentFile->id,
            'media_type' => $documentFile->media_type,
        ]);

        $safeName = str_replace('"', '', $documentFile->original_filename);

        return response()->file(
            Storage::disk('local')->path($documentFile->storage_key),
            [
                'Content-Type' => $documentFile->media_type ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function store(Request $request, Document $document, AuthorizationService $authorization, DocumentVersionStorageService $storage, DocumentAuditService $audit): JsonResponse
    {
        abort_unless(
            $authorization->allows($request->user(), 'document.create_revise', $document->owning_unit_id),
            403,
            'Your active Process Owner assignment does not include this document unit.',
        );

        $data = $request->validate([
            'change_summary' => ['nullable', 'string', 'max:4000'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'extensions:pdf,docx,xlsx,jpg,jpeg,png', 'max:'.config('app.upload_max_kb', 51200)],
        ]);

        $version = $storage->createVersion(
            $document,
            $request->user(),
            $data,
            $request->file('files', []),
            $audit,
        );

        return response()->json(['data' => $this->versionPayload($version)], 201);
    }

    public function download(Request $request, DocumentFile $documentFile, AuthorizationService $authorization, DocumentDistributionService $distributions, DocumentVersionStorageService $storage): mixed
    {
        $version = $documentFile->version()->with('document')->firstOrFail();
        $document = $version->document;
        abort_unless(
            $authorization->allows($request->user(), 'document.registry.view', $document->owning_unit_id)
                || $distributions->canAccessVersion($request->user(), (int) $version->id),
            404,
            'The document file was not found.',
        );

        return $storage->download($documentFile);
    }

    /** @return array<string, mixed> */
    public function versionPayload(DocumentVersion $version): array
    {
        return [
            'id' => $version->id,
            'sequence_no' => $version->sequence_no,
            // Null until step-5 registration (D-042).
            'revision_label' => $version->revision_label,
            'version_code' => $version->version_code,
            'revision_status' => $version->revision_label === null ? 'pending_registration' : 'registered',
            'proposed_effective_date' => $version->proposed_effective_date?->format('Y-m-d'),
            'effective_date' => $version->effective_date?->format('Y-m-d'),
            'next_review_date' => $version->next_review_date?->format('Y-m-d'),
            'effective_from' => $version->status === 'released' ? $version->effective_date?->format('Y-m-d') : null,
            'is_effective_from_future' => $version->status === 'released'
                && $version->effective_date?->format('Y-m-d') > \App\Models\Institution::localDate(),
            'superseded_at' => $version->superseded_at?->toISOString(),
            'supersession_remark' => $version->supersession_remark,
            'supersession_remark_date' => $version->supersession_remark_date?->format('Y-m-d'),
            'status' => $version->status,
            'reviewer_id' => $version->reviewer_id,
            'change_summary' => $version->change_summary,
            'created_at' => $version->created_at?->toISOString(),
            'files' => $version->files->map(fn (DocumentFile $file) => [
                'id' => $file->id,
                'original_filename' => $file->original_filename,
                'media_type' => $file->media_type,
                'byte_size' => $file->byte_size,
                'sha256' => $file->sha256,
                'uploaded_at' => $file->uploaded_at?->toISOString(),
                'is_current' => $file->is_current,
                'validation_runs' => SubmissionValidationRun::query()->where('document_file_id', $file->id)->orderBy('run_number')->get()->map(fn (SubmissionValidationRun $run) => [
                    'run_number' => $run->run_number,
                    'status' => $run->status,
                    'code_source' => $run->code_source,
                    'extracted_code' => $run->extracted_code,
                    'findings' => $run->findings,
                    'checked_at' => $run->checked_at?->toISOString(),
                ])->values(),
            ])->values(),
        ];
    }
}
