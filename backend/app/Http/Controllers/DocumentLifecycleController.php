<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentLifecycleController extends Controller
{
    public function act(Request $request, Document $document, DocumentVersion $documentVersion, DocumentLifecycleService $lifecycle, DocumentVersionController $versions): JsonResponse
    {
        abort_unless((int) $documentVersion->document_id === (int) $document->id, 404, 'The document version was not found.');

        $data = $request->validate([
            'action' => ['required', Rule::in([
                'submit', 'register',
                'propose_effective_date', 'confirm_effective_date', 'release',
            ])],
            'reason' => ['nullable', 'string', 'max:4000'],
            'effective_date' => ['nullable', 'date_format:Y-m-d'],
            'retention_years' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'next_review_date' => ['nullable', 'date_format:Y-m-d'],
            'revision_kind' => ['nullable', Rule::in(['minor', 'major'])],
            'revision_label' => ['nullable', 'regex:/^\d+\.\d+$/'],
            'supersession_remark' => ['nullable', Rule::in(['SF', 'SS', 'sf', 'ss'])],
            'supersession_remark_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (in_array($data['action'], ['propose_effective_date', 'confirm_effective_date', 'release'], true)) {
            throw ValidationException::withMessages([
                'action' => sprintf(
                    'The "%s" action is retired. KMT: Registration and Archiving is recorded with the "register" action (D-042).',
                    $data['action'],
                ),
            ]);
        }

        $updated = $lifecycle->act($documentVersion, $request->user(), $data['action'], [
            'reason' => $data['reason'] ?? null,
            'effective_date' => $data['effective_date'] ?? null,
            'retention_years' => $data['retention_years'] ?? null,
            'next_review_date' => $data['next_review_date'] ?? null,
            'revision_kind' => $data['revision_kind'] ?? null,
            'revision_label' => $data['revision_label'] ?? null,
            'supersession_remark' => $data['supersession_remark'] ?? null,
            'supersession_remark_date' => $data['supersession_remark_date'] ?? null,
        ]);

        $loaded = $updated->load(['files', 'document.registeredBy']);
        $workflow = app(DocumentWorkflowService::class);

        return response()->json(['data' => $versions->versionPayload($loaded) + [
            'workflow' => $workflow->stateFor($loaded, $request->user()),
            'decision_reason' => $workflow->decisionReasonFor($loaded, $request->user()),
        ]]);
    }
}
