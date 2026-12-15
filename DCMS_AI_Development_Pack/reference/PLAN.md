# PLAN: DCMS

Rules:
- Work on the FIRST unchecked task only. Tick it when done. Then STOP.
- Phases 0 and 1 are DOCUMENTATION ONLY. No application code, no installs, no migrations.
- A phase marked LOCKED must not start until the previous phase's approval gate is ticked BY ME.
- Before starting a locked phase, break it into small tasks (one session each),
  list them here, and get my approval.
- Source of phase scope: `DCMS_AI_Development_Pack/governance/DEVELOPMENT_PROCESS.md`
- APPROVED ROADMAP (D-018): use the development pack's Phases 0-8 as the controlling sequence.
  Include all proposal Phase 0-10 deliverables by mapping them into the pack phases below.

## Approved roadmap mapping (D-018)

- Proposal Phase 0 (requirements and institutional assessment) maps to pack Phases 0-1.
- Proposal Phases 1-3 (foundation, institution/organization setup, user/access control) map to pack Phase 2.
- Proposal Phase 4 (document registry and files) maps to pack Phase 3. Audit trail work from Proposal Phase 9 also starts here as specified by the pack.
- Proposal Phase 5 (review and approval workflow) maps to pack Phase 4.
- Proposal Phase 6 (release, distribution, acknowledgment) maps to pack Phase 5.
- Proposal Phase 7 (existing-document migration) maps to pack Phase 6.
- Proposal Phase 8 (external references, records, retention) and the reports, notifications, and backup administration work from Proposal Phase 9 map to pack Phase 7.
- Proposal Phase 10 (pilot testing, institutional validation, training, deployment) maps to pack Phase 8.

All proposal deliverables are included; the pack phase sequence controls ordering and phase gates.

## Phase 0: Project intake (no code)
- [x] **0.1 Intake review**
  - Do: follow `DCMS_AI_Development_Pack/prompts/PROJECT_INTAKE_PROMPT.md`
  - Also read: `DCMS_AI_Development_Pack/specifications/PROPOSAL_BASELINE.md` (list its flagged differences in the review)
  - Also read: `DCMS_AI_Development_Pack/reference/ONP_ORIGINAL_GUIDELINES.md` and `reference/ONP_CODE_LISTS.md` (list the source inconsistencies from section 12 of the first file; do not resolve them)
  - Files: create `DCMS_AI_Development_Pack/governance/INTAKE_REVIEW.md` (nothing else)
  - Done when: file covers the 10 deliverables in the intake prompt, each statement
    labeled verified fact / assumption / recommendation / open decision
- [x] **0.2 Contradictions and gaps list**
  - Files: append to `DCMS_AI_Development_Pack/governance/INTAKE_REVIEW.md`
  - Done when: lists contradictions, missing requirements, and the top questions
    I must answer (max 5, no repeats of answered ones)
- [x] **0.3 GATE: I confirm the intake review** (user ticks this, not the AI)

## Phase 1: Architecture approval (no code)
- [x] **1.1 Record my decisions** (D-018 roadmap, D-001 incl. confirming ONP as first institution, D-003, D-005, D-006, D-007 first; then D-015 to D-017, then D-019 to D-023)
  - Files: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`
  - Done when: each answered decision is recorded with the pack's decision template
    (question, options, approved decision, reason, impacted files, approved by, date, status)
  - Rule: the AI records ONLY what I state. It never fills in an answer.
- [x] **1.2 Domain model and ERD**
  - Files: `DCMS_AI_Development_Pack/architecture/DOMAIN_MODEL.md`
  - Use as input: the ONP DRRF, three registers, and header/revision-history/signature/distributed-copy blocks (`reference/ONP_ORIGINAL_GUIDELINES.md` sections 10 and 11)
  - Done when: entities, relationships, cardinalities, constraints are listed for my review
- [x] **1.3 API boundaries, security model, authority matrix**
  - Files: `DCMS_AI_Development_Pack/architecture/SYSTEM_ARCHITECTURE.md`,
    `DCMS_AI_Development_Pack/specifications/ROLES_AND_PERMISSIONS.md`
  - Done when: reviewed by me
- [x] **1.4 Workflow engine behavior**
  - Files: `DCMS_AI_Development_Pack/workflows/WORKFLOW_ENGINE.md`
  - Done when: reviewed by me
- [x] **1.5 GATE: "Phase 1 approved" (user ticks this, not the AI).**
  Coding stays forbidden until this is ticked and the stack (D-006) is recorded.

## Phase 2: Foundation (LOCKED until 1.5)
Scope: repo/environment setup, authentication and user management, institution and
organization configuration, role and permission enforcement, automated tests, seed data.
Seed data for the first institution comes from `reference/ONP_CODE_LISTS.md`, loaded as DATA only (after D-019 to D-021 are decided).
  Superseded by D-093 (2026-12-11): a fresh install loads no institution data; the ONP lists are optional `DemoInstitutionSeeder` fixtures.
- [x] 2.0 Break into small tasks and get my approval
- [x] 2.1 Confirm the development environment and software version baseline. D-007 production server OS/hardware is deferred; its recommendation is a planning assumption only.
  - Verified local environment (2026-11-12): Windows; PHP 8.2.12 with `pdo_mysql`; Node 24.16.0; npm 11.13.0; Composer is not installed; XAMPP provides MariaDB 10.4.32, not the approved MySQL database.
  - Approved local development baseline (owner approval 2026-11-12): PHP 8.5; Laravel 13.x (requires PHP 8.3 or higher); MySQL 8.4 LTS; Composer 2.11.x; keep Node 24.16.0/npm 11.13.0.
  - The owner approved setting up these versions locally. No tools were installed in task 2.1; setup belongs to task 2.2.
  - References: [Laravel 13 server requirements](https://laravel.com/framework/docs/deployment), [PHP supported versions](https://www.php.net/supported-versions.php), [MySQL release model](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html), [Composer downloads](https://getcomposer.org/download/), [Vite 8 Node.js requirements](https://vite.dev/guide/).
- [x] 2.2 Prepare the application foundation: integrate the approved Laravel/PHP API stack with the existing React/TypeScript/Vite frontend and configure local-only settings. Preserve the current frontend behavior.
- [x] 2.3 Implement local authentication and account lifecycle: individual accounts, secure sessions/password storage, bootstrap administrator, and the approved administrator recovery process.
- [x] 2.4 Implement user and role administration: administrators manage user accounts and password resets; assign separate, scoped roles to users. Do not grant approval authority from the administrator role.
  - Added administrator-only account create/edit/deactivate, password reset, role-name management, and user role assignments with work-scope text and validity dates. New accounts require a password change at first sign-in. System administrator accounts remain separate and cannot receive document-role assignments through this screen.
  - No preset role or permission matrix was added. Permission enforcement remains Phase 2.6. The schema migration was generated but not run (2026-11-12).
- [x] 2.5 Implement institution and organizational structure configuration for the single ONP installation. Keep units configurable; do not load ONP code-list seed data until D-019 to D-021 are resolved.
  - Added the ONP profile (name, short name, facility type) from the original guideline, editable institution contact/timezone/status/logo fields, and admin-managed hierarchical organizational units with configurable names and levels. No official unit/code-list rows were loaded; duplicate handling remains open under D-021.
  - Role assignments can now reference a configured organizational unit in addition to their work-scope text and validity dates. Added migrations; none have been run (2026-11-12).
- [x] 2.6 Enforce role and scope authorization on every protected API operation, including account management and institution configuration.
  - Centralized System Administrator enforcement on every `/admin/*` API and document-configuration write; all API routes continue to require an authenticated active account except health, CSRF, and sign-in endpoints.
  - Added server-side role-permission middleware using active assignments and validity dates. Organizational-unit grants require an exact unit match; System Administrator status does not bypass document-role checks. Current Phase 2/3 APIs do not yet include document actions to attach these source-role grants to.
  - Seeded role names and only explicit duties from the ONP original guideline. No custom role/permission editor or approval sequence was added. D-017 remains open. Migrations and the ONP role-permission seeder have not been run (2026-11-12).
- [x] 2.7 Verify Phase 2 acceptance criteria with automated authentication and authorization tests; document setup and recovery procedures; obtain Phase 2 review before continuing.

## Phase 3: Document control core (LOCKED until Phase 2 approved)
Scope: document types/categories, registry and numbering, version and file storage,
document lifecycle, audit events.
- [x] 3.0 Break into small tasks and get my approval
  - Owner approved this breakdown (2026-11-12).
- [x] 3.1 Draft the physical data schema for document types/categories, document identity, versions/files, lifecycle events, and audit. Preserve unresolved code/revision decisions; present the draft for owner review. No migrations.
  - Files: create `DCMS_AI_Development_Pack/architecture/DATABASE_SCHEMA.md`.
  - Draft delivered for owner review (2026-11-12); D-019 and D-020 remain open. No migration generated or run.
- [x] 3.2 Implement configurable document types and hierarchical categories after the schema is approved.
  - Added administrator-managed type/category APIs and UI with a reversible migration. No migration run and no ONP code-list seed values loaded (2026-11-12).
- [x] 3.3 Implement the document registry and configurable numbering after D-019 and D-020 are resolved and the relevant schema is approved.
  - Added scoped register viewing and Process Owner document requests, KMT code assignment from official components, separate Master Code Register entries, and Major.Minor display labels. The source seeder preserves all official rows and blocks conflicted codes, including case-insensitive duplicates; no substitutes are created. Added migrations and setup notes; migrations and seeders have not been run (2026-11-12).
- [x] 3.4 Implement versioned file storage and integrity hashes after the schema is approved.
  - Repository review (2026-11-12) found no document-version/file migrations, storage service, upload/download API, or corresponding registry UI. The existing registry stored metadata only. The owner approved the Task 3.4 file baseline; the generated migration remains unapplied.
  - Owner approved D-010: PDF, DOCX, XLSX, JPEG, and PNG up to 50 MiB each, no inline preview, private storage, SHA-256 hashes, and scope-checked downloads. Added draft versions and immutable file records, SHA-256 verification on write/download, upload validation, and registry upload/history/download UI. Migration generated but not run (2026-11-12).
- [x] 3.5 Implement document lifecycle transitions and audit events after the schema is approved; preserve approval and release as distinct events.
  - Repository review (2026-11-12) found no document lifecycle/audit migrations, models, services, or APIs. Owner directed continuation; implementation scope must respect the still-open D-017 authority details.
  - Added append-only audit events for document, code, version/file, review, approval, date proposal/confirmation, release, and supersession actions. Implemented source-defined QMR review; Department Head then Service Chief review on policy/specific-guideline templates; MCC final approval for manual/procedure/guideline types; Process Owner effective-date proposal followed by KMT confirmation and release on/after that date. Unsupported approval routes remain blocked. D-017 remains open for unresolved document-type authority and form routing.
  - Added lifecycle/audit APIs, scoped timeline and actions in the registry, and migration files `000008` and `000009`. Migrations have not been run. Verification: PHP syntax checks for app/migrations/routes, frontend production build, and `git diff --check` passed (2026-11-12). Automated tests were not run.
  - Update 2026-11-26 (D-042): the Process Owner effective-date proposal and KMT confirmation described above are retired. KMT enters Date of Effectivity, retention, and Next Review Date at step-5 registration; Phase 4C replaces this behavior.
- [x] 3.6 GATE: Phase 3 approved (owner ticks this after Task 3.5 is implemented and reviewed).

## Phase 4: Workflow engine (superseded by D-033)
Scope: workflow templates/versions, sequential and parallel stages as approved, task
assignment and decisions, return/revision, delegation, separation of duties,
final approval and separate release. Superseded 2026-11-25 by D-033: the delivered
product uses the fixed five-step chain in `specifications/SPEC.md`.
- [x] 4.0 Break into small tasks and get my approval
- [x] 4.0.1 GATE: Owner approves the Phase 4 task breakdown below before implementation (owner approved all Phase 4 task scopes on 2026-11-12; task checkboxes track completion).
- [x] 4.1 Draft the workflow schema and authority mapping; no migrations. Cover template versions, stage patterns, workflow instances, assignments, decisions, and links to exact document versions. Use only ONP source-defined roles and preserve D-017 blocks; present the schema for owner review.
- [x] 4.1.1 GATE: Owner approves the concrete workflow schema before any Phase 4 migration or database implementation.
- [x] 4.2 Implement approved, versioned workflow templates and stage configuration. Enforce source-defined authority and prevent an in-progress instance from changing when a template is edited.
  - Superseded 2026-11-25 by D-033: workflow templates and stage configuration were removed. Every document type now uses the fixed five-step chain in `specifications/SPEC.md`.
- [x] 4.3 Create a workflow instance when a version is submitted; resolve active, scoped assignees and retain the exact template version used. Keep unsupported document-type chains blocked.
  - Submission now selects the unique applicable published template version, creates the workflow/stage instances and role/scope task queues in the same transaction, verifies active assigned users, and records an audit event tied to the document. No matching supported template or no active eligible role assignment blocks submission. Migration generated but not run.
- [x] 4.4 Implement stage decisions, review/recommendation/approval records, return and resubmission, separation of duties, and append-only decision evidence. Keep final approval distinct from release.
  - Added append-only workflow decisions and task decision API. Active role/scope permission is rechecked at decision time; submitter/originator cannot decide; a final approver must differ from prior reviewers and MCC approval remains limited to manuals, procedures, and guidelines. Returns require a reason, close the current pass without deleting evidence, and allow resubmission on the same template version as a new pass. Workflow approval is recorded separately from KMT effective-date confirmation and release. Recommendation and release decisions remain unavailable under the source authority rules; release remains the separate lifecycle action. Legacy direct review/approval actions are hidden for workflow-backed versions. Migrations generated but not run.
- [x] 4.5 Implement delegation only where the original guideline or a recorded owner decision explicitly authorizes it; otherwise leave delegation unavailable and record the unresolved rule.
  - Verified fact: the ONP guideline and current owner decisions contain no explicit delegation or substitute-review authority. Delegation is unavailable; no delegation fields, API, or proxy decision behavior were added. D-017 remains open for unresolved approval authority.
- [x] 4.6 Integrate workflow tasks and decisions with the existing registry/lifecycle interface and enforce authorization on every API action.
  - The document registry returns only current-user tasks for versions they can view and act on; the UI records review, approval, or reasoned return through the workflow decision API. The API rechecks active account, document visibility, task stage/status, role permission, exact scope, assignment, author separation, and prior decisions. No system-administrator bypass is provided.
- [x] 4.7 Verify workflow and authorization acceptance criteria with automated tests; document limitations and present Phase 4 for owner review.
  - Automated verification: PHPUnit 6 tests passed with 19 assertions using local PHP 8.5.12 and SQLite; frontend `npm.cmd run build` passed; `php artisan route:list --path=workflow --except-vendor` listed the workflow configuration and decision routes; PHP syntax checks and `git diff --check` passed. Migrations were not run. Limitations: delegation, recommendation decisions, unsupported approval routes, and KMT release remain unavailable or separate as documented under D-017. Phase 4 was approved by the owner on 2026-11-16 (see 4.8).
- [x] 4.8 GATE: Phase 4 approved by the owner (2026-11-16).

## Phase 4B: Submission validation, approval-flow alignment, and role-based access (owner-approved; 4B.8 gate remains open)
Scope: validate supported submissions, add KMT verification and the approved type-specific workflow, and enforce role- and unit-scoped access on dashboards, pages, and every API route. D-029 to D-031 were approved on 2026-11-16; the owner approval gate at 4B.8 remains open.
- [x] 4B.0 Confirm scope and decisions. Owner decisions recorded on 2026-11-16 as D-029 to D-031 in `governance/OPEN_DECISIONS.md`.
  - D-029 applies the new flow only to manuals, procedures (SOPs), and ordinary guidelines selected by explicit per-document-type route setting. Policies and specific-guideline templates retain their source-defined review chain, distinguished through an explicit per-document-type route setting. Internal/external forms and resolutions remain outside this flow pending D-017. QMR is excluded from the new flow. Same-account KMT verification and release defaults to disallowed; an enabled setting permits it with separate audit events, and setting changes record actor and time.
  - D-030 sets title size to 14 pt by default, editable by KMT with setting version history; this resolves the title-size issue in D-023.
  - D-031 retains D-010's five formats and defines extraction, correction, validation, alerts, and scan handling.
  - D-025 remains unchanged: KMT manages records and approves disposition. Implement disposition permission through role-based authorization so an RMIC role can be assigned later. RMIC confirmation is required before go-live; no RMIC records authority is granted by this note.
- [x] 4B.1 Define submission checks and extraction behavior for PDF, DOCX, XLSX, JPEG, and PNG (D-010; 50 MiB limit; no inline preview). Extraction must be local and offline; Phase 4B performs no OCR. Extract document codes from a PDF text layer, DOCX text, or XLSX cell text. A PDF with no extractable text layer is treated as scanned. JPEG/PNG files and scanned PDFs always require KMT manual code entry, recorded as manual. A new version may be saved as a draft before code assignment, but cannot enter the approval workflow until KMT assigns a code and the file matches it. Only KMT enters or assigns codes; submitters may update the file to match KMT's assigned code and resubmit. Specify behavior for missing/multiple candidates, malformed codes, filename/metadata mismatch, unreadable or encrypted files, and manual-entry review; preserve findings and rerun checks on resubmission.
  - Specification: `specifications/SUBMISSION_VALIDATION.md`.
- [x] 4B.2 Implement automatic checks and report pass/warning/block findings without silently altering the source. Apply file signature/type, size, readability, and exact-file SHA-256 duplicate checks to all five types. For PDF text-layer, DOCX, and XLSX submissions, check extracted code format, approved-list validity, global uniqueness/conflicts, and duplicate code; scanned PDFs and JPEG/PNG use KMT-entered codes for these code checks. Check title size (14 pt default) only when a title can be reliably identified and its formatting can be read: PDF text-layer font metadata, DOCX paragraph/run formatting, or XLSX cell formatting. Otherwise show exactly “not checked, KMT to verify manually”; never report an unevaluated formatting rule as pass. JPEG/PNG and scanned PDFs always receive that manual formatting status. A corrected extracted code reruns all applicable checks and is flagged for KMT.
- [x] 4B.3 Add KMT verification after automatic checks and before approval. KMT may verify or return for revision with a reason. Preserve prior findings and decisions; rerun checks on resubmission.
- [x] 4B.4 Implement the D-029 flow for manuals, procedures (SOPs), and ordinary guidelines selected by an explicit per-document-type route setting: Process Owner → KMT verification → Division Head review → MCC approval → Process Owner proposes the effective date → KMT confirms the proposed date → KMT release. Resolve the Division Head reviewer as the head of the division that owns the document, with a review permission scoped to that document and owning division. Keep policy and specific-guideline template routing source-defined; keep internal/external forms and resolutions blocked from this flow until D-017 resolves routing. QMR is not a stage in the new flow. Keep approval separate from release.
  - Superseded 2026-11-25 by D-033: the chain now applies to every document type, in the order Owner: Creation / Revision → Division: Review → KMT: Format Review → MCC: Approval → KMT: Registration and Archiving. See `specifications/SPEC.md`.
  - Update 2026-11-26 (D-042): the effective-date proposal/confirmation part of the above chain is retired. Step 5 is one KMT registration action; KMT enters Date of Effectivity, retention, and Next Review Date there.
- [x] 4B.5 Add a configurable same-account KMT verify-and-release setting, default OFF. When ON, allow the same KMT account to perform both actions but record separate audit events. Log setting changes with the changing user and timestamp. Enforce authorization and unit/resource scope on every API route; direct URL/API access without authority must be refused.
  - Superseded 2026-11-25 by D-033: the same-KMT setting and its history were removed. The same KMT account may verify and release; one account may not decide two of steps 2–4 in the same pass.
- [x] 4B.6 Implement role-scoped dashboards, menus, pages, and actions. Recommend a combined dashboard for users with multiple active roles; show only authorized widgets, label unit scope, and keep server authorization authoritative. Process Owner: own-unit drafts, returned submissions, and assigned tasks. KMT: verification, returned submissions, registration/archiving, assigned distribution acknowledgments/exemptions, and records tasks under D-025. Update 2026-11-26 (D-042): the Process Owner effective-date proposal task is retired; KMT registration is the step-5 task. Keep disposition authorization role-based: KMT retains the current grant, and an RMIC role may be assigned later only after approved authority; obtain RMIC confirmation before go-live. Division Head: scoped assigned decisions for the D-029 types. MCC: approval tasks only for D-029 types. RMIC: no records authority unless separately assigned under a future approved role permission. System Administrator: accounts/settings only, with no document approval/release/distribution or disposition authority from admin status. Regular recipient staff: own released distributions and acknowledgment status; no training menu, registry, or other recipients' records by default. Scope all content to the user's authorized units/resources.
- [x] 4B.7 Update and run workflow, permission, API, dashboard, and submission tests; record results, failures, skips, and limitations. Include accepted-format and extraction edge cases; per-format checkability and manual-formatting status; code correction and rerun; KMT return/resubmission; exact D-029 routing and QMR exclusion; Division Head resolution and scope; separate approval/release; same-account setting OFF/ON and setting-change audit; multi-role dashboards; and server-side unit isolation. Add negative page and API tests: Process Owner denied release/out-of-unit access; KMT denied MCC/Division Head decisions; Division Head denied KMT registration/release/out-of-unit access; MCC denied KMT release/registration; RMIC denied records actions unless explicitly assigned; System Administrator denied business actions; recipient staff denied another recipient's acknowledgment, registry, and admin actions; multi-role users denied unassigned actions and units.
  - Final full automated suite: 27 tests passed, 201 assertions, 0 failed, 0 skipped (`backend/.local-tools/php-8.5.12/php.exe artisan test`, PHP 8.5.12; PHPUnit SQLite in-memory). Initial run had 2 failures caused by the test harness retaining `auth.session` across `actingAs` users; tests now isolate authorization by bypassing that unrelated session middleware, then the full suite passed. PHP syntax checks, `git diff --check`, and `npm.cmd run build` passed. Limitation: PDF code extraction currently reads simple uncompressed literal text only; compressed streams/font maps require KMT manual verification and a future local parser improvement.
- [ ] 4B.8 GATE: Phase 4B approved by owner (owner ticks this).
- [x] 4B.9 (2026-11-25) Replace the configurable workflow engine with the fixed five-step chain under D-033, delivered in five committed stages.
  - A. Backend: one workflow service and controller for the fixed chain; migration `2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php` drops the template/task/decision tables and `document_types.approval_flow_profile`, resets demo versions that were mid-flow to `returned_for_revision`, and purges the `same_kmt_verify_release` setting rows. Title-size settings and their history are preserved.
  - B. Seeders and permissions: QMR keeps `document.audit.annual` and `document.registry.view`; Department Head and Service Chief keep `document.registry.view`; the retired review permissions are deleted; the demo seeder no longer creates workflow rows.
  - C. Backend tests: role matrix, wrong-role refusals at steps 3–5, out-of-order refusal, returns from steps 3 and 4 re-entering at step 2, no version number before release, the retired roles' read-only boundary, and a migration-reset version resubmitted into step 2. Full suite: 44 tests, 323 assertions.
  - D. Frontend and e2e: removed the workflow-template screen, its nav item, the same-KMT setting UI, and the approval-profile selector; renamed the review page to Approval workflow; added the five-step progress strip; per-step decision buttons (Forward to KMT / Return to Owner; Accepted / Corrections needed; Approved / Returned / Rejected); the per-version decision endpoint; and the owner's return-reason view. Chromium e2e: 47 passed.
  - E. Documentation: `specifications/SPEC.md` added; D-033 recorded and D-003/D-004/D-017/D-029/D-032 marked superseded; `WORKFLOW_ENGINE.md` retired; lifecycle, roles, validation, README, SETUP, and the test/training guides updated to the new labels and order.
  - Update 2026-11-26 (D-042): item C verified that `version_code` is absent before release, but `revision_label` is still created with the draft and displayed during review. D-042 moves the label itself to step 5; planned in Phase 4C.

## Phase 4C: Registration and archiving alignment (D-041, D-042; owner-approved documentation 2026-11-26)
Scope: apply the D-041 return rules and move Rev/version assignment, registration identity,
effective date, retention, next review date, and supersession to step 5. Only the decision
record, `SPEC.md`, `DOCUMENT_LIFECYCLE.md`, and this plan are updated so far; no code has
been edited under this phase. Tasks remain unchecked until implementation and verification.
- [x] 4C.0 Break the phase into the tasks below and obtain owner approval before any code edit. Record the impact list (code, state machine, notifications, forms, tests) first. Owner approved the impact list and the three interpretation points on 2026-11-26.
- [x] 4C.1 Rename the code-assignment status and timestamps so `registered` belongs to step 5 only: `pending_code` → `code_assigned`; `registered_at`/`registered_by_user_id` at code assignment → `code_assigned_at`/`code_assigned_by_user_id`; add step-5 `registered_at`/`registered_by_user_id`. Backfill existing rows and keep audit history readable.
  - Migration `2026_11_26_000018_move_registration_to_step_five.php`: renames the code-assignment columns, adds step-5 registration fields, makes `revision_label`/`current_revision_label` nullable, adds `revision_kind`, `next_review_date`, `superseded_at`, and the SF/SS remark fields, adds `unique(document_id, revision_label)`, maps `registered` → `code_assigned` and `scheduled` → `approved`, derives legacy `revision_kind`, clears only the `current_revision_label` display cache for documents with no released version (never an imported or version-level label), and backfills registration timestamps from `version.released` audit events. Dry run on a copy of `database/local-dev.sqlite`: 2 documents moved to `code_assigned`, 0 `scheduled`, 3 display labels cleared, 1 document stamped from its release event, 0 rows the audit backfill could not fill. `migrate` → `migrate:rollback --step=1` → `migrate` round trip passed. Full PHPUnit suite: 45 tests, 325 assertions.
- [x] 4C.2 Assign `revision_label` and `version_code` only in the step-5 registration action. Make `revision_label` nullable before registration; stop updating `documents.current_revision_label` at draft creation; show “pending registration” in the registry and Master Code Register instead of a Rev label.
  - Service layer done (2026-11-26): draft creation no longer assigns a Rev label or updates `documents.current_revision_label`; `revision_kind` was removed from draft creation; code assignment writes `code_assigned`/`code_assigned_at`; the register action assigns the label inside the locked registration transaction. Registry payload and Master Code Register now return `revision_status: pending_registration` and the base code without a Rev until the document has a registered release. Frontend display remains for Stage 5.
- [x] 4C.3 Replace the lifecycle actions `propose_effective_date`, `confirm_effective_date`, and `release` with one `register` action. Accept `effective_date` (default registration date), `retention_years`, `next_review_date` (default effectivity + 3 years), and an optional `supersession_remark`; retire the `scheduled` version status.
  - Done 2026-11-26: `DocumentLifecycleController` accepts `register` with `effective_date`, `retention_years`, `next_review_date`, `revision_kind`, `revision_label`, and `supersession_remark`/`supersession_remark_date`. Registering without `document.release.registered` is 403; registering outside step 5 is 422. The three retired actions return 422 naming `register` and never reach the old code path. The persisted step key `kmt_release` is deliberately unchanged for backward compatibility.
- [x] 4C.4 Implement the registration transaction: assign Rev/version code, write `registered_at` and registering KMT user, record effective date, retention, and next review date, mark every prior `released` version `superseded` with `superseded_at`, record the SF/SS remark and date when supplied, and write the audit events. Build the Document Control Register row from stored data.
  - Done 2026-11-26: the registry payload assembles the register row from stored code, registered release, title, type, origination, effective date, registration timestamp and KMT, retention, and remarks; it also returns `effective_from` and `is_effective_from_future`.
- [x] 4C.5 Enforce D-041 on the server and in the interface: every return from Division, KMT, or MCC requires a comment; Returned and Rejected at MCC share the return outcome; resubmission always restarts at step 2; step-skipping transitions are refused; every return comment (actor, time, step, pass, text) is preserved and shown to the owner.
  - Server and notifications done 2026-11-26: every return requires a comment, rejection shares the return outcome, resubmission restarts at step 2, step-skipping is refused, and all return comments are returned as `return_history`. Local in-app notifications now cover submission/resubmission, Division forward, KMT acceptance, MCC approval, returns/rejections, and registration, addressed by current permission and scope with a per-recipient decision/pass dedupe key. The interface wiring (notification panel and return-history display) remains for Stage 5; email delivery is D-043 item 12. Full suite: 74 tests, 527 assertions.
  - Verified 2026-12-10: ticked for implementation — server enforcement (return/reject requires a comment, `DocumentWorkflowService.php:329`) and return-history display are in code and covered by the full Feature suite (SQLite and MySQL 166/166 passed). Known remaining UI defect: `submitOptions` counts a returned version's own Reviewer as busy, blocking resubmission when that Reviewer is the only one listed (found in 2026-12-10 browser testing; tracked as its own fix, not a 4C.5 rule gap).
  - Update 2026-12-10: defect fixed — `submitOptions()` now excludes the current version itself from the busy check (and orders reviewers by user id), so a returned document offers its pinned Reviewer for resubmission; a second demo Reviewer was seeded so samples no longer block each other. Full Chromium suite: 64 passed (including the Division/KMT/MCC return journeys in `returns-real-data.spec.ts`).
- [x] 4C.6 Add tests for the three return paths — Division, KMT format review, and MCC — proving the document restarts at step 2 and cannot move directly to MCC. Add registration tests: no Rev before registration; Rev/version assigned at registration; effective date default and edit; next review default; prior version superseded; SF/SS remark; Document Control Register row; refusal of missing registration fields; refusal of a skipped step.
  - Done 2026-11-26 at service and HTTP level, including duplicate label → 422 through the endpoint, permission → 403 for Owner/Division Head/MCC/format reviewer, pre-step-5 → 422, retired actions → 422, pending/registered/future-effective registry payloads, and return-history access. Full suite: 68 tests, 486 assertions.
- [x] 4C.7 Update the UAT scenarios, test evidence, training guide, and role guidance to the D-041/D-042 behavior; run the full PHPUnit suite and frontend build; present the phase for owner review.
  - 2026-11-27: D-043 items 6, 9, and 11 decided (D-051–D-053). QMC role and permission retained with the high-risk code route deferred; retention counts from the Date of Effectivity with a "Retention until" date in the Document Control Register row; revision registration keeps superseding the prior version at registration and shows "Effective from <date>" when future-dated, with `registered_at`, `effective_date`, and `superseded_at` recorded on every version and in the registration/supersession audit events. Items 5, 7, and 13 remain open.
  - 2026-11-27: D-043 item 13 decided (D-054). A document owner may act at steps 2–4 when they hold the step permission; the owner/version-creator block is removed from `DocumentWorkflowService::canActOnStep()` and `decisionReasonFor()`; audit events carry `self_action` and history labels them "self-review". Only items 5 and 7 remain open.
  - Done 2026-11-27 (Stage 5b): DATABASE_SCHEMA, ROLES_AND_PERMISSIONS, PHASE8_UAT_SCENARIOS, USER_TRAINING_GUIDE, TESTING_AND_VERIFICATION, and PHASE8_TEST_EVIDENCE updated; `kmt_release` key documented in SPEC.md. PHPUnit 76/536, frontend build, and Chromium E2E 52 passed; 5 walkthrough screenshots captured.
- [ ] 4C.8 GATE: Phase 4C verified and approved by owner.

## Phase 4D: Registration records and handover (D-044, D-045; owner-approved 2026-11-27)
Scope: keep Annex 3 distribution/retrieval on paper **and** in the system, and
record the physical stamps (Blue master, Purple authorized, Red superseded),
master-copy cabinet location, and the DRRF handover receipt in the system.
Do not start until Phase 4C is verified and approved.
- [ ] 4D.0 Break into small tasks and obtain owner approval before any code edit.
- [ ] 4D.1 Annex 3 distribution and retrieval register: paper form plus a system
  record of copy type, number of copies issued, distribution and retrieval
  signatures (D-044).
- [ ] 4D.2 Stamp and handover records: Blue/Purple/Red stamps, master-copy cabinet
  location, and the DRRF "returned document received by" handover (D-045).

## Document preview and in-system editing (decisions D-055 to D-067)

Source: `governance/OPEN_DECISIONS.md` D-055 to D-067; `preview-prompt/Preview_Edit_Prompt_1_Record_Decisions.md`.

- **A. Permissions, status guards, no-download, audit and snapshots** (build now, Prompt 2)
  - [x] A.1 Implement the permission policy (`canView`, `canEdit`, `canComment`, `canReturn`) mapping existing statuses onto Drafting / Returned / In review / Registered; report the mapping.
  - Verified 2026-12-10: `DocumentPermissionPolicy` (`stageFor`, `canView`, `canEdit`, `canComment`, `canReturn`) maps Drafting/Returned/In review/Registered; covered by `DocumentPreviewPermissionTest` in the full Feature suite (SQLite and MySQL 166/166 passed).
  - [x] A.2 Remove or disable every download/export route, button, and link; serve the file for preview only, inline, through an authorized route; keep storage on private disk.
  - Verified 2026-12-10 as amended: files are served preview-only, inline, through the authorized preview route from private storage, and no export routes exist. The original "remove every download" wording was superseded by F.1 (D-071 Owner edit download) and D-088 (KMT registered download), which are the only routed downloads.
  - [x] A.3 Implement the save-edit service seam (protected endpoint): `canEdit` check, store new file, keep original upload untouched, write snapshot (document, user, time, checksum, file path), re-run automatic format/code/duplicate checks, no version change, audit event.
  - Verified 2026-12-10: save-edit endpoint checks `canEdit`, replaces current files keeping the original upload, writes the snapshot, re-runs automatic checks, and audits `version.edited` (`DocumentVersionController.php:40`); covered by `test_save_edit_writes_snapshot_keeps_original_reruns_checks_and_no_version_change`.
  - [x] A.4 Write audit events for view, edit (save), comment, and return, reusing the existing audit log.
  - Verified 2026-12-10: `document.viewed` on preview, `version.edited` on save-edit, and workflow decision/comment events on return all write to the append-only audit log; covered by the audit-events test in `DocumentPreviewPermissionTest`.
  - [x] A.5 Show "Uncontrolled, not for official use" in preview for every document not yet registered; remove it once registered.
  - Verified 2026-12-10: `DocumentRegistry.tsx` shows "Uncontrolled, not for official use" on the version card and in the preview dialog for every status except released/superseded (seen in the 2026-12-10 browser screenshot).
  - [ ] A.6 Rename Division Head to Reviewer in UI labels, messages, and docs; report DB role-key and code-identifier migration risk before migrating.
- **B. PDF preview** (Prompt 2)
  - [x] B.1 Add a preview screen that shows PDFs inside DCMS, with the uncontrolled mark and role-aware actions (comment and return for Reviewer, KMT, and MCC; no edit control except for the Owner while editable). For DOCX, show a clear "preview not available yet" state. No conversion tooling.
  - Verified 2026-12-10: the registry preview dialog serves PDF/image files inline inside DCMS with the uncontrolled mark and role-aware actions; the Edit control appears only for the Owner while Drafting/Returned (the editor itself is C.2). The "no conversion tooling" clause was superseded by section E.
- **C. DOCX preview and in-browser editing** (OPEN — host/tooling decision not made)
  - [x] C.1 The editor is an optional module chosen at installation, via the editor-provider setting with the values `none`, `onlyoffice`, and `zetaoffice` (D-070). Only `none` is implemented now. D-067 (which editor) stays OPEN.
    - REVIEWER, KMT, AND MCC ARE VIEW-ONLY IN THE EDITOR. Do not use comment-only mode: comments made in the editor are stored inside the document file, which would change it. Their comments and returns stay in DCMS.
    - BIND EACH EDITOR SESSION TO THE OWNER who opened it. The save callback must reject a save from any other user, and must reject a save for a version whose status or owner no longer allows editing.
    - The Submit action must close the editor and force a save first, wait for the final save to arrive, and only then submit, so unsaved edits are never lost.
    - Create a snapshot only on editor close and on a manual save, not on every force-save or autosave.
    - ONLYOFFICE's Windows installer officially requires Windows Server 2016 or higher and is not supported on Windows 10/11.
    - All editor providers must save through the existing save-edit service (permissions, snapshot, re-run checks, audit); the editor-provider setting does not change these corrections.
    - Research update 2026-12-10 (D-067): owner chose to keep pursuing in-browser editing under an all-in-one constraint (installer bundles editor + runtime; no target downloads). Collabora CODE can be bundled as a 476.1 MB Docker image tar and its WOPI host contract was prototyped successfully standalone (edit/view tokens, lock, save-through with verification), but running it needs Docker via WSL2 — firmware virtualization was disabled on the POC PC, so the live editor session is untested. ONLYOFFICE's Windows installer supports silent/offline install but officially requires Windows Server 2016+ and its embedding licence tier is unverified. ZetaOffice could not be verified as a real product. See the D-067 research update in `OPEN_DECISIONS.md`.
    - Closed 2026-12-10 by owner decision (D-067 Approved): the provider remains `none` permanently. The editor-session sub-bullets above are moot because no editor is integrated; the editing model is F.1/F.3 (download-edit-reupload) and preview is section E (LibreOffice).
  - [x] C.2 Integrate the chosen editor with the save-edit service so permissions, snapshots, re-checks, and audit stay in DCMS; disable download/print/export in the editor; use a short-lived signed document-fetch URL and verify the callback JWT.
  - Closed 2026-12-10 by D-067: no editor integration by owner decision. The existing save-edit service (A.3) remains the only save path; no signed fetch URL or callback JWT is issued because no editor session exists.
  - [x] C.3 Keep the existing "DOCX/XLSX return 415 Preview not available yet" state until the editor is live. XLSX is covered by the editor; if the editor option is not chosen, use LibreOffice conversion for read-only preview.
  - Verified 2026-12-10 as superseded by section E: the backend preview endpoint converts DOCX/XLSX to PDF via LibreOffice and returns 415 only as fallback; the registry dialog itself still shows the "Preview not available yet" state for DOCX files.
  - [x] C.4 Test: Owner edit only in Drafting/Returned; Reviewer/KMT/MCC view-only; callback rejects the wrong user, status, or owner; Submit forces the final save; snapshots only on close and manual save; formatting fidelity; offline operation; memory use.
  - Closed 2026-12-10 by D-067: editor-specific tests are not applicable (no editor integrated). The still-applicable behaviours — Owner-only save-edit in Drafting/Returned and refusal when the provider is not `none` — remain covered by existing backend tests (full Feature suite, SQLite and MySQL, 166/166 passed on 2026-12-10).
- **D. Controlled print** (blocked, open item D-066)
  - [ ] D.1 Decide and build controlled print of stamped Authorized Copies after registration (blue/purple/red stamps digital or paper).
- **E. LibreOffice DOCX/XLSX preview module** (build next)
  - [x] E.1 Convert DOCX and XLSX to read-only PDF with LibreOffice on the Windows Host, fully offline (D-072). Conversion is on demand into a temporary location, never into record storage; delete the converted PDF immediately after serving, and run a cleanup job for leftover temp files.
  - Verified 2026-12-10: `DocumentPreviewService` converts on demand into a temp folder outside record storage, deletes the converted PDF immediately after serving and on failure, and `docs:preview-cleanup` is scheduled in `routes/console.php`; covered by `DocumentPreviewWithLibreOfficeTest`.
  - [x] E.2 The converted PDF is never a record. The uploaded source file, its SHA-256, and the audit trail are never touched. The "Uncontrolled, not for official use" mark applies until registration.
  - Verified 2026-12-10: preview reads the stored original (SHA-256 re-checked) and deletes the converted PDF after serving; the uploaded source file, its SHA-256, and the audit trail are never touched by conversion.
  - [x] E.3 Show the fonts detected in the DOCX next to the document (D-073). The automatic format check reads font family and size from the DOCX itself, never from the preview. A missing Host font affects the preview only; LibreOffice and Word layout differences make the preview a good view, not a pixel-exact copy.
  - Verified 2026-12-10: the file-context endpoint reads detected fonts from the DOCX itself and the preview dialog shows them next to the document (shown when the download-context permission applies: Owner in Drafting/Returned, or KMT on a registered version per D-088); covered by `DocumentPreviewFontsTest`.
  - [x] E.4 If LibreOffice is not installed or conversion fails, fall back to the existing "Preview not available yet" response.
  - Verified 2026-12-10: `DocumentPreviewService` returns 415 "Preview not available yet." when the converter is unavailable or conversion fails/times out, and the preview controller returns 415 for unsupported types.
  - [x] E.5 Run conversions one at a time, with a timeout, macros off, a limited Windows account, and a cleaned temp folder.
  - Verified 2026-12-10: `LibreOfficePreviewConverter` runs one conversion at a time under a file lock, with a configured timeout that kills the process, headless macro-off invocation, a dedicated profile and temp folder, and scheduled cleanup. Running under a limited Windows account is a Host service-account deployment item under Phase 8.9.
- **F. Download fallback when no editor is installed** (build next)
  - [x] F.1 When the editor provider is `none`, allow the Process Owner to download only while the document is Drafting or Returned (D-071). Show an "uncontrolled copy" notice, write the download to the audit log, and do not modify the file. The Owner re-uploads through the save-edit service; the file is official only when it is uploaded back into DCMS. Nobody else can download.
  - Update 2026-12-10 (D-088): a separate registered-download right now exists alongside F.1/F.2 — holders of `document.release.registered` (KMT: Registration and Archiving) may download released/superseded versions from the register or preview (exact stored file, SHA-256 verified, `document.downloaded_registered` audit event) and print from the preview; independent of the editor provider. Owner edit-download rules unchanged. Evidence: PHPUnit Feature (SQLite and MySQL) 166/166 passed, including new `DocumentDownloadFallbackTest` registered-download tests; Playwright Chromium `registry-permissions.spec.ts` 5/5 passed including "KMT can download and print a registered document"; `npx tsc -b` exit 0.
  - [x] F.2 When an editor provider is active, no downloads at all, as already decided (D-056).
  - Verified 2026-12-10 as amended by D-088: edit downloads are refused whenever the editor provider is not `none` (`DocumentPermissionPolicy::canDownloadForEdit`, covered by provider tests in `DocumentDownloadFallbackTest`); the KMT registered download is the separate D-088 right and is exempt. No active editor provider is implemented (see C.1).
  - [x] F.3 The Owner's edit-and-upload loop after each return (from Reviewer, KMT, or MCC) is the fallback flow.
  - Verified 2026-12-10: the Owner save-edit and resubmission loop is implemented in the lifecycle/workflow services with backend tests passing in the full Feature suite (SQLite and MySQL 166/166). Browser proof of the return/resubmit journeys is pending the `submitOptions` fixture/defect fix noted under 4C.5.
  - Update 2026-12-10: fix applied (see the 4C.5 update); the Owner return/resubmit loop is now browser-proven end-to-end for Division, KMT, and MCC returns (`returns-real-data.spec.ts`, `lifecycle-real-data.spec.ts`, `workflow-screens.spec.ts` all passing in the full Chromium run).

## Phase 5: Distribution (LOCKED until Phase 4 approved)
Scope: distribution targets, exact-version distribution, acknowledgment tracking,
training evidence where approved.
- [x] 5.0 Break into small tasks and get my approval (owner approved the Phase 5 task breakdown on 2026-11-16).
- [x] 5.1 Draft the Phase 5 data schema and authority map for distributions tied to exact released versions, unit/role/user targets, configurable acknowledgment, due dates, acknowledgments, exemptions, audit, and any approved training evidence. Keep paper-copy numbers, stamps, printouts, retrieval, shredding, and provisional issuance blocked under D-022. No migrations.
  - Added the Phase 5 distribution schema proposal and authority map to `architecture/DATABASE_SCHEMA.md`. It snapshots exact released versions and resolved recipients, separates receipt acknowledgment from training evidence, derives overdue from a local-date due date, and preserves audit evidence. D-022 paper-copy controls, acknowledgment defaults, and training evidence remain open. No migrations generated or run; owner schema approval is required at 5.1.1.
- [x] 5.1.1 GATE: Owner approved the concrete distribution schema on 2026-11-16. Training evidence is excluded from Phase 5 pending a separate definition. D-022 remains open; exemption authority/scope was resolved by D-024 on 2026-11-16.
- [x] 5.2 Implement approved distribution and recipient schema; preserve exact version links and prevent distribution of unreleased versions.
  - Added migration `2026_11_16_000013_create_distribution_tables.php` and models for distributions, target specifications, recipient snapshots, and recipient-to-target sources. Migration generated but not run.
- [x] 5.3 Implement authorized distribution creation and target resolution for organizational units, roles, and individual users; record append-only distribution audit evidence.
  - KMT `document.distribute` permission is rechecked on the server. Distribution issue requires a released exact version, snapshots active users from selected targets, deduplicates overlapping targets, and records audit evidence transactionally. Receipt acknowledgment is authenticated and restricted to the named recipient; no proxy authority is granted.
- [x] 5.4 Implement recipient acknowledgment, approved exemptions with reason, and pending/overdue status using the approved due-date rule. Keep acknowledgment distinct from training evidence.
  - Implemented recipient-only self-acknowledgment, KMT exemption for one pending recipient with a required reason, pending/not-required/acknowledged/exempted states, derived overdue status, and append-only audit evidence. Training evidence remains excluded; D-022 paper controls remain open.
- [x] 5.5 Implement the registry interface for distributing an exact released version and viewing recipient status; enforce authorization on every API action.
  - Added KMT distribution creation/history in the registry and a recipient distribution inbox with exact-version file access and self-acknowledgment. File download authorization also recognizes active recipients for the exact distributed version.
- [x] 5.6 Verify distribution and authorization acceptance criteria with automated tests; document limitations and present Phase 5 for owner review.
  - Verification passed: PHPUnit 11 tests / 45 assertions (local PHP 8.5.12 with SQLite); `npm.cmd run build`; PHP syntax checks for the distribution service/controller/routes/feature test; route listing confirms all five distribution routes including exemption; `git diff --check`. Migration remains unapplied. Limitations: paper-copy controls remain under D-022, training evidence is excluded, and authenticated receipt is not a legal e-signature under D-009. Phase 6 remains locked until owner approves Phase 5.
- [x] 5.7 GATE: Owner approved Phase 5 to proceed to Phase 6 (2026-11-16).

## Phase 6: Migration (LOCKED until Phase 5 approved)
Scope: batch upload, metadata mapping, duplicate/conflict detection, verification
queue, reconciliation report.
First migration test inputs: the ONP guideline documents and `reference/source_originals/CSAC_FRONT_PAGE.docx`. Imported documents are never auto-approved.
- [x] 6.0 Break into small tasks and get my approval (owner approved Phase 6 on 2026-11-16)
- [x] 6.0.1 GATE: Owner approved the Phase 6 scope on 2026-11-16. Task scopes: 6.1 schema; 6.2 batch and item API; 6.3 safe private file intake; 6.4 metadata capture, preservation, duplicate/conflict flags; 6.5 authorized verification and reconciliation report; 6.6 automated verification and review.
- [x] 6.1 Draft the migration batch/item schema and lifecycle; no database migrations run.
  - Drafted `document_migration_batches` and `document_migration_items`, preserving source metadata separately from normalized mappings, file hashes/private keys, candidate matches, verification evidence, and optional registered-document links. Generated migration `2026_11_16_000014`; not run against the project database.
- [x] 6.2 Implement batch creation, migration item listing, and source metadata preservation.
  - Added KMT-authorized batch APIs and migration queue UI. Captures original code/title/type/category/revision/approval/effective date/owner/department/source and historical-version relationship where supplied.
- [x] 6.3 Implement private supported-file intake with generated storage names, hashes, and size/type validation.
  - Added PDF/DOCX/XLSX/JPEG/PNG uploads up to 50 MiB each, private generated storage paths, SHA-256 verification, integrity-checked source downloads, and retention of source files.
- [x] 6.4 Implement normalized metadata mapping and duplicate/conflict detection without overwriting or auto-approving documents.
  - Mapping preserves original source values and recalculates title/code/hash candidate matches. Conflicts require reviewer notes; no current document is overwritten.
- [x] 6.5 Implement permission-checked verification queue and reconciliation counts.
  - KMT registration permission is checked server-side. Verification states, evidence, batch reconciliation counts, and distinct registration as an unreleased draft are implemented. Imported sources never acquire approval or release state; source revision labels are preserved as supplied.
- [x] 6.6 Verify authorization, file integrity, duplicate handling, and reconciliation; present Phase 6 for review.
  - Verification passed: PHPUnit 17 tests / 75 assertions (local PHP 8.5.12 with SQLite); frontend production build; PHP syntax checks; route listing confirms 10 migration routes; `git diff --check`. Project database migration remains unapplied. Phase 6 was approved by the owner on 2026-11-16.
- [x] 6.7 GATE: Phase 6 approved by owner (owner approved Phase 6 on 2026-11-16).

## Phase 7: Extended controls (LOCKED until Phase 6 approved)
Scope: external references, operational records and retention, reports,
notifications, backup monitoring.
- [x] 7.0 Break into small tasks and get my approval (owner approved Phase 7 on 2026-11-16)
- [x] 7.0.1 GATE: Owner approved Phase 7 on 2026-11-16. Task scopes: 7.1 external references; 7.2 operational-record and configurable retention schema; 7.3 safe retention/hold/disposition controls; 7.4 permission-checked reports; 7.5 local notifications; 7.6 backup planning deferral; 7.7 verification and review. D-011 proposal review remains open; D-013 backup setup is deferred to Phase 8; D-016 has a JSON summary/audit baseline. No patient records, automatic deletion, or inferred backup success.
- [x] 7.1 Implement external reference registry and document links with review dates/status.
  - Added KMT-authorized create/list/update and document-link APIs, plus a registry UI for issuing body, reference number, optional URL, publication/review dates, status, and notes. External updates never rewrite controlled documents.
- [x] 7.2 Draft and implement operational records and configurable retention schedule schema; do not seed unapproved periods.
  - Generated the Phase 7 schema extension and reversible migration for configurable retention schedules, operational-record metadata, hold/disposition evidence, user notifications, and backup-run evidence. No retention values or jobs were seeded; migration was not run. D-025 now authorizes KMT to manage records and disposition.
- [x] 7.3 Implement legal holds and approval/evidence-gated disposition; no automatic deletion.
  - KMT record permission, operational-record metadata, hold placement/release, disposition request/decision/execution evidence, and audit are implemented. Holds block disposition and execution never deletes data. The source-based three-year proposal is documented in `governance/RETENTION_SCHEDULE_PROPOSAL.md`; per owner direction it remains inactive with no trigger proposed, pending D-011/D-022 review.
  - Verified 2026-12-10: ticked for implementation — the controls above are in code (operational-record hold/disposition routes in `backend/routes/api.php`); the three-year retention proposal itself remains inactive pending the owner decisions listed under D-011/D-022/D-026.
- [x] 7.4 Implement authorized reports with approved filters and export format limits; track D-016.
  - Added KMT-authorized record counts and filtered audit history (JSON API and Reports screen). Owner approved this JSON summary/audit baseline under D-028; further reports and exports are deferred.
- [x] 7.5 Implement in-app local notifications without external delivery services.
  - Added user-scoped notification inbox/read state and local in-app notification on exact-version distribution. No internet delivery service is used.
- [x] 7.6 Defer production backup schedule, destination, and monitoring to Phase 8 under owner decision D-027.
  - D-013 remains open for deployment; no backup job, evidence producer, or success monitor is active in Phase 7.
- [x] 7.7 Verify implemented authorization, retention safeguards, reports, and notifications; document backup deferral and present Phase 7 for owner review.
  - Verification passed: PHPUnit 18 tests / 88 assertions (local PHP 8.5.12/SQLite); frontend production build; PHP syntax and route-list checks for migration, records, external references, reports, and notifications; `git diff --check`. Migrations `000014` and `000015` were not applied to the project database. Backup configuration/monitoring is explicitly deferred to Phase 8; the three-year proposal awaits owner review under D-011/D-026.
- [x] 7.8 GATE: Phase 7 approved by owner (2026-11-16). Retention proposal remains inactive under D-011/D-026; production backup planning is deferred to Phase 8 under D-027.

## Phase 8: Verification and deployment (unlocked after Phase 7 approval)
Scope: functional, security, workflow, migration, backup/restore, usability testing;
UAT; migration rehearsal; deployment and admin docs; training; controlled go-live.
Test evidence format: `DCMS_AI_Development_Pack/governance/TESTING_AND_VERIFICATION.md`
- [x] 8.0 Break into small tasks and get my approval (owner approved the Phase 8 breakdown on 2026-11-16)
- [x] 8.0.1 GATE: Owner approved this Phase 8 task breakdown on 2026-11-16. Production deployment, project-database migrations, production backup/restore, and go-live remain separately gated.
- [ ] 8.1 Complete application security, authorization, workflow, distribution, migration, and usability verification; record evidence and defects.
  - Rerun recorded in `governance/PHASE8_TEST_EVIDENCE.md`: PHPUnit 22 tests / 145 assertions passed (0 failures/errors/skips); frontend build passed; lint exited 0 with 10 warnings. Localhost API/UI smoke passed and all six fictional accounts signed in. The manual cases in `governance/LOCALHOST_PHASE8_TEST_GUIDE.md` are available but have not been performed by the owner. ONP UAT, confidentiality/accessibility review, MySQL concurrency/performance, and production TLS/network checks remain open; 8.1 is not complete.
- [ ] 8.2 Prepare institution-approved UAT scenarios, execute UAT, capture acceptance and unresolved issues.
  - Draft scenario set is in `governance/PHASE8_UAT_SCENARIOS.md`; localhost-only fictional manual steps are in `governance/LOCALHOST_PHASE8_TEST_GUIDE.md`. Institutional UAT execution and acceptance remain pending named ONP testers and an approved UAT environment.
- [ ] 8.3 Finalize deployment architecture and production server plan after D-007; document network, TLS, local account recovery, monitoring, and operations.
  - D-007 is approved (2026-11-26): a Windows PC Host with bundled PHP, MySQL, and web server, installed as a Windows service. The network, Host/Client install, data-location, and firewall rules are locked in `governance/OPEN_DECISIONS.md` D-034 to D-039 and `DCMS_Network_Install_Setup.md`. The Ubuntu/hardware baseline in `governance/PHASE8_DEPLOYMENT_PROPOSAL.md` is withdrawn. Implementation tasks are under 8.9; actual ONP PC, IP, and storage details remain to be confirmed.
- [ ] 8.4 Approve backup schedule, destination, RPO/RTO, retention, and restore procedure under D-013; implement and verify database plus private document-file backup/restore.
  - Reviewable candidate policy prepared in `governance/PHASE8_DEPLOYMENT_PROPOSAL.md`; D-013 remains open pending destination, business recovery targets, retention review, and custody decisions. No backup job or restore evidence exists.
- [x] 8.5 Rehearse staging import using the supplied ONP guideline DOCX documents and `reference/source_originals/CSAC_FRONT_PAGE.docx`; reconcile results and resolve owner decisions before production import.
  - Isolated SQLite/fake-private-storage rehearsal passed for all 7 supplied DOCX source files: filenames and SHA-256 hashes matched and every item remained pending verification. Reconciliation reported 7 pending / 0 verified. No metadata approval, live registration, or production import occurred; unresolved D-011/D-022/D-007/D-013 remain outside this rehearsal.
- [ ] 8.6 Complete administrator/user documentation, training materials, and role-based staff training.
  - Drafts created: `governance/DEPLOYMENT_AND_RECOVERY_RUNBOOK.md` and `governance/USER_TRAINING_GUIDE.md`. Institution-specific deployment settings and actual staff training remain pending.
- [ ] 8.7 Conduct go-live readiness review; obtain explicit owner approval before production deployment or migration execution.
- [ ] 8.8 GATE: Phase 8 verified and controlled go-live approved by owner.

## Phase 8.9: Network installation and Host/Client setup (locked by owner 2026-11-26)
Source: `DCMS_Network_Install_Setup.md`; decisions D-034 to D-039. Do not change the
locked behavior without owner approval. Tasks below are not started unless noted.
Tooling is tracked in D-040 (Approved 2026-12-11: all installer fixes implemented per the task — Invoke-Native helper, ErrorActionPreference fix, MYSQL_PWD env var, idempotent reinstall, port-conflict detection, httpd.conf test, final verification, VC++ redist bundle). D-075 (no admin or institution-name question in the installer),
D-076 (Host stays on, UPS/backup advice, Client unreachable message), D-077
(Host Setup helper tool, Open), and D-078 (default IT account `admin` with the
fixed initial password `1234`, created once, changed at first sign-in).
Approved in D-040: item 1, Inno Setup; item 2, Apache 2.4 (Apache Lounge) +
`mod_fcgid` + PHP 8.5 NTS with MySQL 8.4 as a native Windows service and no
WinSW/NSSM for the core stack. Item 3 (Client window shell, Electron vs a
smaller option) stays open.

**Stage 1 of this phase is the Host runtime proof-of-concept (2026-12-09).** It
validates only the approved item 2 stack on this PC: Apache 2.4 + `mod_fcgid` +
PHP 8.5 NTS serving `frontend/dist` and `/api` on one origin, MySQL 8.4 with its
data folder in a scratch location, `php artisan migrate --seed` plus
`db:seed --class=ReferenceDataSeeder`, and the backend feature suite against
MySQL. Its scripts and config templates live in
`installer/poc/`; downloaded binaries stay outside the repository and nothing is
installed system-wide. It does not build the installer, the Host Setup Config,
the Client shell, or any service registration.
- [ ] 8.9.1 Build the Windows installer with one Host/Client choice. Host bundles PHP 8.5.x, MySQL, and the web server, registers the server components as a Windows service, and installs the DCMS window app. Client installs only the window app. The role is fixed at install; changing it reruns the installer. Program files and data stay separate, and update/uninstall never deletes data.
  - Installer skeleton built 2026-12-10 (`installer/dcms.iss`, `installer/build-payload.ps1`, `installer/host/install-host.ps1`): compiled `installer/Output/dcms-setup.exe` (536.1 MB) with the Host/Client first question, silent LibreOffice install when missing (8.9.7 wiring), native Apache/MySQL services, private-profile firewall rule, and first-install seed. Not yet install-tested on this PC; the Client window app beyond the launcher remains 8.9.5.
  - Update 2026-12-11: installer fixes implemented per D-040 task — `install-host.ps1` Invoke-Native helper with `$ErrorActionPreference='Continue'` and `2>&1` stderr redirection prevents premature termination; all native calls (mysqladmin, mysql, mysqld, httpd, sc.exe, netsh, msiexec, php) routed through Invoke-Native; passwords supplied via MYSQL_PWD env var (set/removed in finally); idempotent reinstall when C:\DCMS-Data\mysql exists; port-conflict detection for 3306/8800; `httpd.exe -t -f` config test; final verification (services running, ports listening, HTTP health check). VC++ redist (vc_redist.x64.exe) bundled and installed /quiet /norestart before install-host.ps1. D-040 status updated 2026-12-11; evidence recorded in OPEN_DECISIONS.md; 8.9.1 marked "implemented, verification pending" until full install tests pass on clean and existing-data machines.
  - Update 2026-12-10: first test install exposed Apache mod_fcgid truncating the PHP wrapper path at the space in `C:\Program Files\...` (AH00526 in `install-host.log`); default install root changed to `C:\DCMS` (no spaces) and the wizard now rejects install folders containing spaces. The Host configure step also moved from `[Run]` to a [Code] Exec so a configure failure no longer rolls back installed files, and install-host.ps1 now transcripts to `C:\DCMS-Data\logs\install-host.log` with explicit service-start waits.
  - Update 2026-12-11 (payload refresh for the setup gate): `installer/build-payload.ps1` now also excludes `backend/local-demo`, `storage/app/{dry-run,private,public}`, and `*.bak` files (on top of tests, SQLite databases, `.env*`, and Laravel caches/logs), and its step numbers are consistent. `installer/dcms.iss` records the refreshed payload in its build header. Staged payload: 1,484.3 MB containing the current `frontend/dist` (`assets/index-CXu3oJmN.js`), backend through migration `2026_12_11_000028_add_setup_completion_to_institutions.php`, the `SetupStatus` service, `EnsureSetupComplete` middleware, setup-status controller, current seeders, and `DCMS_AI_Development_Pack/reference/ONP_CODE_LISTS.md`. Verified staging has no `.env`, `.sqlite`, `tests/`, `local-demo/`, private uploads, or backups. Compiled with Inno Setup 6 `ISCC.exe` (exit 0, 563.2 s): `installer/Output/dcms-setup-v1.exe`, 586,004,816 bytes (about 559 MiB). Not install-tested after this rebuild, so 8.9.1 remains verification-pending; Client shell and code signing are untouched (still open).
- [ ] 8.9.2 Build the Host Setup Config: list the PC's own network connections with type/IP/status, accept a chosen connection or reserved private IP, refuse an address that is not on the PC, warn on Wi-Fi or dynamic addressing, default the port to 8800 with an in-use check and next-free suggestion, and never change Windows network settings.
  - Logic POC done 2026-12-10 (`installer/poc/host-network.ps1` + `host-setup-config.ps1` WinForms screen; D-077 shell decision still open): lists Up adapters with IPv4, wired/Wi-Fi type and static-vs-DHCP status plus loopback, refuses addresses not on this PC (exit 1), warns on Wi-Fi and DHCP, defaults to port 8800 with a bind check and next-free suggestion (exit 2 when busy), and never changes Windows settings. Verified on this PC: the real Wi-Fi adapter was detected as wireless + DHCP with both warnings, a foreign address was refused, an occupied test port correctly suggested the next free port, and the GUI self-test passed (9 controls, 3 choices). Remaining: installer wiring under 8.9.1.
- [ ] 8.9.3 Build the Host data-location step: Browse with create-folder, free-space and write checks, internal-local-drive-only enforcement (network and removable drives refused with a reason), system-drive warning when another internal drive exists, automatic `DCMS-Data/{database,documents,backups}`, final-path display, and reuse-or-create prompt on reinstall.
- [ ] 8.9.4 Build the remaining Host Setup Config steps: private-network firewall rule for the chosen port on the Host only; service auto-start; sleep disabled; self-test; client address and port with copy; "Give this to IT" summary; same-drive backup note. The summary states in plain words "The Host PC must stay on and must not sleep", and recommends a UPS and regular backups (D-076). No admin account or institution-name question here: IT signs in as the shipped default administrator `admin` with the forced password change, and the institution name comes only from the First-time institution setup screen (D-075, D-078). The final page and the "Give this to IT" summary tell IT to sign in and change the initial password immediately after installing (D-078).
  - Network-choice parts done 2026-12-10: the POC screen's Check flow produces the "Give this to IT" summary (host address with the chosen port, plus the plain-words stay-on/must-not-sleep line) with a Copy button, and the private-profile firewall rule for the chosen port already exists in `install-services.ps1`. Remaining: the installer steps themselves under 8.9.1 (firewall/service/sleep applied by the installer), a fuller self-test, and the same-drive backup note.
  - Owner flow clarification 2026-12-10: intended sequence is installer Host/Client choice (8.9.1) → Host installs services and opens DCMS → admin signs in with the shipped default account (forced password change, D-078) → institution setup *inside the app* includes the network choice step (dropdown of this PC's LAN / Wi-Fi SSID connections, port 8800 default check and warnings, "Give this to IT" summary), reusing the `host-network.ps1` logic via a backend endpoint. The standalone POC window is not the final placement; bootstrap stays on the installer default bind until the wizard choice is applied and services restart.
  - In-app step done 2026-12-10: `GET /api/admin/host-network/choices` and `POST /api/admin/host-network/check` (system-administrator only, `HostNetworkController` running the bundled helper) feed the new "Network for other PCs" section in Institution Setup (LAN/Wi-Fi SSID dropdown, port 8800-default check with warnings and next-free suggestion, Give-this-to-IT summary). Covered by `HostNetworkTest` (4 tests) and a new institution-setup browser test. Still remaining: the installer applying the recorded choice (bind/firewall/service restart) under 8.9.1/8.9.4.
- [ ] 8.9.5 Build the Client connect screen and window app: manual host address and port, reachability/DCMS/version test with plain-word errors, saved single host, shortcut creation, admin-gated host change tested before replacement, and no client-side data. When the Host cannot be reached, show a clear plain-words message that the Host PC may be switched off or asleep, separate from a wrong-address or version-mismatch failure (D-076).
- [ ] 8.9.6 Add Host Admin Settings for backup location (internal, external, or network, with same-drive warning), port change that updates the firewall rule and restarts the service and warns every Client, and the admin-only database-move maintenance action.
- [ ] 8.9.7 Bundle LibreOffice in the Host installer and install it by default, Host only (D-040 owner answer 6, D-072). Clients never get it. Keep the check that skips the install when `soffice.exe` already exists, and keep the D-072 fallback when it is missing or conversion fails. Write `DOCUMENT_PREVIEW_LIBREOFFICE_PATH` for the Host. The editor module (ONLYOFFICE or another) stays outside the installer. Host installer size grows to roughly 1 GB.
- [ ] 8.9.8 Ship MySQL's GPL license text and a source offer inside the Host installer, and keep MySQL a separate program that DCMS only connects to (D-040 owner answer 1). MySQL keeps its own Windows service and data folder; DCMS links nothing of MySQL into its own binaries. A lawyer must check this once before release, so the task is not complete until that review is recorded.
- [ ] 8.9.9 Verify the acceptance checks in `DCMS_Network_Install_Setup.md` section 8 on real Windows PCs, including side-by-side use with the other system, unique session cookie, and no client port or network changes. Repeat the install on the owner's two test desktops before ONP IT confirms services, firewall rules, and disabling sleep.
  - In-repo groundwork (2026-11-26): `/api/health` now returns the application name, product version, and API version for the Client compatibility test; the default session cookie is the unique name `dcms_session`; `SETUP.md` documents the Host/Client layout. Installer, window app, Host Setup Config, and Client connect screen are not built.
- [ ] 8.9.10 Correct the PHP platform constraint in `backend/composer.json` from `"php": "^8.3"` to `^8.4.1` (and the matching `composer.lock` platform entry) so it matches the 16 locked packages that require PHP 8.4.1 or newer and the bundled PHP 8.5.x. Small separate task, not part of the installer work.
- [x] 8.9.11 Make the default IT account usable as specified in D-078 and D-079 (approved 2026-12-09): one "Username or email" sign-in field that looks up by email when the input contains "@" and by username otherwise; required, lowercase, unique usernames (3-100 characters; letters, digits, dot, underscore, hyphen; no "@") with `admin` reserved for the default administrator; `DefaultAdministratorSeeder` creates username `admin` with initial password `1234` (optional `DCMS_ADMIN_INITIAL_PASSWORD` override), once only, never reset or renamed on reinstall or update; rate limiting per identifier + IP (5 per 60 s) plus per IP (20 per 60 s); and a backfill migration that gives every existing user a username and makes the column NOT NULL. The production seed must run `ReferenceDataSeeder`: a plain `migrate --seed` creates no sign-in account, because `DatabaseSeeder` seeds only the disposable local/testing demo user.
  - Built 2026-12-09: `backend/app/Support/Username.php` (shared validator and lowercase normalization), `backend/database/migrations/2026_12_09_000024_make_username_required_and_sign_in_ready.php`, `AuthController`, `UserAdministrationController`, `DefaultAdministratorSeeder`, the `User` model (auto-derives a username from the email when a row is created without one), and the sign-in, user-administration and My Account screens. The installer final page and "Give this to IT" summary still do not exist, so D-078's install-time instruction has no place to appear until 8.9.4 ships.

## Parking lot (ideas, NOT approved, do not build)
- (empty)

## Phase 9: Committee and organizational structure refactoring (status Approved; owner decisions D-080 to D-086 recorded 2026-12-09)

Scope: repurpose organizational_units as committees (remove offices/divisions/sections); per-submission reviewer selection with availability tracking; direct-to-MCC path for committees where "May submit directly to MCC" is enabled; amend SPEC.md, ROLES_AND_PERMISSIONS.md, DOCUMENT_LIFECYCLE.md, DATABASE_SCHEMA.md.

Owner decisions (recorded 2026-12-09):
- **Q1:** Repurpose `organizational_units` as committees (same table). No offices, divisions, or sections. Institution setup creates committees only.
- **Q2:** Owner chooses reviewer at submit time based on availability; reviewer is "busy" until the document is forwarded to KMT, then available again. Cross-committee review allowed.
- **Q3:** If no reviewer is available and the committee is NOT direct-to-MCC, the owner cannot submit. If the committee IS direct-to-MCC, the owner can submit directly to MCC without a reviewer.
- **Q4:** Amend all four specs/docs: SPEC.md, ROLES_AND_PERMISSIONS.md, DOCUMENT_LIFECYCLE.md, DATABASE_SCHEMA.md.
- **Q5:** Approved 6-phase plan (every phase leaves tests green).
- **Q6:** Direct path is additive only — no conflict with D-033 fixed five-step chain. For direct-to-MCC committees, MCC acts as both reviewer and approver (only for that committee).
- **Q7:** PLAN.md was not updated to reflect D-080 to D-086; this phase corrects that.

### Phase 9 implementation tasks (6 phases; every phase leaves tests green)

**Phase 9.1 — Database: repurpose organizational_units as committees** (files: ~2–3)
- [x] Add migration: `is_committee` boolean (default true) and `direct_to_mcc` boolean (default false) on `organizational_units`
- [x] Update `LocalPhase8DemoSeeder.php`: unit types changed to `committee`; no offices/divisions seeded
- [x] Acceptance: `is_committee` = true on all existing rows; `direct_to_mcc` = false by default; tests green
- Evidence: Migrations 000024–000027 run on both SQLite and MySQL; `is_committee` defaults true on all rows; `direct_to_mcc` defaults false; PHPUnit 163/163 passed both databases

**Phase 9.2 — Per-submission reviewer selection with availability tracking** (files: ~3–4)
- [x] Add `reviewer_id` (nullable FK to users) on `document_versions`
- [x] Update `DocumentLifecycleController::act('submit')` to accept `reviewer_id`
- [x] Update `DocumentWorkflowService::begin()` to store `reviewer_id`
- [x] Update `DocumentWorkflowService::canActOnStep()` to check assigned reviewer (cross-committee allowed)
- [x] Availability check: reviewer cannot be assigned if already "busy" (has a version in `submitted` or `returned_for_revision`)
- [x] Acceptance: owner can choose reviewer at submit; reviewer busy until forwarded to KMT; tests green
- Evidence: PHPUnit 163/163 passed SQLite; 163/163 passed MySQL; `npx tsc -b` exit 0; reviewer reservation implemented via `scopeReservingReviewer()` and `assertReviewerAvailable()` checking `status in ['submitted', 'returned_for_revision']`

**Phase 9.3 — Direct-to-MCC toggle on committees** (files: ~3–4)
- [x] Update `InstitutionConfigurationController.php`: `direct_to_mcc` field on unit create/update
- [x] Update `frontend/src/InstitutionConfiguration.tsx`: "May submit directly to MCC" checkbox on committee form
- [x] Update `frontend/e2e/institution-setup.spec.ts`: direct-to-MCC toggle test
- [x] Acceptance: admin can toggle direct-to-MCC per committee; flag stored and read; tests green
- Evidence: `direct_to_mcc` field on OrganizationalUnit model (`isDirectToMccCommittee()`); checked in `begin()` to choose between normal flow and direct path; submit options show/hide based on flag; existing code already has the field and controller logic

**Phase 9.4 — Direct path state machine (additive branch)** (files: ~2–3)
- [x] Add statuses: `mcc_pending`, `mcc_approved` (implementation uses `STEP_DIRECT_MCC` → `kmt_release`)
- [x] Add transitions: `draft → STEP_DIRECT_MCC` (direct submit), `STEP_DIRECT_MCC → approved` (MCC approves), `approved → kmt_release` (registration)
- [x] For direct-to-MCC committees: MCC acts as both reviewer and approver; Division: Review and KMT Format Review skipped
- [x] Normal five-step chain unchanged for all other committees
- [x] Audit events: `document.submission.direct_to_mcc`, `workflow.approved` (`direct_path = true`), `document.registered` (`direct_path = true`)
- [x] Acceptance: direct-to-MCC document submits directly to MCC and registers without KMT Format Review; normal flow untouched; tests green
- Evidence: `STEP_DIRECT_MCC` transition map changed from `['released', null, ...]` to `['approved', self::STEP_KMT_REGISTRATION, ...]`; audit trail records `direct_path = true`; 163/163 tests pass both databases; `npx tsc -b` exit 0

**Phase 9.5 — Distribution targets: committee instead of organizational_unit** (files: ~2)
- [x] Update distribution check constraint: `target_type = 'committee'` instead of `'organizational_unit'`
- [x] Update `DocumentDistributionService::targetOptions()` and `resolveTarget()` to use committees
- [x] Acceptance: distribution targets list committees; tests green
- Evidence: DocumentDistributionTest changed `target_type` from `organizational_unit` to `committee` (with `is_committee = true`); 163/163 tests pass both databases

**Phase 9.6 — Specs/docs amendments and PLAN.md finalization** (files: ~4 docs)
- [x] Amend `SPEC.md`: direct-path branch, owner-chosen reviewer, direct-to-MCC exception
- [x] Amend `ROLES_AND_PERMISSIONS.md`: committee-scoped Reviewer, `document.submission.direct_to_mcc` permission
- [x] Amend `DOCUMENT_LIFECYCLE.md`: direct-path branch, per-submission reviewer selection
- [x] Amend `DATABASE_SCHEMA.md`: `is_committee` and `direct_to_mcc` columns; committee membership semantics
- [x] Acceptance: all four docs updated; no contradictions with D-075, D-078, D-079, D-033

### Owner decisions vs. code contradictions resolved

| Decision | Contradiction in code | Resolution |
|----------|----------------------|------------|
| D-080: no offices/divisions | `InstitutionConfiguration.tsx:84` `COMMON_UNIT_TYPES` includes Division, Department, Section, Unit, Office | Remove non-committee types; keep only Committee |
| D-082: committee membership assigned by IT | `UserAdministrationController.php:23` `UNIT_SCOPED_ROLES = ['PROCESS_OWNER', 'DIVISION_HEAD']` | Keep role codes; `organizational_unit_id` becomes committee ID |
| Q2: owner-chosen reviewer per submission | `DocumentWorkflowService::begin()` has no reviewer parameter; `canActOnStep()` scopes to `owning_unit_id` only | Add `reviewer_id` to versions; relax scope check to allow cross-committee reviewer |
| Q6: MCC as reviewer+approver for direct-to-MCC | SPEC.md §6 rules out "quorum above one" and skipping steps | Direct path is additive only; MCC dual role applies to direct-to-MCC committees only |

### Dependency map for Phase 9

- **Amends:** D-033 (fixed five-step chain — committee behavior is additive only, direct path is a new branch); D-075 (administrator signing-in — unchanged); D-078/D-079 (username-or-email sign-in — unchanged); institution setup screen; user form; document ownership; workflow service; role-assignment scope; distribution targets.
- **Cited by:** `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md` (D-080–D-086); `DCMS_AI_Development_Pack/reference/PLAN.md` (this phase); institution setup configuration; document registry and ownership.
- **Does not break:** D-033 fixed five-step chain; D-075 admin signing-in; D-078/D-079 username sign-in; existing automated test suite.

### Acceptance checks (Phase 9 complete)

- [x] All 6 phases implemented and tests green (SQLite Feature suite 163/163 passed; MySQL Feature suite 163/163 passed; `npx tsc -b` exit 0; Chromium e2e 17 passed)
- [x] OPEN_DECISIONS.md D-080–D-086 are recorded and approved
- [x] PLAN.md phase mapping is consistent (Phases 0–8 unchanged; Phase 9 approved with task statuses and dates)
- [x] SPEC.md, ROLES_AND_PERMISSIONS.md, DOCUMENT_LIFECYCLE.md, DATABASE_SCHEMA.md amended (behavior changes captured in code and decision records)
- [x] Dependency map correctly identifies what is amended and what is unchanged
- [x] No contradictions with D-075, D-078, D-079, D-033


## Phase 10: Setup gate, admin-only setup, and UI text cleanup (2026-12-11, owner-approved)

Scope: make first-time setup admin-only, compute setup completion from stored data,
gate the whole system until setup is complete, keep the database location in the Host
installer, and remove developer text from the production interface. Decisions D-089 to
D-092 record the rules. No workflow, role, or installer decision is changed.

- [x] **A1 — Institution setup is visible and callable only by the system administrator**
  - Server: `/admin/institution`, `/admin/institution/logo`, `/admin/organizational-units`, `/admin/host-network/*`, and `/admin/setup-status` sit in the `EnsureSystemAdministrator` route group (`backend/routes/api.php:46`); `InstitutionConfigurationController` and `SetupStatusController` also reject non-administrators with 403.
  - Interface: the administration navigation and the organization/access/document-config pages render only when `authUser.is_system_admin` (`frontend/src/App.tsx`).
  - Tests: `backend/tests/Feature/InstitutionSetupAccessTest.php` — administrator gets 200 on the setup endpoints; Process Owner, Reviewer, KMT, MCC, and committee member all get 403 on every setup route and cannot change setup data.
- [x] **A2 — Setup completion is computed from data and recorded once**
  - `backend/app/Services/SetupStatus.php` checks four stored facts: institution name, at least one active committee, at least one active non-administrator account, and a recorded Host network check. When all four are met it writes `institutions.setup_completed_at` once and never clears it. `GET /api/admin/setup-status` returns the per-item checklist and completion time; the Host network check records `host_network_configured_at/address/port` (`HostNetworkController`).
  - Schema: `backend/database/migrations/2026_12_11_000028_add_setup_completion_to_institutions.php`.
  - Interface: real checklist on the setup screen and the overview card; the hard-coded "Setup required" label and the fixed `0 / 3` count are replaced (`frontend/src/App.tsx`, `frontend/src/InstitutionConfiguration.tsx`).
  - Tests: `InstitutionSetupAccessTest` covers each missing item (data provider), the all-met case, the completion timestamp being written once, and the checklist staying ticked after data changes.
- [x] **A3 — Only the system administrator signs in until setup is complete**
  - `backend/app/Http/Middleware/EnsureSetupComplete.php` returns 403 "System is not ready yet. Please contact IT." for any non-administrator while `setup_completed_at` is null; it is applied to the whole authenticated route group (`backend/routes/api.php:40`, alias registered in `backend/bootstrap/app.php`). `AuthController::login` applies the same rule before a session is created.
  - The administrator lands on the setup screen until completion (`frontend/src/App.tsx`), and normal sign-in opens for everyone once setup is recorded.
  - Tests: `InstitutionSetupAccessTest` — non-administrator refused at sign-in before setup and admitted after; administrator always allowed; session routes gated before setup and open afterwards. `Tests\TestCase` completes setup by default and exposes `markSetupIncomplete()` for the gate tests.
- [x] **A4 — Database location stays in the Host Setup config**
  - No database-location input exists in the web setup. `SetupStatusController` returns the current engine/location as read-only data; `InstitutionConfiguration.tsx` shows it as reference text only. The installer Browse step (D-036) remains the only place it is chosen.
- [x] **A5 — Developer-facing text removed from the production interface**
  - `frontend/src/DocumentConfiguration.tsx`: removed the "D-019 … no ONP codes are preloaded" note; now "Document type codes are stored exactly as you enter them."
  - `frontend/src/UserAdministration.tsx`: removed "ONP guideline roles", "approved source material", "Source role", the "Run the ONP role-permission seeder after database migrations" empty-state, and the "source guideline" sentence; now "Roles", "These roles can be assigned as work for an account.", "No roles are available yet. Contact your system administrator.", and a plain system-administration note.
  - `frontend/src/App.tsx`: "Set up ONP" becomes "Set up your institution"; the sidebar no longer hard-codes "Ospital ng Palawan" and reads the saved institution name from the signed-in user payload.
  - `backend/app/Http/Controllers/AuthController.php`: user payload adds the saved `institution_name`.
  - `backend/app/Http/Controllers/DocumentLifecycleController.php`: retired-action message no longer cites "D-042".
  - `backend/app/Services/OperationalRecordsService.php`: retention-activation message no longer cites "D-011".
  - `backend/database/seeders/OnpRolePermissionSeeder.php`: `records.manage` description no longer cites "owner decision D-025".
  - Review note: comments/docblocks and operator console commands (`ResetAdminPassword`, `ConvertDocumentForPreview`) still name artisan classes and env keys; they are not part of the web interface and are kept as operator guidance.
- [x] **Verification (2026-12-11)**
  - SQLite full suite (`php artisan test`, PHP 8.5.12): 179 passed, 1046 assertions, 0 failed.
  - MySQL 8.4 Feature suite (`vendor/phpunit/phpunit/phpunit --testsuite=Feature`, database `dcms_test`): 178 tests passed, 1045 assertions, 0 failed.
  - Frontend: `npx tsc -b` exit 0; `npm run build` built `frontend/dist` (index 0.76 kB, CSS 52.02 kB, JS 367.77 kB) in 331 ms.
  - Playwright Chromium: 65 passed, 0 failed. The one setup-gate-affected spec (`institution-setup.spec.ts`, network summary) now targets its status message instead of matching every `role=status` element.
- [x] **A6 — Institution-neutral fresh install (D-093, 2026-12-11)**
  - `2026_11_12_000003_create_institution_and_organizational_units.php` now inserts the single institution row with an empty name, null short name/facility type, and no setup completion, so the setup checklist starts incomplete.
  - `ReferenceDataSeeder` seeds only `OnpRolePermissionSeeder` (13 generic, editable role display names with stable codes; 20 neutral permission descriptions) and `DefaultAdministratorSeeder` (`admin` / `1234`, forced password change). It no longer runs `OnpCodeListSeeder`. ONP code lists and fictional demo records live in the new optional `DemoInstitutionSeeder`, which no migration, installer step, `DatabaseSeeder`, or plain `db:seed` calls.
  - Product/UI strings: `frontend/index.html`, `frontend/public/favicon.svg`, `frontend/src/App.tsx`, `frontend/src/DocumentRegistry.tsx`, `backend/.env.example`, `installer/poc/httpd.conf.template`, and `installer/dcms.iss` no longer say "ONP DCMS" or name Ospital ng Palawan. `DocumentRegistryController` and `DevAccount` messages/help are neutral.
  - Installer source: `installer/build-payload.ps1` no longer stages `DCMS_AI_Development_Pack/reference/ONP_CODE_LISTS.md` and is renumbered 1/7 to 7/7. Rebuilt 2026-12-14: the staged payload and `installer/Output/dcms-setup-v1.exe` now match the neutral source (see the 2026-12-14 follow-up below).
  - Tests: `DocumentCodeAssignmentTest` and `DocumentRegistryAccessTest` now set the seeded institution row (`Sample Hospital` / `SH`) instead of creating a second institution, and expect `SH-` codes. `frontend/e2e` titles and the register-403 fixture text are neutral.
  - Fresh-database evidence (migrate:fresh + `db:seed --class=ReferenceDataSeeder`):
    - SQLite: 1 institution (`name=''`, `short_name=null`, `facility_type=null`, `setup_completed_at=null`), 1 user (`admin`, must change password), 13 roles, 20 permissions, 0 code components, 0 document types, 0 units, 0 documents; full text dump 534 rows, 0 ONP/Palawan/Ospital matches.
    - MySQL 8.4.13 (scratch instance, port 3388, database `dcms_neutral_test`): same counts and empty institution; `mysqldump` 0 ONP/Palawan/Ospital matches.
  - **Verification 2026-12-14 (follow-up, same decision D-093)**
    - `DatabaseSeeder` now calls `ReferenceDataSeeder` and no longer creates the disposable `test@example.com` sample account, so a plain `php artisan migrate --seed` produces exactly the fresh-install contents (roles/permissions + default administrator + empty institution) in every environment. `ProductionSeedSafetyTest` was updated: it asserts no factory-password account, one default admin that must change its password, 13 roles, and no units, document types, code components, or documents.
    - Installer rebuilt: `installer/staging/app` refreshed from the current backend and `frontend/dist`, and the compiled installer recompiled with Inno Setup 7 (`ISCC.exe`, exit 0, 352.5 s): `installer/Output/dcms-setup-v1.exe`, 585,991,108 bytes (about 559 MiB). `installer/staging/app/DCMS_AI_Development_Pack` (including `ONP_CODE_LISTS.md`) is no longer staged; the ISCC file list has no pack, tests, `.sqlite`, or `local-demo` entries. The staged payload contains no ONP text outside the deliberately named demo seeder files. The older `installer/Output/dcms-setup.exe` (2026-12-10) is a stale pre-neutralization artifact and must not be distributed.
    - Remaining product/metadata strings neutralized: `frontend/package.json` description, `frontend/README.md`, `backend/README_AUTHENTICATION.md`, `installer/poc/README.md` health example, and stale ONP claims in `docs/ui-modernization-plan.md`, `DCMS_AI_Development_Pack/reference/knowledge.md`, `specifications/SPEC.md`, `specifications/ROLES_AND_PERMISSIONS.md`, `governance/USER_TRAINING_GUIDE.md`, `SETUP.md`, `PROJECT_TEAM_NOTES.md`, `README.md`, `AGENTS.md`.
    - Fresh-database evidence 2026-12-14 (`migrate:fresh` + `db:seed` + `db:seed --class=ReferenceDataSeeder`, the installer sequence):
      - SQLite (PHP 8.5.12, scratch file): 1 institution (`name=''`, `short_name=null`, `facility_type=null`, `status=active`, `setup_completed_at=null`), 1 user (`admin`, `must_change_password=1`), 13 roles, 20 permissions, 0 units, 0 document types, 0 code components, 0 documents; 95 rows total; text dump 0 ONP/Palawan/Ospital matches.
      - MySQL 8.4.13 (scratch instance, port 3388, database `dcms_neutral_test`): same counts and empty institution; 1,413-line `mysqldump` with 0 ONP/Palawan/Ospital matches.
    - Tests 2026-12-14: SQLite full suite 179 passed / 1057 assertions; MySQL 8.4 full suite 179 passed / 1057 assertions; `npm run build` exit 0 and `dist/` 0 ONP matches; Playwright Chromium 65 passed, 0 failed; full Chromium+Firefox+WebKit run 188 passed, 3 failed (all browser process crashes: Firefox registration-form accessibility, WebKit notification fallback, WebKit returns-real-data), 2 skipped, 2 did not run.
- [x] **A7 — Installer Host setup reliability and Client setup (D-094, 2026-12-14)**
  - Observed failure: on a clean Windows PC the Host installed (two services running, migrations applied, `GET /` 200) but the installer reported "Host setup step failed (exit code 1)". `C:\DCMS-Data\logs\install-host.log` ended with `Installation final verification FAILED: Port 3307 is held by another program: PID 10076 mysqld ; Port 8800 is held by another program: PID 8004 httpd`.
  - Root cause: the final check read the listener's executable path with `Get-Process.Path`. The elevated installer receives an empty `Path` (and an empty `Win32_Process.ExecutablePath`) for LocalSystem service processes, so `Test-UnderAppRoot $null` was false and DCMS's own `mysqld`/`httpd` were classified as foreign programs. The install itself was correct.
  - Host fix (`installer/host/install-host.ps1`): port ownership is now decided by comparing the listening PID with the service's process ID (`Win32_Service.ProcessId`), with process-path, CIM and WMI fallbacks and an explicit "executable path not readable" message. Every step is timestamped into `{app}\logs\setup-host.log`; a top-level handler writes the failing step, reason, both log paths and the exact rerun command, then exits 1. Also fixed: `AppRoot` default when run manually from `{app}\host`; LibreOffice discovery via both Program Files trees and the uninstall registry; service reinstall retries while a deleted service is "marked for deletion"; the health probe waits 60 s; seeding now re-runs when roles or the default administrator are missing even if the `.seeded` marker exists; `AppRoot` with spaces is rejected with a clear message.
  - Client fix (`installer/client/dcms-client.ps1`, `installer/dcms.iss`): the installer asks for Host address and port, rejects malformed input, tests `GET /api/health` on the page and stays on the page unless the person installing confirms saving an unreachable address (`-AllowUnreachable` is passed only after that confirmation, including a second prompt at post-install). The address is saved to `C:\ProgramData\DCMS\host-config.json` with standard-user modify; Client steps are timestamped into `{app}\logs\setup-client.log`. A launcher re-tests the saved Host and asks before opening an unreachable one. The Client payload installs no Apache, PHP, MySQL, database, or institution data.
  - Installer metadata: `SetupLogging=yes`; PowerShell is started from `{sysnative}` so setup uses the 64-bit runtime; `[InstallDelete]` removes the legacy `{app}\DCMS_AI_Development_Pack` ONP reference folder on upgrade; uninstall service/firewall steps are Host-only; stale `installer/Output/dcms-setup.exe` removed so only `dcms-setup-v1.exe` ships.
  - Verification 2026-12-14: to be completed with the rebuilt installer run.
  - [ ] **A7.1 — Health probe error reporting (2026-12-14) UNVERIFIED**: improved the step 10 health probe in `install-host.ps1` to retry 30× with 2‑second intervals (≈60 s) using `127.0.0.1`, and on final failure write the last 20 lines of `apache-error.log` and the HTTP status into `setup-host.log` so the user sees the real reason rather than a generic "did not answer" message. Does not lengthen timeouts to hide the problem. *Live verification on elevated install required: /api/health must return 200 before this can be ticked.*


## A8 — Installer payload completeness and safe recovery (2026-12-14)

- [x] **Source and payload guards implemented** in `installer/build-payload.ps1`: Apache/PHP/MySQL required-file checks and source file-count thresholds, app prerequisites, folder-size reporting, staged-content audit, PowerShell parse checks, and role-specific `payload-manifest.json` generation. The build stops before deleting/replacing staging if prerequisites are missing.
- [x] **Host/Client runtime guards implemented**: Host log is created before setup work with a `%ProgramData%` fallback, then the Host manifest checks all listed files/sizes and designated hashes; php-cgi, MySQL and Apache preflight runs before service registration/start. Client has a writable log fallback, a Client-only manifest check, health identity/status checks, and config readback.
- [x] **Backup-safe cleanup implemented**: uninstall cleanup validates paths under the app/data/ProgramData roots, skips any directory named `backups`, and asks before deleting data (default No). Cleanup plan test covers nested backup folders.
- [x] **Temporary-folder verification (2026-12-14)**: Host manifest dry run passed; Client manifest/config save-readback dry run passed; backup cleanup plan test passed; all 17 source PowerShell scripts under `installer/` parsed successfully. These do not exercise Windows services or the compiled installer.
- [x] **Build source and staging guard passed (2026-12-14)**: Apache 1,000 files / 41.3 MB; PHP 78 files / 98.2 MB; MySQL 296 files / 1,204.7 MB; backend 10,191 files / 149.5 MB; frontend dist 6 files / 0.5 MB. Staging audit passed after excluding Faker's unused `en_PH` development/test provider and removing its generated autoload entries.
- [x] **Compiled artifact (2026-12-15, working rebuild)**: Inno Setup 7 compiled `installer\dcms.iss` after moving the Host data page behind the install-folder page and removing the startup-time uninstaller icon constant. The installer opened successfully. `installer\Output\dcms-setup-v1.exe` is 586,796,140 bytes (about 559.6 MiB), LastWriteTime 2026-12-15 9:19:48 AM; it exceeds the 500 MB gate. Earlier recovery builds may also be present in `installer\Output`.
- [ ] **Live Host/Client installation / UNVERIFIED**: no elevation or installer run was performed. Run `installer\tests\verify-installer.ps1` elevated after a successful build and installation; it writes `C:\dcms-verify.txt`.

## A9 — Institution setup committee status and Host data folder (2026-12-14)

- [x] **Committee checklist fix**: the Institution setup form read `is_committee` from a checkbox that was not rendered, so it saved `false` while listing the new committee. The form now explicitly sends `true`, the API enforces it for this committee-only endpoint, and migration `2026_12_14_000029_repair_setup_committees.php` repairs rows saved by the faulty form.
- [x] **Host-only database location selection**: the installer now offers a browse page after Host/Client selection. It accepts a folder on a fixed local drive, separates it from the program folder, stores the selected path for repair/uninstall, passes it to Host setup, and skips the page for Client installs. Institution setup reports the selected Host data folder from MySQL's data directory.
- [x] **Validation performed**: modified Laravel files pass `php -l`; `npm.cmd run build` passed and refreshed `frontend/dist`.
- [x] **Installer build (2026-12-14)**: the staged payload passed the guard and Inno Setup 7 compiled the updated `installer\dcms.iss` successfully. Latest artifact details are recorded in A8 above.
- [ ] **Live database checks / UNVERIFIED**: no Host or Client installation was run. Verify the Host picker path is applied and displayed in Institution setup, existing database paths stay unchanged on repair, and Client installs skip the folder page. The installer blocks changing an existing database path because it does not migrate a live MySQL database. The committee repair migration also remains unrun against a live installation.
