# Fixed Document Approval Workflow Specification

**Status:** Approved — implemented 2026-11-25; registration model revised 2026-11-26; committee and direct path added 2026-12-09 (D-080 to D-086)

**Decision basis:** D-033, D-041, D-042, D-080 to D-086. D-041 confirms the fixed chain and adds the return rules; D-042 replaces the step-5 effective-date handshake and moves Rev/version assignment to registration. D-080 to D-086 repurpose organizational units as committees and add an optional direct-to-MCC path.

**Scope:** Every controlled document version in ONP DCMS. There is no per-type or per-unit approval chain. The fixed five-step chain is the default; the direct path is additive only (D-085) and applies to committees where "May submit directly to MCC" is enabled (D-084/D-086).

## 1. Summary

ONP DCMS runs one fixed five-step approval chain for every document type. It replaces the previously planned configurable workflow engine (`workflows/WORKFLOW_ENGINE.md`, retired). Institutions cannot add, reorder, remove, or scope approval stages, and there is no workflow-template editor.

| Step | Key | Name shown in the interface | Acting authority | Permission | Scope |
|---|---|---|---|---|---|
| 1 | — | Owner: Creation / Revision | Process Owner of the document | `document.create_revise` | owning organizational unit |
| 2 | `division_head_review` | Division: Review | Reviewer chosen by the Owner at submit time (cross-committee allowed) | `document.review.division_head` | owning organizational unit |
| 3 | `kmt_verification` | KMT: Format Review | Knowledge Management Team | `document.submission.verify` | institution |
| 4 | `mcc_approval` | MCC: Approval | Medical Center Chief | `document.master_copy.approve.manual_sop_guideline` | institution |
| 5 | `kmt_release` | KMT: Registration and Archiving | Knowledge Management Team | `document.release.registered` | institution |

Step 1 is the owner's submission action, not a stored workflow step: a submitted version is created with step 2 current and `workflow_pass_no` set. Step 5 is the only point at which the official Rev/version label is assigned and the version becomes `released`.

**Direct path (D-086, additive only):** When a committee has "May submit directly to MCC" enabled, the Owner may submit directly to MCC approval, skipping Division: Review and KMT Format Review. MCC acts as both reviewer and approver for direct-path documents. After MCC approval, the version goes directly to registration/release, bypassing `kmt_release`. The normal five-step chain is unchanged for all other committees (D-085).

## 2. Applicability rules

1. The same chain applies to policies, manuals, procedures (SOPs), guidelines, forms, and every other document type. The retired `document_types.approval_flow_profile` column and the per-type route selection no longer exist.
2. QMR, Department Head, and Service Chief keep their roles and read access to the document registry, but hold no decision authority in this workflow.
3. The Process Owner may not decide any step of their own document. The submitter (`created_by_user_id`) and the document `owner_user_id` are both excluded.
4. The acting account must be active and must still hold the step permission with the stated scope at the moment of the decision. Authority is revalidated on every action, never inferred from a queue entry.
5. A return or rejection ends the pass. The version goes back to step 1 and the owner must resubmit; resubmission opens the next pass at step 2 with `workflow_pass_no + 1`.
6. Approval is separate from registration. The MCC's approval makes the version `approved`; only KMT's registration makes it `released` and records the Rev label, registration timestamp, registering KMT user, effective date, retention, and next review date.
7. One account may not decide two of steps 2, 3, and 4 in the same pass. Step 5 (registration) is exempt, so the KMT account that performed KMT: Format Review may also register the same version.
8. Every return to the owner requires a written comment. Returning with an empty comment is refused with HTTP 422. This applies to Division: Review, KMT: Format Review, and both MCC Returned and Rejected outcomes.
9. "Returned" and "Rejected" at MCC are the same outcome: the version returns to its owner and may be resubmitted. It is never closed.
10. After the owner corrects a returned document, the version restarts at step 2 (Division: Review), whichever step returned it. There is no path from step 1 directly to step 3 or step 4.
11. The server refuses any status transition that skips a step. A decision that does not belong to the current step is refused with HTTP 422; a step after registration is refused with HTTP 409.
12. All return comments remain in the append-only decision history with the actor, timestamp, step key and number, pass number, and comment text. The owner sees every return comment on the returned version, not only the latest one.
13. **Reviewer selection (D-082/D-083):** At submit time, the Owner chooses an available Reviewer for the document. The Reviewer is "busy" until the document is forwarded to KMT, then available again. Cross-committee review is allowed. If no Reviewer is available and the committee is not direct-to-MCC, submission is blocked.
14. **Direct-to-MCC exception (D-084/D-086):** If the Owner's committee has "May submit directly to MCC" enabled, the Owner may submit directly to MCC without choosing a Reviewer. MCC acts as both reviewer and approver. This exception applies only to committees with the setting enabled.

## 3. Transition table

| # | From | Action / decision | Actor | Reason | To (version status) | Next step |
|---|---|---|---|---|---|---|
| 1 | `draft` or `returned_for_revision`, no workflow step | `submit` (lifecycle) | Process Owner | optional | `submitted` | Division: Review |
| 1D | `draft` or `returned_for_revision`, no workflow step, direct-to-MCC committee | `submit` (lifecycle, direct path) | Process Owner | optional | `submitted` | MCC: Approval (direct path) |
| 2 | Division: Review | `reviewed` — button **Forward to KMT** | owning Reviewer | optional | `in_review` | KMT: Format Review |
| 2 | Division: Review | `returned_for_revision` — button **Return to Owner** | owning Reviewer | required | `returned_for_revision` | none (step 1) |
| 3 | KMT: Format Review | `verified` — button **Accepted** | KMT | required when warnings or manual checks are resolved | `ready_for_approval` | MCC: Approval |
| 3 | KMT: Format Review | `returned_for_revision` — button **Corrections needed** | KMT | required | `returned_for_revision` | none (step 1) |
| 4 | MCC: Approval | `approved` — button **Approved** | MCC | optional | `approved` | KMT: Registration and Archiving |
| 4 | MCC: Approval | `returned_for_revision` — button **Returned** | MCC | required | `returned_for_revision` | none (step 1) |
| 4 | MCC: Approval | `rejected` — button **Rejected** | MCC | required | `returned_for_revision` | none (step 1) |
| 4D | MCC: Approval (direct path) | `approved` — button **Approved** | MCC | optional | `released` | none; `workflow_step` cleared |
| 4D | MCC: Approval (direct path) | `returned_for_revision` — button **Returned** | MCC | required | `returned_for_revision` | none (step 1) |
| 4D | MCC: Approval (direct path) | `rejected` — button **Rejected** | MCC | required | `returned_for_revision` | none (step 1) |
| 5 | KMT: Registration and Archiving | `register` — button **Register and archive** | KMT | registration fields below | `released` | none; `workflow_step` cleared |
| — | `returned_for_revision` | `submit` (lifecycle) | Process Owner | optional | `submitted` | Division: Review (new pass) |

Registration fields (step 5):

- `effective_date` — Date of Effectivity, defaulting to the registration date and editable by KMT.
- `retention_years` — entered by KMT. The retention period counts from the Date of Effectivity (D-052); the Document Control Register row shows a "Retention until" date of effectivity + retention years.
- `next_review_date` — defaulting to Date of Effectivity + 3 years and editable by KMT.
- `supersession_remark` — optional `SF` (Superseded-Reference) or `SS` (Superseded-Shredded) with a date, recorded on the prior released version when a revision is registered.

Rules for the table:

- A missing role, wrong unit scope, or inactive account is refused with HTTP 403.
- Returning or rejecting without a written reason is refused with HTTP 422.
- Registration requires the effective date, retention years, and next review date. A missing field is refused with HTTP 422.
- Rev/version assignment happens only in the step-5 registration action. Before registration the version has no `revision_label` or `version_code`; the interface shows it as pending registration.
- Registration is the release event. A future Date of Effectivity is recorded on the released version; it does not create a separate `scheduled` state or a second KMT confirmation step. The registry and the distribution inbox show **“Effective from <date>”** prominently for a registered version whose Date of Effectivity is in the future, and the prior version is superseded at registration (the resulting gap is open under D-043 item 11).
- Registering a revision marks each previously `released` version of the same document `superseded`, records `superseded_at`, and keeps the optional SF/SS remark and date.
- Decisions are append-only. A correction is a new decision in a later pass, never an edit of an earlier one.
- A rejection at step 4 is stored as its own `rejected` decision (audit event `version.rejected`). The version still returns to its owner with status `returned_for_revision`, but the decision record keeps "returned" and "rejected" distinct.
- Every step change writes an audit event with the actor, the step key, the pass number, the previous state, and the new state.

## 4. Status model

| Status | Meaning |
|---|---|
| `draft` | Never submitted, or a new revision being prepared. No Rev label exists yet. |
| `returned_for_revision` | Returned or rejected; waiting on the owner at step 1. |
| `submitted` | Pass opened; waiting on Division: Review. |
| `submitted` (direct path) | Pass opened; waiting on MCC: Approval (direct path only). |
| `in_review` | Forwarded by the Reviewer; waiting on KMT: Format Review. |
| `ready_for_approval` | Accepted by KMT; waiting on MCC: Approval. |
| `approved` | Approved by the MCC; waiting on KMT: Registration and Archiving. |
| `released` | Registered and archived as the effective controlled version; Rev label, registration timestamp, and registering KMT are recorded. |
| `superseded` | A previously released version replaced when a newer version was registered. |

Document-level status becomes `active` when a version is registered. Code assignment uses `pending_code` and then `code_assigned`; the term `registered` and the timestamp `registered_at` mean step 5 only. No separate `registered` document status is used — the event is registration and the document-level state is `active`. There is no `withdrawn` or `obsolete` action (see §6).

## 5. Recorded data

- `documents.code_assigned_at` and `documents.code_assigned_by_user_id` record the pre-review code assignment.
- `documents.registered_at` and `documents.registered_by_user_id` are written only at step 5.
- `document_versions.workflow_step` holds the current step key or null. Step 5 persists the key `kmt_release` for backward compatibility with existing rows, audit events, and decisions; its label, action, and permission are **KMT: Registration and Archiving** / `register` / `document.release.registered`. The key is not renamed by the implementation.
- `document_versions.workflow_pass_no` counts resubmission passes; it is 0 for a version that has never been submitted.
- `document_workflow_decisions` stores `document_version_id`, `step_key`, `pass_no`, `actor_user_id`, `decision_type`, `comment`, and `decided_at`, append-only.
- `document_versions.revision_label` is null until registration. `document_versions.version_code` is written at registration as `<base_code> Rev <revision_label>`. `documents.current_revision_label` is updated at registration only.
- `document_versions.effective_date`, `document_versions.next_review_date`, and `documents.retention_years` hold the registration metadata. `documents.effective_date` mirrors the registered version for register display. The retention period counts from the Date of Effectivity; the read-only Document Control Register row shows a "Retention until" date computed as effectivity date + retention years. Nothing is deleted or archived based on it.
- A superseded version stores `superseded_at` and, when KMT records one, the SF/SS remark and its date.
- Each version's registration timestamp is the `decided_at` of its registration decision; the registry exposes `registered_at`, `effective_date`, and `superseded_at` per version. The audit events for registration and supersession include `registered_at`, `effective_date`, and `superseded_at`.
- The Document Control Register row is assembled from stored data: document control code and version, title, type, origination, Date of Effectivity, Date Registered, retention period, remarks, and the registering KMT user. It is not separately keyed in by KMT.
- The register payload exposes each version's `workflow` state (step, step number, label, allowed decisions, whether the viewer can decide, waiting-on text, pass number), a `return_history` list for every return or rejection, and, for a returned version, a `return_reason` block for the latest one.
- Migration backfill: a version in the retired `scheduled` status becomes `approved` (still awaiting step 5) and keeps its stored `effective_date` as the date the registration form pre-fills; a stored `proposed_effective_date` is kept only as historical evidence and does not bind KMT. A document in the retired `registered` status becomes `code_assigned`. Documents with a released version get `documents.registered_at` and `registered_by_user_id` from the release audit event where one exists. No stored version `revision_label` is cleared: migration imports keep their source label, and legacy in-flight versions keep theirs while the interface shows them as pending registration.

## 6. Out of scope and deferred

- No withdrawal, obsolete-marking, or cancellation action. The prior released version becomes `superseded` when the next version is registered; any withdrawal or rescind-without-replacement flow requires a new decision.
- No delegation, substitute reviewer, parallel stages, quorum above one, optional stages, or escalation.
- No per-document-type authority matrix and no workflow templates.
- No electronic signature beyond the authenticated action and its audit record (D-009 remains open).
- External forms and the exemption list and the DRRF form-code mismatch remain open under D-043. Annex 3 distribution/retrieval, physical stamps and handover receipt, the high-risk code route (deferred), retention-versus-shredding, the start of the retention period (counts from the Date of Effectivity), the two-register distinction, and owner self-action at steps 2–4 (with a self_action audit flag) are decided (D-044, D-045, D-051, D-048, D-052, D-049, D-054).

## 7. API surface

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/api/documents/{document}/versions/{documentVersion}/actions` | `submit`, `register` |
| `POST` | `/api/documents/{document}/versions/{documentVersion}/workflow-decisions` | `reviewed`, `verified`, `approved`, `returned_for_revision`, `rejected` |
| `GET` | `/api/documents` | Registry, including the viewer's `workflow` state, `return_history`, and `return_reason` per version |

The action endpoint checks the document/version pair, requires authentication and an active account, and returns the updated version with `workflow`, `decision_reason`, registration dates, `effective_from`, and `is_effective_from_future`. The `register` action accepts `effective_date`, `retention_years`, `next_review_date`, `revision_kind`, `revision_label` when the prior label cannot be parsed, and an optional `supersession_remark` with `supersession_remark_date`; it assigns the Rev/version label, records registration, and supersedes the prior release in one transaction. Registering without `document.release.registered` returns 403; registering a version that is not at step 5 returns 422. The retired `propose_effective_date`, `confirm_effective_date`, and `release` actions return 422 stating that `register` replaces them and never reach an old code path. The workflow-decision endpoint additionally returns `return_history`, `return_reason`, and the `recorded_decision`; the registry payload returns `return_history` per version, `revision_status` (`pending_registration` before step 5), registration identity, and the effective-from flag.

## 8. Superseded artefacts

- `workflows/WORKFLOW_ENGINE.md` is retained for history and marked retired.
- The workflow template, template version, stage, eligible-role, instance, stage-instance, task, and legacy decision tables were dropped by migration `2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php`. Demo data still mid-flow was reset to `returned_for_revision` for resubmission.
- The `same_kmt_verify_release` setting and its history rows were removed; the same KMT account may verify and register. A user who owns a document may also decide it at steps 2–4 when they hold the step permission; that decision is flagged `self_action` in the audit event and labelled "self-review" in history.
- `document_types.approval_flow_profile` was removed.
- The Process Owner effective-date proposal, KMT confirmation, and the `scheduled` status are retired by D-042. The current `proposed_effective_date` field and the proposal/confirmation actions must not be used once the D-042 change lands.
- The pre-review `registered` document status and `registered_at` code-assignment timestamp are retired by D-042. They are replaced by `code_assigned` / `code_assigned_at`; `registered_at` now means step 5 only. Migration `2026_11_26_000018_move_registration_to_step_five.php` renames the old columns and backfills the statuses; the proposal/confirmation actions accept no new input and are removed by Phase 4C.
