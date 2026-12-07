# Prompt 3 of 3: Editor Tooling Decision (RESEARCH ONLY, RUN LATER)

Leave this file untouched until the owner says to run it. It depends on Prompts 1 and 2 being done. It is a research and test-plan step. Do not change DCMS code and do not add anything to the repo's dependencies or installer.

## Goal
Decide how DCMS will (a) preview DOCX and (b) let the Process Owner edit DOCX in the browser, inside the system, with no download. PDF preview already exists from Prompt 2.

## Constraints
- DCMS runs inside the institution's network on a Windows PC Host, with clients using a small desktop window app. It must work offline on the LAN.
- Stack: Laravel backend, React + TypeScript + Vite frontend, MySQL for production, private local file storage.
- Only the Process Owner edits, and only while the document is Drafting or Returned. The tool must call the existing save-edit service from Prompt 2, so permissions, snapshots, re-checks and audit stay in DCMS.
- The editor must not offer download, export or print to users.
- The installer is deferred (Phase 8.9). Do not design installer work now, only note what the choice would add to it later.

## Candidate to evaluate first
**ONLYOFFICE Docs Community Edition** (self-hosted, embedded in a web app through its JavaScript API and a save callback). Check from its official documentation:
- Windows requirements. The Windows installer docs list Windows Server 2016 or higher. The owner's plan allows an ordinary Windows 10/11 PC as Host, so find out whether it is supported, unsupported but working, or not workable.
- Community Edition limits on simultaneous editing connections, and whether they are enough for the expected number of Owners.
- How the Laravel side must authenticate with it (document tokens/JWT), how the save callback works, and how to keep the file on DCMS's private storage.
- How to disable download, print and export in the editor, and whether view-only and comment-only modes exist for Reviewer, KMT and MCC.
- Offline operation, ports, and firewall needs.
- What it adds to the Host (services, size, memory).

## Also evaluate
- A server-side DOCX-to-PDF conversion (for example headless LibreOffice) used only for read-only preview, and what it adds to the Host.
- Any other self-hosted option that fits the constraints. Do not recommend anything that needs internet access at runtime.

## Deliverable
A short report, no code:
1. A comparison table: Windows PC support, limits, offline, download/print control, view/comment/edit modes, effort to integrate with Laravel, what it adds to the Host.
2. A recommendation with the main risks.
3. A step-by-step test checklist the owner can run on a normal Windows PC: install, open a sample DOCX, edit, save back through a stub callback, check that the file keeps its formatting, and measure memory.
4. A proposed PLAN.md update for step C, "DOCX preview and in-browser editing".

Stop after the report and wait for the owner's decision. Do not install anything into the repo.
