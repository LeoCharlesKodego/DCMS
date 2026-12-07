# Prompt 5 of 5: Build the Download Fallback and the LibreOffice Preview Module

Run this only after Prompt 4 is done and the owner has reviewed its report. Follow the new decisions it recorded and PLAN.md steps E and F. Do not build any in-browser editor. Do not read or run the editor tooling prompt (Prompt 3).

## Rules
- Reuse the existing permission policy, statuses, audit log and save-edit service. Do not invent parallel ones.
- Everything is enforced server-side. UI changes are only for convenience.
- Do not rename DB role keys, permission keys or step keys. Do not touch the installer or Phase 8.9. Do not commit.
- PHP 8.4 or newer. Run tests with the PHP 8.5 binary already used before.
- Tests must NOT require LibreOffice to be installed. Put the converter behind an interface and use a fake in tests.

## 1. Editor provider setting
Add a config setting `editor_provider` with the allowed values `none`, `onlyoffice`, `zetaoffice`, default `none`. Only `none` is implemented. Any other value must be treated as "not available" (behave as `none` for downloads, so nothing is exposed) and log a clear warning.

## 2. Download fallback (provider `none` only)
- Add a download route that lets the Process Owner of a document download its file only while the version is Drafting or Returned. Route it through `DocumentPermissionPolicy` with a new `canDownloadForEdit` rule.
- Everyone else, and every other status, gets 403. Reviewer, KMT, MCC and authorized staff never download.
- When the provider is not `none`, the route refuses everything.
- The UI shows the Owner a download control only when `canDownloadForEdit` is true, with the notice "Uncontrolled copy: only the file you upload back into DCMS is official."
- Write an audit event for every download. Do not modify the file.
- The Owner re-uploads through the existing save-edit service, which already keeps the original, writes a snapshot, re-runs the checks, writes one audit event and leaves the version number unchanged. Show the upload control to the Owner only while Drafting or Returned.
- The existing test that asserts no route serves a download must be updated to match the new rule. Do not just delete it.

## 3. LibreOffice preview module
- Add a converter interface and a LibreOffice implementation that runs `soffice` headless on the Windows Host. The path is a config setting (for example `document_preview.libreoffice_path`). If it is empty or missing, or conversion fails or times out, return the existing 415 "Preview not available yet".
- Convert on demand, never at upload. Write the output to a dedicated temp folder outside public and record storage, with random unguessable names.
- Serve the PDF through the existing authorized preview route, with the same `canView` rules, the same "Uncontrolled" mark, and the same `document.viewed` audit event.
- **Delete the converted PDF immediately after it has been served.** Also delete it if conversion fails or the response is aborted. Add a scheduled cleanup that removes temp files older than a short, configurable time, and run the same cleanup on application start.
- Conversions run one at a time (a lock or queue) with a timeout. LibreOffice runs with macros disabled and no network access. Use ONE dedicated, persistent LibreOffice user profile folder for DCMS (a config setting, outside the repo and outside record storage, never the user's own LibreOffice profile), reused by every conversion. A fresh profile each time makes every conversion slow: the first test with a fresh profile took about 10 seconds. Because conversions already run one at a time, a single shared profile is safe. If a conversion times out or the profile looks corrupted, recreate it. Report what could not be enforced from code and needs to be done on the Host (limited Windows account).
- The uploaded source file, its SHA-256, its snapshots and its audit trail must never be touched or rewritten by the conversion.
- The converted PDF is never stored as a record and never gets a database row.

## 4. Detected fonts
- Read the font families and sizes used in a DOCX from the file itself (styles, runs, headers, footers, tables) and show them next to the preview, for example "Fonts in this document: Arial 11, Arial 10 Bold".
- Check what the existing automatic format check already reads. Do NOT change any check rule. Report exactly what it covers for fonts today (family, size, headers, footers, tables) and where it falls short, so the owner can decide.

## 5. Rendering test helper
Add an Artisan command that converts a DOCX or XLSX you give it with the same converter and writes the PDF to a path I give, for comparing it by eye with Word. It must refuse to write anywhere inside storage or the repo's record folders.

## 6. Tests (PHPUnit, using the fake converter)
- Owner can download only in Drafting or Returned, only with provider `none`.
- Reviewer, KMT, MCC and staff can never download, in any status.
- Provider other than `none` refuses all downloads.
- Every download writes an audit event and does not change the file or its hash.
- DOCX and XLSX preview serves the converted PDF to authorized users and refuses unauthorized ones.
- The temp PDF is deleted after serving, after a failed conversion and after an aborted response, and the cleanup removes old leftovers.
- The source file and its hash are unchanged after a preview.
- Missing converter, failure or timeout returns 415 and serves nothing.
- Detected fonts are read from a sample DOCX.
List every new test by name and run the full suite. All existing tests must still pass.

## Report back
Files changed, new settings and their defaults, tests and results, what the font check covers today, what must be done on the Host for LibreOffice (install path, limited account, fonts), and anything that conflicts with a recorded decision. Then stop.
