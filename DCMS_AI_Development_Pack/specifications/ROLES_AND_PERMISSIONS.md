# Roles, Permissions, and Authority Model

Roles are configurable starting points, not fixed legal positions. Institutions must map actual job titles and delegated authorities.

## Suggested roles

| Role | Typical scope | Typical capabilities |
|---|---|---|
| System Administrator | Technical system | System configuration, accounts, technical maintenance |
| QMS Administrator | Institution-wide QMS | QMS settings, document-control configuration, oversight |
| Document Controller | Authorized document scope | Registration, metadata checks, controlled release, distribution, archive |
| Department Head | Assigned organizational unit | Department review and decisions within delegated authority |
| Document Coordinator | Assigned organizational unit | Draft preparation, submission, metadata maintenance |
| Technical Reviewer | Assigned subject area | Technical/clinical review and recommendation |
| Approving Authority | Delegated authority scope | Final approval within assigned document types/scope |
| General Personnel | Assigned access scope | View released documents, acknowledge, access assigned training |
| Internal Auditor | Authorized audit scope | Read audit evidence and records; no alteration of controlled content |

## First-time setup and sign-in gate (D-089 to D-092)

- **Admin-only setup.** The Institution setup screen and every setup endpoint (institution profile and logo, committees, Host network choices and check, setup status) are available only to the system administrator. Other roles receive 403 and never see the administration navigation.
- **Computed completion.** A backend `SetupStatus` service checks four stored facts: the institution name exists, at least one active committee exists, at least one active non-administrator account exists, and a Host network choice has been checked and recorded. When all four are met it records `setup_completed_at` once and never clears it; the administrator sees a done/not-done checklist.
- **Sign-in gate.** Until `setup_completed_at` is recorded, only the system administrator may sign in. Every other account is refused at sign-in and on every authenticated route with "System is not ready yet. Please contact IT." The administrator completes setup, then normal sign-in opens for everyone.
- **Database location.** The database location is chosen only in the Host installer (Browse step, D-036) and shown read-only in the application; it is not an institution-setup field.
- **Plain language.** The production interface shows no decision IDs, seeding or migration instructions, configuration keys, route or API names, or debug notes (D-092).

## Permission dimensions

Permissions should be evaluated using:
- subject: user and active role assignment;
- action: view, create, edit, submit, review, recommend, approve, release, distribute, withdraw, archive, export, configure;
- resource: document, version, workflow, record, migration batch, report;
- scope: institution, organizational branch, department, assigned documents, individual record;
- classification: public/internal/confidential/restricted or institution-configured levels;
- validity: assignment start and end dates.

## Separation of duties

- Technical administration does not automatically confer content approval.
- A document author should not approve their own document when policy requires independent approval.
- A reviewer recommendation is not final approval unless the configured authority explicitly says so.
- Release is a controlled action distinct from final approval.
- Delegation must be time-limited, scoped, authorized, and auditable.
- The system must validate authority at the time of action, not merely when a task was assigned.

## Fixed approval authority (D-033)

ONP DCMS has one approval chain for every document type; it is not configured per
institution, type, category, or unit. Full rules and transitions are in
`specifications/SPEC.md`.

| Step | Authority | Permission | Scope |
|---|---|---|---|
| Owner: Creation / Revision (submit) | Process Owner | `document.create_revise` | owning unit |
| Division: Review | Reviewer chosen by Owner at submit time (cross-committee allowed) | `document.review.division_head` | owning unit |
| KMT: Format Review | KMT | `document.submission.verify` | institution |
| MCC: Approval | Medical Center Chief | `document.master_copy.approve.manual_sop_guideline` | institution |
| KMT: Registration and Archiving | KMT | `document.release.registered` | institution |
| MCC: Approval (direct path, D-086) | Medical Center Chief (acts as both reviewer and approver) | `document.master_copy.approve.manual_sop_guideline` | institution |
| Direct-to-MCC submit (D-084/D-086) | Process Owner in committee with "May submit directly to MCC" enabled | `document.submission.direct_to_mcc` | committee |

The permission key `document.release.registered` is kept unchanged for
compatibility with the role seeder and existing assignments (D-042). Its stored
name still says "release", but its meaning and its user-facing label are
**registration** at step 5: KMT: Registration and Archiving. Renaming the key
would require a permission migration and reseeding; the owner chose to change the
label and documentation only.

- **Registered download (D-088):** holders of `document.release.registered`
  (KMT: Registration and Archiving) may also download released or superseded
  (registered) versions from the register or the preview, and print them from
  the preview. The download is the exact stored file (SHA-256 verified) and is
  audit-logged as `document.downloaded_registered`. It is independent of the
  editor-provider setting. The Process Owner edit download is unchanged
  (owner only, Drafting/Returned only, editor provider `none`,
  `document.downloaded_for_edit`); Reviewer, MCC, and staff never download.

Rules enforced by the server on every decision:

- The account must be active and must hold the step permission with the stated
  scope at the time of the action.
- A user who owns a document may decide it at steps 2–4 when they hold the step permission; the audit event for that decision carries a `self_action` flag and the history/return view labels it "self-review". An owner without the step permission still cannot act, and a different user's actions carry no flag.
- One account may not decide two of Division: Review, KMT: Format Review, and
  MCC: Approval in the same pass. Release is exempt.
- QMR, Department Head, and Service Chief retain their roles and
  `document.registry.view` access but hold no workflow decision authority.
- Approval and release remain separate actions.
- **Direct path (D-086):** For committees with "May submit directly to MCC" enabled, MCC acts as both reviewer and approver. The Owner submits directly to MCC without a Reviewer. After MCC approval, the version goes directly to release, bypassing KMT Registration and Archiving as a separate step.

## Authority matrix

Do not hard-code any additional approval matrix. The fixed chain above is the only
approval route. Authority for withdrawal, disposal, and future stages requires a
new owner decision; disposal remains KMT under D-025.
