# DCMS — Notes for the Project Team

This file is for the project team only. Testers use `USER_TEST_GUIDE.md`.
Installers use `SETUP.md`.

Nothing in this file belongs in the tester guide. Do not send it to hospital
staff.

## 1. Files in this hand-over

| File | Audience | Purpose |
|---|---|---|
| `SETUP.md` | Installer | Windows install, environment, database, servers, test hand-over |
| `USER_TEST_GUIDE.md` | Hospital staff | Process-based test scenarios in plain language |
| `test-files/` | Hospital staff | Six fictional files plus `README.txt` |
| `PROJECT_TEAM_NOTES.md` | Project team | This file: technical detail, gaps, verification status |

`SETUP.md` no longer contains a QA part. Everything technical that used to be in
its Part B was moved here.

## 2. Scenario map and the guideline section behind each one

The tester guide follows `DCMS_AI_Development_Pack/reference/ONP_ORIGINAL_GUIDELINES.md`
(GUID-001, General Guidelines for Knowledge Management; GUID-002, Specific
Guidelines for Document Coding) and the process descriptions in
`workflows/DOCUMENT_LIFECYCLE.md`. "Why we check this" in each scenario paraphrases
the rule named below.

| Scenario | Guideline basis |
|---|---|
| 1 Sign in / sign out | §4 Roles and authority; §7 confidentiality |
| 2 Wrong password | §7 confidentiality; access is by named person |
| 3 Menus by role | §4 role table and RACI |
| 4 Register a request | §5 process flow Originate → Review/Code; §6 coding request steps 1–2 |
| 5 KMT assigns the code | §6 Control Point 1 (official lists) and Control Point 2 (sequence/duplicates), steps 3–8 |
| 6 Soft copy upload | §7 physical control (soft copy first); §5 Originate stage |
| 7 Refused files | §9 format standards; §3 approved document types; D-010 format/size limits |
| 8 Automatic format/code check | §6 code placement and structure; §9 Arial 14 pt title in the annex specifications |
| 9 KMT returns for correction | §6 Control Point 1 (return within 24 hours with correction instructions); §4 KMT validation duty |
| 10 Process Owner corrects and resubmits | §6 step 9 (apply the approved code, then create/revise); §4 Process Owner owns content |
| 11 KMT verifies | §5 Review/Code stage; §4 KMT is responsible for review and verification |
| 12 Division Head review | §4 RACI (Division Head consulted); §10 signature block lists Department Head and Service Chief reviewers |
| 13 MCC final approval | §4 MCC is final approving authority; Annex 4–6 signature blocks |
| 14 Process Owner proposes effective date | §6 code/effectivity fields; §10 header Effective Date |
| 15 KMT confirms date and releases | §4 KMT stamps and registers; §5 Stamp/Register → Distribute; §7 master/authorized copies |
| 16 Distribution and acknowledgment | §7 controlled copies; Annex 3 Distribution and Retrieval Register |
| 17 New revision and old version | §6 revision numbering (major/minor); §7 surrender of old authorized copies; §8 retention |
| 18 Records and retention | §8 retention and disposal; §7 confidential records |
| 19 External reference | §3 externally generated documents and external forms; §14 references |
| 20 Migration | §13 recommendation 12 (imported documents are never auto-approved); §11 registers |
| 21 Reports | §2 KPIs and Annex 1 Document Control Register |
| 22 History of actions | §4 RACI evidence; §7 control records; Annex 1/3 registers |
| 23 Administrator setup | §13 recommendation 1 (ONP as first institution configuration) |
| 24–27 Keyboard / phone / zoom / screen reader | Not in the guidelines. Non-functional requirements: `specifications/NON_FUNCTIONAL_REQUIREMENTS.md` |
| 28 Trying to approve my own document | §4 separation of duties; `specifications/ROLES_AND_PERMISSIONS.md` |
| 29 Trying to open a document outside the role | §7 confidentiality; role scope in §4 |

The approval order is fixed for every document type under D-033: **Owner:
Creation / Revision → Division: Review → KMT: Format Review → MCC: Approval →
KMT: Registration and Archiving**. There is no workflow template, no per-type
route, and no configurable stage. Decisions are **Forward to KMT / Return to
Owner** at Division: Review, **Accepted / Corrections needed** at KMT: Format
Review, and **Approved / Returned / Rejected** at MCC: Approval. Release is the
separate lifecycle action at KMT: Registration and Archiving; the same KMT
account may verify and release, but one account may not decide two of steps 2–4 in
the same pass. The QMR appears nowhere in the chain. Authoritative detail:
`specifications/SPEC.md`.

## 3. Guideline rules DCMS does not implement yet

These are why some guideline rules are worded carefully in the tester guide, or
are not tested at all. Do not present them as working features.

1. **Obsolete / withdrawn documents (D-032).** The lifecycle has `released` and
   `superseded`, but no **withdrawn** or **obsolete** action, no reason/timestamp
   flow, and no handling of affected distributions. GUID-001 §5 and §8 require
   obsolete-document control. Scenario 17 tests supersession only.
2. **Digital DRRF (Annex 2).** The server has a code request/assignment path and a
   Master Code Register, but not the full DRRF form, its returned-by fields, or
   the 24-hour return timer/KPI. GUID-002 §6 and Annex 2.
3. **High-risk code approval (D-003/D-017).** No high-risk flag, no Quality
   Management Committee code approval, no Forms Committee approval before coding.
   GUID-001 §4 and §12 item 8.
4. **Emergency / ICU provisional issue (D-022).** No pre-registration issuance
   path or mandatory later registration. GUID-002 coding exceptions.
5. **Stamps and copy numbers.** No blue/purple/red stamp record, no numbered
   authorized copies, no retrieval-on-revision register. Annex 3 columns and
   GUID-001 §7.
6. **Printing and print register.** No printing, no monthly hard-copy master
   list, no print log. This is the tester-visible limit "printing paper copies is
   not done inside the system".
7. **Periodic 3-year review scheduling and annual audit.** `next_review_date` can
   be recorded on external references; documents do not get an automatic 3-year
   review task, and there is no register-vs-inventory reconciliation. GUID-001 §2,
   §5, §8.
8. **Turnaround KPI (≤7 working days) and audit-accuracy KPI.** Reports show live
   counts and filtered history only. No KPI calculation, trend, or export.
   GUID-001 §2.
9. **Obsolete-document disposal protocol.** No shred/recycle/void workflow, no
   RMIC disposition interface. GUID-001 §8, §4 RMIC row.
10. **Approval matrix per document type.** By decision D-033 one fixed chain
    applies to every document type. There is deliberately no per-type matrix, no
    derivation from risk or committee, and no template editor. This supersedes the
    earlier D-003/D-004/D-017/D-029 position.
11. **Title size source conflict (D-023).** GUID-001 §9 says Arial 12 bold for
    titles; the annex technical specifications say Arial 14. The system default
    is 14 pt (D-030), editable by KMT. Only a DOCX with an explicit
    `Document Title:` field is machine-checked; PDF, XLSX, JPEG and PNG report
    "not checked, KMT to verify manually".
12. **Code conflicts (D-019/D-021).** The official lists contain conflicts and
    irregular code lengths. The system preserves them and blocks conflicted new
    assignments; it does not resolve them. A tester may see codes that do not fit
    the documented structure; that is source data, not a screen bug.
13. **No OCR (D-031).** Scanned PDFs and images always need KMT manual code entry.
    The PDF text parser reads simple uncompressed text only; compressed PDFs may
    be treated as scanned. The test PDFs were written with uncompressed text so
    they extract reliably.

## 4. Known UI and behaviour limits (do not report as new defects)

- **Static "Setup required" label.** `frontend/src/App.tsx` renders the text
  unconditionally, and the overview setup figure is hard-coded `0 / 3`. Neither
  changes after setup. The tester guide tells testers to ignore the label.
- **Notifications cover distribution only.** `DocumentDistributionService`
  creates "Controlled document distributed"; workflow steps appear only in
  **My tasks**. There is no notification for approval or return.
- **No inline preview (D-010).** Files download as attachments.
- **No PDF or spreadsheet export (D-016/D-028).** Reports are JSON-backed screens.
- **No dedicated session-expiry screen.** `SESSION_LIFETIME=120`; after expiry
  the underlying error is shown. Not exercised end to end in this review.
- **No URL router.** `frontend/src/App.tsx` keeps the active page in memory, so
  there are no per-page links or bookmarks. The tester guide deliberately does not
  ask testers to open a page by link.
- **Role accounts and demo state.** On a fresh database only the 8
  `@example.test` demo accounts and the installer's admin exist. The 13
  `@role.test` accounts in `USER.md` are tied to the original database. The
  default demo unit is **Sample Operations Unit**; the demo code components are
  TRN / OPS / PROC, so the assigned code is `DEMO-TRN-OPS-PROC-001` unless that
  sequence is taken. (A deliberate ONP demonstration can load the ONP code lists
  with `DemoInstitutionSeeder`; a fresh install loads neither.)
- **KMT verify/release separation.** The `same_kmt_verify_release` setting no
  longer exists (D-033). The same KMT account may complete KMT: Format Review and
  KMT: Registration and Archiving. The one-account rule applies only to steps 2–4
  of the same pass. The guide can use either KMT account for release.
- **WebKit e2e is not passing on Windows.** Chromium and Firefox are the verified browser results; the WebKit run fails with runtime and session-restore errors, not label regressions.
- **Disposition request while a hold exists** is rejected by
  `OperationalRecordsService::requestDisposition` with "A record hold blocks
  disposition." The UI also requires a reason before both the hold and the
  disposition request.

## 5. Test files

`test-files/` was generated locally (no network, no external templates) with
Python. They are fictional and contain no patient data.

| File | What it is | Scenario |
|---|---|---|
| `01-correct-procedure.pdf` | Uncompressed text PDF, code ONP-TRN-OPS-PROC-001, title 14 pt (PDF title size is not checked) | 6, 17, 20 |
| `02-correct-procedure.docx` | Minimal DOCX; header block has `Document Title:` with a 14 pt value and the printed code | 10, 11 |
| `03-title-too-small.docx` | Same DOCX with an 11 pt title | 8 |
| `04-wrong-code.pdf` | Text PDF printed with ONP-QMS-KMT-GUID-999 | 8 |
| `05-empty.pdf` | 0 bytes | 7 |
| `06-not-a-pdf.pdf` | UTF-8 text renamed to `.pdf` | 7 |

The DOCX files are minimal hand-built OOXML packages (content types, document,
header, relationships). They open as valid ZIP packages and contain the required
text, but they were not opened in Microsoft Word during this task. Verify that
Word and the application's parser both read the header title before relying on
the 11 pt vs 14 pt result; if the title is reported "not checked", the header
anchor was not recognised.

The scratch scripts used to generate and renumber the files were deleted; the
folder now holds only the six documents and `README.txt`.

## 6. Verification status of this documentation

Verified by reading the repository and, where noted, by running read-only
commands on this machine:

- `php artisan list` confirms `dcms:dev-account`, `dcms:dev-sample-documents`,
  `dcms:bootstrap-admin`, `dcms:recover-admin`, `demo:change-ngrok-passwords`.
- `GET /api/health` returned 200; unauthenticated `/api/auth/user` returned 401;
  ports 8000 and 5173 each had one listener at review time.
- Screen labels in the tester guide were taken from the components:
  `DocumentRegistry.tsx`, `DistributionInbox.tsx`, `OperationalRecords.tsx`,
  `ExternalReferences.tsx`, `DocumentMigration.tsx`, `ReportsDashboard.tsx`,
  `InstitutionConfiguration.tsx`, `UserAdministration.tsx`,
  `DocumentConfiguration.tsx`, `App.tsx`.
- Status labels come from `readableStatus`; step and decision labels come from
  `DocumentWorkflowService` (`division_head_review`, `kmt_verification`,
  `mcc_approval`, `kmt_release`) and the per-step label map in
  `frontend/src/DocumentRegistry.tsx`.

Not verified end to end:

- A fresh-PC install (would change `.env` and the database; not done).
- The full 29-scenario run, including file upload, parser findings, workflow,
  distribution, and revision supersession.
- The ngrok flow; the PowerShell helpers expect `.local-tools/php-8.5.12` and a
  pre-share backup and are unverified on a fresh machine.
- Session expiry after 120 minutes, simultaneous sign-in in two browsers, NVDA,
  200% zoom, phone layout, and LAN access from a second computer.
- That Microsoft Word renders the generated DOCX exactly as intended.

## 7. Automated test status

`frontend/e2e/support/credentials.ts` reads `backend/.env.dev-local`; the local
disposable account must exist for the specs to sign in. After `bash
backend/scripts/dev-local.sh --prepare-only` and seeding the sample documents, the
chromium suite runs green against the real API (47 tests on 2026-11-25). The
accessibility spec needs the declared `axe-core` dev dependency installed
(`npm install`). This is a test-environment note, not a tester-guide scenario. Do
not ask hospital testers to run automated tests.

## 8. Open decisions that affect the test scope

| Decision | Effect on testing |
|---|---|
| D-032 obsolete/withdrawn (superseded by D-033) | Scenario 17 covers supersession only; withdrawal cannot be tested |
| D-010 formats and no preview | Scenario 7 tests the 50 MiB limit and rejected types; no preview or download scenario is included because the system has no inline preview |
| D-016/D-028 JSON-only reports | Scenario 21 checks on-screen counts and filters, not export |
| D-023 12 vs 14 pt title | Tester guide states 14 pt, the system default; the source conflict is unresolved |
| D-033 fixed approval chain | The five-step order in the tester guide applies to every document type; there is no per-type matrix to test |
| D-019/D-021 code conflicts | Some official-list values are intentionally conflicted; testers may see irregular codes |
| D-031 no OCR | Scanned files are not part of the six test files; the guide does not ask for one |

## 9. Scenarios deliberately not written

- **A scanned PDF or photo** — no OCR by decision D-031, and an image test would
  only demonstrate manual entry. The parser behaviour is documented in
  `specifications/SUBMISSION_VALIDATION.md`, not testable by a non-technical user
  without a scanner.
- **Withdrawal / obsolete marking** — no such action (D-033; D-032 superseded).
- **Digital DRRF, stamp colours, numbered authorized copies, print register** — no
  screens exist.
- **A document type that requires Department Head and Service Chief review** —
  the demo workflow and demo document type do not expose that path, so a tester
  cannot reach it with the supplied accounts.
- **Quality Management Committee code approval for a high-risk document** — not
  implemented and not seeded.
- **Annual audit reconciliation and 7-working-day turnaround KPI** — reports do
  not compute them.

## 10. Things the installer must do before testers start

1. Create the 8 demo accounts with `php artisan dcms:dev-sample-documents` (it
   also runs `LocalPhase8DemoSeeder`) and the administrator with
   `dcms:dev-account`.
2. Print one line per tester: role, email, password. Passwords are never in this
   repository.
3. Confirm **Sample Procedure** and **Sample Operations Unit** exist, or tell
   testers what to choose instead.
4. Copy `USER_TEST_GUIDE.md` and the whole `test-files/` folder.
5. Make sure the API and Vite are running, and check both ports (SETUP.md A6).

## 11. Ngrok demo: current state and switch-back

This section records the public-demo switch made on 2026-11-23. It is not part
of the tester guide.

- Public URL: `https://syntonic-apophonic-leonidas.ngrok-free.dev` (tunnel to
  `http://localhost:5173` only; port 8000 is not tunnelled).
- Backup before the switch: `backend/.env.bak-before-ngrok-20261123-130900`.
- Private demo logins: `.local-private/dcms-demo-logins.txt`.
- Active environment: `APP_ENV=ngrok`, isolated SQLite at
  `backend/local-demo/ngrok/database.sqlite`, storage at
  `backend/local-demo/ngrok-storage`.

### Lines that are active now

In `backend/.env`: the whole NGROK block (`APP_ENV` through `LOG_LEVEL`), the
`DB_CONNECTION=sqlite` / `DB_DATABASE=local-demo/ngrok/database.sqlite` pair,
and `APP_STORAGE_PATH=local-demo/ngrok-storage`. The LOCAL URLS block,
`DB_CONNECTION=sqlite` under DATABASE A, and the COMMON lines `APP_ENV`,
`APP_DEBUG`, `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`, `CACHE_STORE`,
`QUEUE_CONNECTION`, `FILESYSTEM_DISK` and `MAIL_MAILER` are commented out.

### Switch back to local SQLite and local URLs

1. Comment every active line in the NGROK block.
2. Uncomment `DB_CONNECTION=sqlite` under DATABASE A (leave DATABASE B
   commented).
3. Uncomment the whole LOCAL URLS block (`APP_URL=http://127.0.0.1:8000`
   through `SESSION_SAME_SITE=lax`).
4. Uncomment the COMMON lines: `APP_ENV=local`, `APP_DEBUG=true`,
   `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_LEVEL=debug`,
   `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `FILESYSTEM_DISK=local`,
   `MAIL_MAILER=log`.
5. Confirm there is exactly one active `APP_ENV`, `APP_URL`, `DB_CONNECTION`
   and `DB_DATABASE`.
6. Run `php artisan config:clear`, stop ngrok, then restart the API and Vite:
   `php artisan serve --host=127.0.0.1 --port=8000` and
   `npm run dev -- --host 127.0.0.1 --port 5173`.

The normal database `backend/database/database.sqlite` was not migrated or
seeded during the switch. `backend/.env.ngrok` is a separate reference file used
by the PowerShell helpers; the application reads only `backend/.env`.

### Starting the API in ngrok mode

`backend/bootstrap/app.php` checks `getenv('APP_ENV')`, `APP_STORAGE_PATH`,
`TRUSTED_PROXIES` and `APP_ALLOWED_HOST_PATTERN` before Laravel loads `.env`, so
`php artisan serve` must receive those four variables from the shell as well:
`APP_ENV=ngrok APP_STORAGE_PATH=local-demo/ngrok-storage
TRUSTED_PROXIES='127.0.0.1,::1' APP_ALLOWED_HOST_PATTERN='^syntonic-apophonic-leonidas\.ngrok-free\.dev$'`.
Without them the trusted-proxy/host handling and the isolated storage path are
not applied, even though `.env` is correct.
