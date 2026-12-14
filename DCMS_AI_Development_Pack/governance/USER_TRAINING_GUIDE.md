# DCMS User Training Guide (Draft)

**Status: Draft training material. Attendance and competency records are not yet collected by this guide.** Use an approved training environment and fictional or sanitized data. Do not place patient charts in DCMS.

## Shared principles

- A file upload or migration is not an approval.
- Approval, effective-date confirmation, release, distribution, and acknowledgment are separate records.
- Work only within your current role and organizational-unit assignment.
- Report incorrect metadata or duplicate candidates; do not silently replace a released file.
- Do not share account credentials or use another person's account to record a decision.
- Treat retained and distributed files according to your institution's confidentiality and paper-copy procedures.

## KMT

1. Review document requests and official code components before assigning a code.
2. Follow the fixed five-step chain: **Owner: Creation / Revision → Division:
   Review → KMT: Format Review → MCC: Approval → KMT: Registration and
   Archiving**. Do not treat a submitted file as approved.
3. Register and archive (release) only when MCC: Approval is complete; at
   registration assign the Rev/version code, effective date, retention period,
   next review date, and supersession remark. A version shows "Pending
   registration" with no Rev until this step.
4. If a forward step reports that no active account holds the required
   permission, an administrator must assign that role before the document can move on.
5. Distribute the exact released version to the intended targets and set acknowledgment requirements.
6. Review recipient status; any acknowledgment exemption applies to one person and requires a reason.
7. Import source files into a migration batch, preserve source metadata, inspect duplicate candidates, and record verification evidence.
8. Register verified migration items only as unreleased drafts; never invent approval dates, approvers, owners, or revision labels.
9. Maintain external references and operational-record metadata only within approved procedures.
10. Review reports and audit history; do not edit audit evidence.

## Process Owners and unit document owners

1. Request a document record and provide accurate title, type, owner, and unit information.
2. Upload a draft as a new version and record the change summary for revisions.
3. Read the reason, actor, time, and step in the return history when a document
   is returned to you, correct the file, and resubmit it; the next pass starts
   again at Division: Review.
4. Check the "Effective from" date and the read-only Document Control Register
   row on a registered version; the register keeps the effective date, retention,
   next review, and registered-by KMT evidence.
5. A user who owns a document may review, verify, or approve it when they hold
   the permission for that step; the audit event is flagged self_action and the
   history labels it "self-review". A user without the step permission cannot act.
6. After approval, KMT confirms and registers the effective date; release and
   approval remain separate records.
6. Check that a distribution identifies the intended released version. Acknowledgment confirms receipt, not training or competency.


## QMR, committee, and reviewers

1. Open only documents waiting for your decision in **Approval workflow**, and
   confirm the exact document revision and the highlighted current step first.
2. Record the decision through your own account: **Forward to KMT** or **Return
   to Owner** at Division: Review, **Accepted** or **Corrections needed** at KMT:
   Format Review, and **Approved**, **Returned**, or **Rejected** at MCC:
   Approval. Do not decide your own submission.
3. Use a reasoned return or rejection when required and verify that the decision
   appears in the audit history. One account may not decide two of steps 2 to 4 in
   the same pass.

## System administrators

1. Manage accounts, institution structure, and configuration within administrator permissions.
2. System administrator status does not grant document approval, distribution, migration verification, or records disposition authority.
3. Preserve offline recovery credentials and follow the documented two-person recovery process.
4. Do not run database migrations or restore backups without the approved change plan and verified recovery point.

## Training delivery checklist

- Introduce sign-in, password change, navigation, and role scope.
- Demonstrate document request, versioning, and the five approval steps
  separately: submission, Division: Review, KMT: Format Review, MCC: Approval, and
  KMT: Registration and Archiving.
- Demonstrate distribution and self-acknowledgment; explain the limited one-person exemption.
- Demonstrate migration staging, duplicate review, and why imported files stay unapproved.
- Cover confidentiality, external references, holds, inactive retention proposal, backup/restore procedures, and escalation contacts after those policies are approved.
- Record session date, trainer, audience/roles, materials version, attendance, questions, and follow-up actions in the institution-approved training record system.
