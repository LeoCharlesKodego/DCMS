# Prompt 4 of 5: Record the Optional-Editor, Download Fallback and LibreOffice Preview Decisions (NO CODE)

Documentation only. Do not change application code, .env files, dependencies or the installer. Do not commit. Do not read or run the editor tooling prompt (Prompt 3).

## Context
The owner has settled how DCMS handles editing and DOCX/XLSX preview without making deployment harder. The key constraint: DCMS may be deployed on an ordinary PC or on a server PC where virtualization, BIOS changes or Linux cannot be assumed, and it must stay simple to deploy.

## Decisions to record (one entry per topic, next free D-numbers)

1. **Amend D-007.** The Host is a Windows machine (a PC or Windows Server). The in-browser editor is an OPTIONAL module chosen at installation. DCMS works fully without it. DCMS core never requires a VM, Linux, or BIOS changes.

2. **Editor provider setting.** DCMS gets a setting for the editor provider with the values `none`, `onlyoffice` and `zetaoffice`. Only `none` is implemented now. D-067 (which editor) stays OPEN. Facts to note: ONLYOFFICE's Windows installer officially requires Windows Server 2016 or higher and is not supported on Windows 10/11. All editor providers must save through the existing save-edit service (permissions, snapshot, re-run checks, audit), and the corrections already recorded in PLAN.md step C.2 still apply.

3. **Download fallback (amends the earlier no-download decision).** The owner's rule was: no download if the edit can be made inside the system.
   - When the provider is `none`: the Process Owner may download the file only while the document is Drafting or Returned, to edit it. The UI shows an "uncontrolled copy" notice, the download is written to the audit log, and the file itself is not modified. The Owner then re-uploads it through the existing save-edit service. The file is official only once it is uploaded back into DCMS. Nobody else can ever download.
   - When an editor provider is active: no downloads at all, as already decided.
   - The Owner's edit-and-upload loop after each return (from Reviewer, KMT or MCC) is the intended fallback flow.

4. **LibreOffice preview module (option A).** DOCX and XLSX are previewed read-only by converting them to PDF with LibreOffice, installed on the Windows Host and working fully offline.
   - Conversion happens on demand into a temporary location, not into record storage.
   - The converted PDF is deleted immediately after it has been served to the browser, and a cleanup job removes any leftover temporary files after a short time.
   - The converted PDF is never a record. The uploaded source file, its SHA-256 and its audit trail are never touched.
   - The "Uncontrolled, not for official use" mark applies until registration, as before.
   - The preview shows the fonts detected in the DOCX next to the document.
   - If LibreOffice is not installed or conversion fails, the existing "Preview not available yet" response applies.
   - Conversions run one at a time, with a timeout, macros off, a limited Windows account, and a cleaned temp folder.

5. **Fonts and format fidelity.** The guidelines specify Arial throughout (codes Arial 10 Bold, body Arial 11, titles Arial 12 or 14; the title-size conflict is already D-023). The automatic format check must read font family and size from the DOCX itself (styles, runs, headers, footers, tables), never from the rendered preview. A font that is not installed on the Host only affects how the preview looks. LibreOffice and Word can lay out text slightly differently, so exact placement (header code box, footer code, table borders) in the preview is a good view, not a pixel-exact copy. Record an open test: convert real ONP documents (one policy, one procedure, one form, one with tables) and compare them with Word. The owner does not have the exact files at hand yet.

6. **Installer impact (record only, Phase 8.9 stays untouched).** LibreOffice is an optional add-on of about 500 MB to 1 GB. The editor provider is chosen at installation.

## PLAN.md
- Reword step C so that the editor is an optional module with the provider setting above and C.1 (which provider) stays OPEN.
- Add a new step "E. LibreOffice DOCX/XLSX preview module" (build next) and a step "F. Download fallback when no editor is installed" (build next).
- Leave D (controlled print) and D-068 (who directs a document to MCC, deferred) as they are.

## Report back
Files changed, the D-numbers used, and any conflict with an existing decision. In particular check D-007, the earlier no-download decision, D-010, D-055 to D-068 and the format-check specification. Show conflicts and wait. Do not silently overwrite.
