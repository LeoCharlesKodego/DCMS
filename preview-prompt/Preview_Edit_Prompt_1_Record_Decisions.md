# Prompt 1 of 3: Record the Preview/Edit Decisions (NO CODE)

Run this first. Do not write or change application code in this step.

## Context
The owner has decided how document preview and in-system editing will work in DCMS. Your job is to record these decisions in the project's decision register, PLAN.md, and the relevant spec files, so later build steps follow them.

Source of authority: the owner's decisions below, based on the institution's original guidelines (ONP_ORIGINAL_GUIDELINES.md). In the guidelines the Process Owner is responsible for creating and revising documents and for their content. Registered documents get no manual corrections, and every change goes through the revision process.

## Decisions to record (one decision entry per topic, use the next free D-numbers)
Do not reuse D-040 (reserved for installer tooling) or any number already used. Check the register first.

1. **Preview and edit inside DCMS.** The file the Owner uploads is official only while it is inside DCMS. Any edit must also be made inside DCMS, in the browser. No editing outside the system.
2. **No document download.** No role can download documents, because editing is done in the system. This replaces the earlier rule that let the Division Head download, edit and re-upload until the automatic checks pass. Mark that earlier rule as superseded, not deleted.
3. **Role rename.** The role "Division Head" is now called **Reviewer** everywhere in DCMS (UI labels, docs, specs).
4. **Who can edit.** Only the **Process Owner** can edit a document, and only while its status is Drafting or Returned. Reviewer, KMT and MCC never edit.
5. **Lock on submission.** Once the Owner submits, the Owner cannot edit or pull the document back. The Owner can edit again only after the Reviewer, KMT or MCC returns it. A return reopens editing for the Owner only. After the Owner fixes a returned document it restarts at Reviewer review (existing single-flow rule).
6. **Who can view.** Preview is allowed for the roles involved at the current stage: the Owner, Reviewer, KMT and MCC. After registration, authorized staff can view read-only. Reviewer, KMT and MCC can comment and return with a comment. (Assumption to confirm with the owner: the Owner can view their own document while it is in review.)
7. **Registered definition.** A document is "registered" only after MCC approves it and KMT registers the approved document (step 5). From registration it is read-only, and any change needs a new revision started by the Owner. Before registration it is a working document.
8. **Uncontrolled mark.** Until KMT registers a document, the preview shows an "Uncontrolled, not for official use" mark. It is removed on registration.
9. **Checks and versions on edit.** Every saved edit re-runs the automatic format, code and duplicate checks. There is no version change during review. The version is assigned only when KMT registers the document (existing rule).
10. **History and audit.** The original upload is kept untouched. Each saved edit is stored as an internal snapshot (who, when, file checksum). Every view, edit and return is written to the audit log.
11. **Server-side enforcement.** All of the above is enforced on the server on every route. Hiding buttons in the UI is not enough.

## Open items (record as open, do not decide)
- **Controlled print:** how KMT prints stamped Authorized Copies after registration, and whether the stamps (blue, purple, red) become digital marks. Related to the existing open stamp decision.
- **Editor tooling:** which in-browser editor is used for DOCX, how DOCX previews are produced, and whether it runs on the Windows PC Host. Covered by Prompt 3.

## Tasks
1. Add the decision entries above to the decision register. Mark superseded entries clearly and link them.
2. Update PLAN.md with a new section, "Document preview and in-system editing", with these steps:
   - **A. Permissions, status guards, no-download, audit and snapshots** (build now, Prompt 2)
   - **B. PDF preview** (Prompt 2)
   - **C. DOCX preview and in-browser editing** (blocked until the tooling decision, Prompt 3)
   - **D. Controlled print** (blocked, open item)
3. Update the specs and workflow docs wherever they say Division Head, or mention download or re-upload by reviewers.
4. Do not touch Phase 8.9 or anything about the installer.

## Report back
- Files changed.
- Any existing decision, spec or phase that conflicts with the list above. Show it and wait for the owner. Do not silently overwrite.
- Do not commit unless the owner says so.
