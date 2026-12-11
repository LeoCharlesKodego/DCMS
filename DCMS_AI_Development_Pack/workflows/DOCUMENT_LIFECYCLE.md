# Controlled Document Lifecycle

The approval chain is fixed for every document type. See `specifications/SPEC.md`
for the authoritative steps, transitions, actors, and rules.

## Lifecycle stages

1. Need identified
2. Request initiated (Process Owner)
3. Draft prepared or source file uploaded
4. KMT assigns the official base code; the document becomes `code_assigned`
5. **Owner: Creation / Revision** — the Process Owner submits the version
6. **Division: Review** — the Reviewer chosen by the Owner at submit time forwards it to KMT, or returns it to the owner with a comment. Cross-committee review is allowed; the Reviewer is busy until the document is forwarded to KMT.
7. **KMT: Format Review** — KMT accepts the submitted checks, or returns it for correction with a comment
8. **MCC: Approval** — the Medical Center Chief approves, returns, or rejects with a comment

**Direct path (D-086):** For committees with "May submit directly to MCC" enabled, the Owner submits directly to MCC approval at step 6D, skipping Division: Review and KMT Format Review. MCC acts as both reviewer and approver. After MCC approval, the version goes directly to registration/release at step 9D, bypassing KMT Registration and Archiving as a separate step. The normal five-step chain is unchanged for all other committees.
9. **KMT: Registration and Archiving** — KMT registers the version, assigns the
   Rev label, records the effective date, retention, and next review date, and
   supersedes the prior release. As the archiving authority, KMT may then
   download the registered (released or superseded) file from the register or
   preview, or print it from the preview (D-088); the download is the exact
   stored file and is audit-logged. Other roles preview registered documents
   only; the Owner edit download applies only while Drafting/Returned.
10. Distribution
11. Acknowledgment and/or training
12. Periodic review
13. Revision, or continued validity
14. Supersession and archive

## Status concepts

Keep document status, version status, and distribution status separate. Do not
overload one status column to represent all processes.

Possible version statuses:

- draft
- submitted (waiting on Division: Review)
- submitted (direct path, waiting on MCC: Approval)
- in_review (waiting on KMT: Format Review)
- returned_for_revision (returned to the owner by any step, or rejected by the MCC)
- ready_for_approval (waiting on MCC: Approval)
- approved (waiting on KMT: Registration and Archiving)
- released (registered and archived)
- superseded

The legacy `scheduled`, `returned`, `withdrawn`, and `archived` version statuses
are not used. There is no withdrawal action; see `specifications/SPEC.md` §6.

Possible document-level status:

- pending_code
- code_assigned
- active
- under_revision

The word and timestamp `registered` belong to step 5 only. Code assignment is
`code_assigned`, with `code_assigned_at` and `code_assigned_by_user_id`.

## Approval versus registration

Approval means the MCC has accepted the version. Registration means KMT has
registered and archived that approved version as the controlled version in force.
They are distinct events at different steps, performed by different roles, and
recorded as separate audit events.

Registration is one KMT action. It assigns the official Rev/version label, writes
`version_code`, records `registered_at` and the registering KMT user, records the
effective date, retention years, and next review date, and marks the prior
released version `superseded`.

## Rev and version labels

- No Rev/version label exists while a version is a draft, under review, or
  approved. The interface shows it as pending registration.
- `revision_label` and `version_code` are written only at KMT Registration and
  Archiving.
- This deliberately overrides `GUID-002` §VI.2.6, which issues an approved code
  containing "Rev 1.0" before the document is created. The owner's 2026-11-26
  decision (D-042) replaces that timing.
- The Major.Minor numbering scheme itself is unchanged (D-020).

## Effective dates

- The Process Owner no longer proposes an effective date, and KMT no longer
  confirms a proposal before release.
- KMT enters Date of Effectivity at registration. It defaults to the registration
  date and is editable.
- A future Date of Effectivity is recorded on the released version. It does not
  create a separate `scheduled` state or a second confirmation step.
- Record approval, effective, and registration timestamps separately.

## Retention and next review

- KMT enters the retention period (years) at registration.
- Next Review Date defaults to Date of Effectivity + 3 years and is editable by
  KMT at registration.
- Retention rules and the start of the three-year period remain open under D-043
  and D-011.

## Revision and supersession

- Create a new version for each revision and start the fixed chain again at step 5
  (owner submission).
- Record the revision reason and change summary.
- Preserve old approved versions.
- Registration of a newer version marks each previously released version
  `superseded`, records `superseded_at`, and records an audit event.
- When a revision is registered, KMT may record the Annex 1 SF (Superseded-
  Reference) or SS (Superseded-Shredded) remark and its date on the superseded
  version.
- Notify affected recipients and collect new acknowledgments when required.

## Registration and archiving record

Registration records at least:

- document control code and the newly assigned version;
- title, document type, and origination;
- Date of Effectivity;
- Date Registered and the registering KMT user;
- retention period (years);
- Next Review Date;
- SF/SS remark and date for the superseded version, when applicable;
- the audit event for the registration and each supersession.

The Document Control Register row is assembled from these stored records. KMT does
not key the row separately.

## Returns and resubmission

- Every return or rejection requires a written comment. An empty comment blocks
  the action.
- The version returns to its owner with status `returned_for_revision`, and the
  owner sees every return comment: who, when, which step, and the comment text.
- Returning and rejecting at MCC have the same outcome: the document returns to
  the owner and can be resubmitted. It is never closed.
- Resubmission starts a new pass at step 6 (Division: Review), whoever returned it.
  Earlier steps are not skipped, and every decision from earlier passes remains in
  the history. There is no path from the owner directly to MCC or KMT format
  review.
- The server refuses any transition that skips a step.
- A user who owns a document may decide it at steps 2–4 when they hold the step
  permission. The audit event for that decision carries a `self_action` flag and
  the history/return view labels it "self-review". An owner without the step
  permission still cannot act, and a different user's actions carry no flag.

## Withdrawal

Withdrawal is not implemented. The lifecycle keeps released versions and records
supersession on the next registration. Adding a withdrawal action or a
rescind-without-replacement flow (reason, timestamp, affected distributions)
requires a new owner decision; it is logged as open under D-043.
