# Prompt 2 of 3: Build the Permission Layer, No-Download, Audit and PDF Preview

Run this only after Prompt 1 is done and the owner has reviewed its report. Follow the decisions recorded in the decision register (preview/edit entries) and PLAN.md steps A and B. Do not build the in-browser editor or DOCX conversion here. That waits for Prompt 3.

## Rules for this step
- Reuse the existing status values, roles, services and audit log in the repo. Inspect them first. Do not invent parallel ones.
- Everything is enforced server-side on every route. UI changes are only for convenience.
- Do not touch the installer or Phase 8.9.
- Do not commit unless the owner says so.

## Build

### 1. Permission policy
Create one policy/service that answers, for a given user and document:
- `canView`: the Owner, Reviewer, KMT and MCC of the document at its current stage, and authorized staff once registered (read-only).
- `canEdit`: true only for the Process Owner of the document, and only while the status is Drafting or Returned. False for everyone else, and false after submission and after registration.
- `canComment` and `canReturn`: Reviewer, KMT and MCC at their own stage only.
Map the existing statuses onto Drafting / Returned / In review / Registered. Report the mapping in your summary.

### 2. No download
- Remove or disable every route, button and link that lets a user download or export a document file.
- Serve the file for preview only: inline, through an authorized route, with no download link in the UI. Storage stays on the private disk.
- Do not claim this stops copying. A browser preview can still be screenshotted. This is a policy and UI control, not DRM.

### 3. Save-edit service (the seam the editor will call later)
Create a service, with a protected endpoint, that accepts a replacement file for a document and:
- checks `canEdit` and refuses otherwise,
- stores the new file and keeps the original upload untouched,
- writes a snapshot record (document, user, time, checksum, file path),
- re-runs the automatic format, code and duplicate checks and returns the results,
- changes no version number,
- writes an audit event.
Until the editor exists, tests can call it with an uploaded file as the stand-in.

### 4. Audit events
Write audit events for view, edit (save), comment and return. Reuse the existing audit log.

### 5. Uncontrolled mark
In the preview, show "Uncontrolled, not for official use" on every document that is not yet registered. Remove it once registered.

### 6. PDF preview
Add a preview screen that shows PDFs inside DCMS, with the mark above and role-aware actions (comment and return for Reviewer, KMT and MCC; no edit control for anyone except the Owner while editable). For DOCX, show a clear "preview not available yet" state. Do not add conversion tooling.

### 7. Role rename
Rename Division Head to Reviewer in UI labels, messages and docs. For database role keys and code identifiers, first report what would need to change and how risky it is. Migrate only if it is safe and covered by tests.

## Tests (PHPUnit, add to the existing suite)
- Owner can edit in Drafting and Returned, and cannot after submit.
- Reviewer, KMT and MCC can never edit, even by calling the save endpoint directly.
- Return reopens editing for the Owner only.
- Registered documents refuse every edit.
- A user with no role at that stage cannot preview.
- No route serves the file as a download.
- Save-edit writes a snapshot, keeps the original, re-runs the checks, and does not change the version.
- Audit events exist for view, edit, comment and return.

## Report back
Files changed, status mapping used, tests added and their results (all existing tests must still pass), anything you could not do, and anything that conflicts with an existing decision. Stop and wait for the owner.
