<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Records review, verification, approval and return decisions on the fixed workflow. */
class DocumentWorkflowController extends Controller
{
    public function store(
        Request $request,
        Document $document,
        DocumentVersion $documentVersion,
        DocumentWorkflowService $workflow,
        DocumentVersionController $versions,
    ): JsonResponse {
        abort_unless((int) $documentVersion->document_id === (int) $document->id, 404, 'The document version was not found.');

        $data = $request->validate([
            'decision_type' => ['required', 'string', Rule::in(['reviewed', 'verified', 'approved', 'rejected', 'returned_for_revision'])],
            'comment' => ['nullable', 'string', 'max:4000'],
        ]);

        $decision = $workflow->recordDecision($documentVersion, $request->user(), $data['decision_type'], $data['comment'] ?? null);
        $updated = $documentVersion->fresh()->load(['files', 'document']);

        return response()->json(['data' => $versions->versionPayload($updated) + [
            'workflow' => $workflow->stateFor($updated, $request->user()),
            'decision_reason' => $workflow->decisionReasonFor($updated, $request->user()),
            'return_history' => $workflow->returnHistoryFor($updated),
            'return_reason' => $workflow->returnReasonFor($updated),
            'recorded_decision' => [
                'id' => $decision->id,
                'step_key' => $decision->step_key,
                'decision_type' => $decision->decision_type,
                'comment' => $decision->comment,
                'decided_at' => $decision->decided_at?->toISOString(),
            ],
        ]], 201);
    }
}
