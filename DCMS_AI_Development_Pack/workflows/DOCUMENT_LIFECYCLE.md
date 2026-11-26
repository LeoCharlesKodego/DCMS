# Controlled Document Lifecycle

The approval chain is fixed for every document type. See `specifications/SPEC.md`
for the authoritative steps, transitions, actors, and rules.

## Lifecycle stages

1. Need identified
2. Request initiated (Process Owner)
3. Draft prepared or source file uploaded
4. Registration metadata checked; KMT assigns the official code
5. **Owner: Creation / Revision** — the Process Owner submits the version
6. **Division: Review** — the Division Head who owns the document forwards it to
   KMT, or returns it to the owner
7. **KMT: Format Review** — KMT accepts the submitted checks, or returns it for
   correction
8. **MCC: Approval** — the Medical Center Chief approves, returns, or rejects
9. Effective date proposed by the Process Owner and confirmed by KMT
10. **KMT: Registration and Archiving** — the version is released and the previous
    release is superseded
11. Distribution
12. Acknowledgment and/or training
13. Periodic review
14. Revision, or continued validity
15. Supersession and archive

## Status concepts

Keep document status, version status, and distribution status separate. Do not
overload one status column to represent all processes.

Possible version statuses:

- draft
- submitted (waiting on Division: Review)
- in_review (waiting on KMT: Format Review)
- returned_for_revision (returned to the owner by any step, or rejected by the MCC)
- ready_for_approval (waiting on MCC: Approval)
- approved (waiting on the effective date and KMT: Registration and Archiving)
- scheduled (effective date confirmed in the future)
- released
- superseded

The legacy `returned`, `withdrawn`, and `archived` version statuses are not used.
There is no withdrawal action; see `specifications/SPEC.md` §6.

Possible document-level status:

- active
- under_revision
- pending_code

## Approval versus release

Approval means the MCC has accepted the version. Release means KMT has registered
and archived that approved version as the controlled version in force. They are
distinct events at different steps, performed by different roles, and recorded as
separate audit events.

## Effective dates

- Record approval, effective, and release timestamps separately.
- The Process Owner proposes the effective date after MCC approval; KMT confirms
  that exact date.
- Support future effective dates (`scheduled`).
- KMT may release only on or after the confirmed effective date.
- A released version is never replaced before its replacement is itself released.

## Revision and supersession

- Create a new version for each revision and start the fixed chain again at step 5
  (owner submission).
- Record the revision reason and change summary.
- Preserve old approved versions.
- Release of a newer version marks each previously released version of the same
  document `superseded` and records an audit event.
- Notify affected recipients and collect new acknowledgments when required.

## Returns and resubmission

- A return or rejection requires a written reason.
- The version returns to its owner with status `returned_for_revision`, and the
  owner sees the reason on the version card.
- Resubmission starts a new pass at step 6 (Division: Review); earlier steps are
  not skipped, and every decision from earlier passes remains in the history.

## Withdrawal

Withdrawal is not implemented. The lifecycle keeps released versions and records
supersession on the next release. Adding a withdrawal action (reason, timestamp,
affected distributions) requires a new owner decision.
