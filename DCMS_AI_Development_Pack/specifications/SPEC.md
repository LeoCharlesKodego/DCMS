# Fixed Document Approval Workflow Specification

**Status:** Approved — implemented 2026-11-25  
**Decision basis:** D-033, which supersedes D-003, D-004, D-017, D-029, and D-032  
**Scope:** Every controlled document version in ONP DCMS. There is no per-type or per-unit approval chain.

## 1. Summary

ONP DCMS runs one fixed five-step approval chain for every document type. It replaces the previously planned configurable workflow engine (`workflows/WORKFLOW_ENGINE.md`, retired). Institutions cannot add, reorder, remove, or scope approval stages, and there is no workflow-template editor.

| Step | Key | Name shown in the interface | Acting authority | Permission | Scope |
|---|---|---|---|---|---|
| 1 | — | Owner: Creation / Revision | Process Owner of the document | `document.create_revise` | owning organizational unit |
| 2 | `division_head_review` | Division: Review | Division Head of the unit that owns the document | `document.review.division_head` | owning organizational unit |
| 3 | `kmt_verification` | KMT: Format Review | Knowledge Management Team | `document.submission.verify` | institution |
| 4 | `mcc_approval` | MCC: Approval | Medical Center Chief | `document.master_copy.approve.manual_sop_guideline` | institution |
| 5 | `kmt_release` | KMT: Registration and Archiving | Knowledge Management Team | `document.release.registered` | institution |

Step 1 is the owner's submission action, not a stored workflow step: a submitted version is created with step 2 current and `workflow_pass_no` set.

## 2. Applicability rules

1. The same chain applies to policies, manuals, procedures (SOPs), guidelines, forms, and every other document type. The retired `document_types.approval_flow_profile` column and the per-type route selection no longer exist.
2. QMR, Department Head, and Service Chief keep their roles and read access to the document registry, but hold no decision authority in this workflow.
3. The Process Owner may not decide any step of their own document. The submitter (`created_by_user_id`) and the document `owner_user_id` are both excluded.
4. The acting account must be active and must still hold the step permission with the stated scope at the moment of the decision. Authority is revalidated on every action, never inferred from a queue entry.
5. A return or rejection ends the pass. The version goes back to step 1 and the owner must resubmit; resubmission opens the next pass at step 2 with `workflow_pass_no + 1`.
6. Approval is separate from release. The MCC's approval makes the version `approved`; only KMT's release makes it `released`.
7. One account may not decide two of steps 2, 3, and 4 in the same pass. Step 5 (release) is exempt, so the KMT account that performed KMT: Format Review may also perform KMT: Registration and Archiving on the same version.

## 3. Transition table

| # | From | Action / decision | Actor | Reason | To (version status) | Next step |
|---|---|---|---|---|---|---|
| 1 | `draft` or `returned_for_revision`, no workflow step | `submit` (lifecycle) | Process Owner | optional | `submitted` | Division: Review |
| 2 | Division: Review | `reviewed` — button **Forward to KMT** | owning Division Head | optional | `in_review` | KMT: Format Review |
| 2 | Division: Review | `returned_for_revision` — button **Return to Owner** | owning Division Head | required | `returned_for_revision` | none (step 1) |
| 3 | KMT: Format Review | `verified` — button **Accepted** | KMT | required when warnings or manual checks are resolved | `ready_for_approval` | MCC: Approval |
| 3 | KMT: Format Review | `returned_for_revision` — button **Corrections needed** | KMT | required | `returned_for_revision` | none (step 1) |
| 4 | MCC: Approval | `approved` — button **Approved** | MCC | optional | `approved` | KMT: Registration and Archiving |
| 4 | MCC: Approval | `returned_for_revision` — button **Returned** | MCC | required | `returned_for_revision` | none (step 1) |
| 4 | MCC: Approval | `rejected` — button **Rejected** | MCC | required | `returned_for_revision` | none (step 1) |
| 5 | KMT: Registration and Archiving | `propose_effective_date` (lifecycle) | Process Owner | — | `approved` | unchanged |
| 5 | KMT: Registration and Archiving | `confirm_effective_date` (lifecycle) | KMT | — | `approved` or `scheduled` | unchanged |
| 5 | KMT: Registration and Archiving | `release` (lifecycle) | KMT | optional | `released` | none; `workflow_step` cleared |

Rules for the table:

- A decision that does not belong to the current step is refused with HTTP 422; a step after release is refused with HTTP 409.
- A missing role, wrong unit scope, or inactive account is refused with HTTP 403.
- Returning or rejecting without a written reason is refused with HTTP 422.
- Decisions are append-only. A correction is a new decision in a later pass, never an edit of an earlier one.
- A rejection at step 4 is stored as its own `rejected` decision (audit event `version.rejected`). The version still returns to its owner with status `returned_for_revision`, but the decision record keeps "returned" and "rejected" distinct.
- Every step change writes an audit event with the actor, the step key, the pass number, the previous state, and the new state.

## 4. Status model

| Status | Meaning |
|---|---|
| `draft` | Never submitted, or a new revision being prepared. |
| `returned_for_revision` | Returned or rejected; waiting on the owner at step 1. |
| `submitted` | Pass opened; waiting on Division: Review. |
| `in_review` | Forwarded by the Division Head; waiting on KMT: Format Review. |
| `ready_for_approval` | Accepted by KMT; waiting on MCC: Approval. |
| `approved` | Approved by the MCC; waiting on the effective dates and KMT: Registration and Archiving. |
| `scheduled` | Effective date confirmed in the future. |
| `released` | Registered and archived as the effective controlled version. |
| `superseded` | A previously released version replaced by a newer release. |

Document-level status becomes `active` when a version is released. There is no `withdrawn` or `obsolete` action (see §6).

## 5. Recorded data

- `document_versions.workflow_step` holds the current step key or null.
- `document_versions.workflow_pass_no` counts resubmission passes; it is 0 for a version that has never been submitted.
- `document_workflow_decisions` stores `document_version_id`, `step_key`, `pass_no`, `actor_user_id`, `decision_type`, `comment`, and `decided_at`, append-only.
- `document_versions.version_code` is written only at release, as `<base_code> Rev <revision_label>`. The register continues to display `<base_code> Rev <current_revision_label>`.
- The register payload exposes each version's `workflow` state (step, step number, label, allowed decisions, whether the viewer can decide, waiting-on text, pass number) and, for a returned version, a `return_reason` block with the decision type, label, step, reason, actor, and timestamp.

## 6. Out of scope and deferred

- No withdrawal, obsolete-marking, or cancellation action. The prior released version becomes `superseded` when the next version is released; any withdrawal flow requires a new decision.
- No delegation, substitute reviewer, parallel stages, quorum above one, optional stages, or escalation.
- No per-document-type authority matrix and no workflow templates.
- No electronic signature beyond the authenticated action and its audit record (D-009 remains open).

## 7. API surface

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/api/documents/{document}/versions/{documentVersion}/actions` | `submit`, `propose_effective_date`, `confirm_effective_date`, `release` |
| `POST` | `/api/documents/{document}/versions/{documentVersion}/workflow-decisions` | `reviewed`, `verified`, `approved`, `returned_for_revision`, `rejected` |
| `GET` | `/api/documents` | Registry, including the viewer's `workflow` state and `return_reason` per version |

The decision endpoint checks the document/version pair, requires authentication and an active account, and returns the updated version with `workflow`, `decision_reason`, and `recorded_decision`.

## 8. Superseded artefacts

- `workflows/WORKFLOW_ENGINE.md` is retained for history and marked retired.
- The workflow template, template version, stage, eligible-role, instance, stage-instance, task, and legacy decision tables were dropped by migration `2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php`. Demo data still mid-flow was reset to `returned_for_revision` for resubmission.
- The `same_kmt_verify_release` setting and its history rows were removed; the same KMT account may verify and release, subject to §2.7.
- `document_types.approval_flow_profile` was removed.
