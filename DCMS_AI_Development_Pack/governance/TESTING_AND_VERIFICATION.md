# Testing and Verification Standard

## General rule

A feature is not complete because code was written or a page renders. Completion requires relevant tests and observed evidence.

## Required test categories

### Functional
- Create, edit, submit, review, approve, release, and revise documents.
- Validate permitted and prohibited workflow transitions.
- Test due dates, future effective dates, and notifications.
- Test distribution and acknowledgment.

### Authorization and security
- Test every role and organizational scope.
- Attempt unauthorized API access directly.
- Test cross-department access restrictions.
- Test confidential document access.
- Test self-approval and separation-of-duty restrictions.
- Test file download authorization and insecure direct object references.
- Test upload validation and malicious filenames.

### Version integrity
- Confirm released versions cannot be silently overwritten.
- Confirm revisions preserve previous versions.
- Verify file hashes before and after storage operations.
- Confirm distributions point to exact versions.

### Fixed approval workflow
- The five-step order: Owner: Creation / Revision, Division: Review, KMT: Format
  Review, MCC: Approval, and KMT: Registration and Archiving.
- Refusal of a decision out of order, from the wrong role, or outside the owning
  unit's scope.
- Return to Owner, Corrections needed, Returned, and Rejected each require a
  reason; Approved, Forward to KMT, and Accepted do not.
- One account may not decide two of steps 2 to 4 in the same pass; the same KMT
  account may both verify and release.
- Approval is separate from release, and the version number is written only at
  release.
- Resubmission opens a new pass at Division: Review; earlier decisions are never
  edited or removed.
- Releasing a newer version marks the prior release superseded.
- No workflow template, per-type route, parallel review, delegation, or quorum is
  available.
- Registration: the Rev/version code, effective date, retention, next review date,
  and supersession remark are recorded only at step 5; a version shows "Pending
  registration" with no Rev before that. A forward step with no eligible active
  account records a warning and an audit event instead of notifying anyone.
- Returns: every return from Division: Review, KMT: Format Review, or MCC:
  Approval requires a reason; the owner sees the full return history; resubmission
  restarts at Division: Review.

### Migration
- Bulk import.
- Duplicate codes and identical file hashes.
- Missing metadata.
- Conflicting dates and revision labels.
- Missing approval evidence.
- Obsolete and superseded files.
- Source/destination hash reconciliation.
- Migration report accuracy.

### Records and retention
- Retention trigger calculations.
- Legal hold blocking disposal.
- Approval and rejection of disposal.
- Disposition evidence and audit event.

### Backup and recovery
- Backup database and files.
- Verify backup integrity.
- Restore to a test environment.
- Confirm restored files and hashes.
- Confirm application consistency after restore.

## Test evidence

For each test, record:
- test ID;
- requirement ID;
- preconditions;
- steps;
- expected result;
- actual result;
- pass/fail/blocked;
- environment;
- date and tester;
- evidence/log reference.

## Release gate

Do not declare a phase complete while critical tests are failing, security checks are unverified, or required acceptance criteria remain unmet. Clearly identify tests not run.
