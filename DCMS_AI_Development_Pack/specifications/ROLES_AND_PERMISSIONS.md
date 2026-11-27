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
| Division: Review | Division Head of the owning unit | `document.review.division_head` | owning unit |
| KMT: Format Review | KMT | `document.submission.verify` | institution |
| MCC: Approval | Medical Center Chief | `document.master_copy.approve.manual_sop_guideline` | institution |
| KMT: Registration and Archiving | KMT | `document.release.registered` | institution |

The permission key `document.release.registered` is kept unchanged for
compatibility with the role seeder and existing assignments (D-042). Its stored
name still says "release", but its meaning and its user-facing label are
**registration** at step 5: KMT: Registration and Archiving. Renaming the key
would require a permission migration and reseeding; the owner chose to change the
label and documentation only.

Rules enforced by the server on every decision:

- The account must be active and must hold the step permission with the stated
  scope at the time of the action.
- A user who owns a document may decide it at steps 2–4 when they hold the step permission; the audit event for that decision carries a `self_action` flag and the history/return view labels it "self-review". An owner without the step permission still cannot act, and a different user's actions carry no flag.
- One account may not decide two of Division: Review, KMT: Format Review, and
  MCC: Approval in the same pass. Release is exempt.
- QMR, Department Head, and Service Chief retain their roles and
  `document.registry.view` access but hold no workflow decision authority.
- Approval and release remain separate actions.

## Authority matrix

Do not hard-code any additional approval matrix. The fixed chain above is the only
approval route. Authority for withdrawal, disposal, and future stages requires a
new owner decision; disposal remains KMT under D-025.
