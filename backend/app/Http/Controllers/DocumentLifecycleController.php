<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'reviewer_id' => ['nullable', 'integer', 'exists:users,id'],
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
                    'The "%s" action is retired. KMT: Registration and Archiving is recorded with the "register" action.',
                    $data['action'],
                ),
            ]);
        }

        $updated = $lifecycle->act($documentVersion, $request->user(), $data['action'], [
            'reason' => $data['reason'] ?? null,
            'reviewer_id' => $data['reviewer_id'] ?? null,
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

    /**
     * System administrator: release a stuck Reviewer, or reassign the version to
     * another available Reviewer, with a required reason (D-087).
     */
    public function releaseReviewer(Request $request, Document $document, DocumentVersion $documentVersion, DocumentLifecycleService $lifecycle, DocumentVersionController $versions): JsonResponse
    {
        abort_unless((int) $documentVersion->document_id === (int) $document->id, 404, 'The document version was not found.');

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:4000'],
            'reviewer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $updated = $lifecycle->releaseReviewer($documentVersion, $request->user(), $data['reviewer_id'] ?? null, $data['reason']);
        $loaded = $updated->load(['files', 'document.registeredBy']);
        $workflow = app(DocumentWorkflowService::class);

        return response()->json(['data' => $versions->versionPayload($loaded) + [
            'workflow' => $workflow->stateFor($loaded, $request->user()),
            'decision_reason' => $workflow->decisionReasonFor($loaded, $request->user()),
        ]]);
    }

    /** Available submit options: reviewers and direct-to-MCC flag. */
    public function submitOptions(Request $request, Document $document, DocumentVersion $documentVersion): JsonResponse    {
        $unitId = (int) $document->owning_unit_id;
        $actor = $request->user();

        $committee = OrganizationalUnit::query()->whereKey($unitId)->first();
        $directToMcc = (bool) ($committee?->direct_to_mcc ?? false);

        $reviewers = [];
        if (! $directToMcc) {
            $reviewerRole = Role::query()->where('code', 'DIVISION_HEAD')->where('is_active', true)->first();
            if ($reviewerRole) {
                $today = \App\Models\Institution::localDate();
                $documentVersionId = (int) $documentVersion->id;
                $reviewers = DB::table('user_role_assignments as assignments')
                    ->join('users', 'users.id', '=', 'assignments.user_id')
                    ->where('assignments.role_id', $reviewerRole->id)
                    ->where('assignments.organizational_unit_id', $unitId)
                    ->where('users.is_active', true)
                    ->whereDate('assignments.valid_from', '<=', $today)
                    ->where(fn ($q) => $q->whereNull('assignments.valid_until')->orWhereDate('assignments.valid_until', '>=', $today))
                    ->whereNotExists(function ($query) use ($documentVersionId) {
                        // Busy = holds any submitted/returned version, except this
                        // version itself: resubmitting a returned document must
                        // offer its pinned Reviewer (D-082), who is reserved by
                        // this very version.
                        $query->select(DB::raw(1))
                            ->from('document_versions')
                            ->whereColumn('document_versions.reviewer_id', 'users.id')
                            ->where('document_versions.id', '!=', $documentVersionId)
                            ->whereIn('document_versions.status', ['submitted', 'returned_for_revision']);
                    })
                    ->orderBy('users.id')
                    ->get(['users.id as id', 'users.name as name'])
                    ->map(fn ($r) => ['id' => (int) $r->id, 'name' => $r->name])
                    ->values()->all();
            }
        }

        return response()->json(['data' => [
            'direct_to_mcc' => $directToMcc,
            'reviewers' => $reviewers,
            'can_submit' => $directToMcc || count($reviewers) > 0,
        ]]);
    }
}
