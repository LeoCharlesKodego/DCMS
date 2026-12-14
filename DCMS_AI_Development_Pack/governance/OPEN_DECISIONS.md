# Open Decisions Register

The AI must not silently guess these decisions. Record each answer, date, and approval status here.

| ID | Decision | Current status | Notes |
|---|---|---|---|
| D-001 | Exact healthcare facility type | Approved | Ospital ng Palawan is the first and only institution for this installation. |
| D-002 | Institution size and expected departments/users | Partially approved | Planning estimate: approximately 100 users. Organizational-unit count remains open. |
| D-003 | Approval governance model | Superseded by D-033 | Superseded by D-033 (2026-11-25). Prior notes: Owner directs the project to follow only the original ONP guidelines. D-029 records a limited owner-approved flow amendment for manuals, procedures (SOPs), and ordinary guidelines explicitly selected through a per-type route setting; other conflicts and exact chains needing interpretation remain tracked in D-017 and the source issues list. |
| D-004 | Can institutions fully customize workflows? | Superseded by D-033 | Superseded by D-033 (2026-11-25): the workflow is fixed and not configurable. Original answer in principle: yes. |
| D-005 | One institution per installation or multi-tenant platform? | Approved | One installation for one institution: Ospital ng Palawan only. |
| D-006 | Final technology stack | Approved | Laravel/PHP backend; React with TypeScript and Vite; Tailwind; authenticated REST/JSON API; MySQL database. See decision record below. |
| D-007 | Server operating system and hardware | Approved; amended by D-069 | Windows host on an ordinary PC, installed by the DCMS Host installer as a Windows service (D-034); no separate server purchase, Linux host, or Ubuntu baseline. The earlier Ubuntu/hardware proposal in `governance/PHASE8_DEPLOYMENT_PROPOSAL.md` is superseded. The in-browser editor is an OPTIONAL module chosen at installation; DCMS works fully without it. DCMS core never requires a VM, Linux, or BIOS changes. |
| D-008 | Authentication and account recovery on offline LAN | Approved | Local DCMS accounts; separate administrator and user roles; administrators may manage system settings, user accounts, and user password resets. A second individual administrator can recover the primary admin; if both are locked out, use a logged, two-person server-side recovery procedure and require a new password. |
| D-009 | Electronic signature requirements | Open | Determine whether typed approval, authenticated action, or legally compliant digital signature is required. Registration follow-up is D-043 item 3. |
| D-010 | Document file formats, size limits, and preview needs | Approved; partially superseded by D-056, D-060, and D-071 | Formats and 50 MiB limit stand. "No inline preview" and download authorization are superseded by in-system preview (PDF now; DOCX pending Prompt 3) and no-download (D-056/D-060). Private storage and SHA-256 hashes stand. The no-download rule is amended by D-071 for the optional-process-owner download fallback when the editor provider is `none`, while the document is Drafting or Returned. |
| D-011 | Retention schedules and applicable legal bases | Open — proposal requested | Owner requested an ONP three-year proposal for review. Source evidence does not resolve trigger, digital/paper scope, or type-specific legal basis. See `RETENTION_SCHEDULE_PROPOSAL.md`. Registration retention questions are D-043 items 8-9. |
| D-012 | Mobile access requirement | Open | Desktop-first or responsive mobile use |
| D-013 | Backup schedule, destination, RPO, and RTO | Open — proposal prepared for review | `governance/PHASE8_DEPLOYMENT_PROPOSAL.md` proposes nightly encrypted full DB+private-file backups, 15-minute binlog archiving, separate ONP-managed primary and offline/independent secondary copies, 30-day daily / 12-month monthly retention, 15-minute DB RPO, 4-hour RTO, and monthly/quarterly restore exercises. No destination, schedule, target, or backup process is configured or approved. |
| D-014 | Applicable ISO edition and healthcare regulations | Open | Verify current authoritative editions and applicability before compliance mapping. Proposal baseline sections 15-16 also name ISO 10013, Philippine National Standards, DOH issuances, and the Data Privacy Act of 2012 (RA 10173) / NPC issuances; DPO and legal adviser to evaluate |
| D-015 | Existing documentation status and volume | Open | Does the institution already have ISO/QMS documents, and about how many? Drives migration scope and storage (Proposal section 20, Q4-Q5) |
| D-016 | Required reports and export formats | Partially approved | Owner approved JSON summary and audit reports for now; further report/export needs are deferred. |
| D-017 | Approval sequence and quorum rules | Superseded by D-033 | Superseded by D-033 (2026-11-25): one five-step chain, sequence and quorum fixed. Prior notes: Follow source assignments except for the limited D-029 amendment: manuals, procedures (SOPs), and ordinary guidelines explicitly selected through a per-type route setting use Process Owner → KMT verification → Division Head review (head of the division that owns the document) → MCC approval → Process Owner proposes the effective date → KMT confirms → KMT release, with QMR excluded. Policies and specific-guideline templates retain source-defined routing; internal/external forms and resolutions remain outside the new flow. D-017 remains open for form/resolution routing, quorum, and other unresolved authority details. Owner decision (2026-11-12): after MCC approval, the Process Owner proposes the effective date and KMT confirms it. |
| D-018 | Phase roadmap: pack Phases 0-8 or proposal Phases 0-10 | Approved | Use the pack's Phases 0-8 as the controlling sequence and include all proposal Phase 0-10 work by mapping it into those phases. See `reference/PLAN.md`. |
| D-019 | Document code format and component rules | Approved | Use the section 6 structure in the original coding guidelines, with the unit component for unit-level codes; use the official code list; keep the Master Code Register and Document Control Register separate. Conflicting source examples remain source evidence, not alternate rules. The two-register distinction remains open for KMT in D-043 item 10. |
| D-020 | Revision numbering scheme | Approved | Use Major.Minor: start at 1.0; minor revisions increment by 0.1; a major revision increments the major number and resets the minor number to .0 (for example, 1.1 to 2.0). D-042 moves when the label is assigned to step 5; the numbering scheme is unchanged. |
| D-021 | Code uniqueness scope and cleanup of duplicate or overlong codes | Approved | Enforce global uniqueness; preserve duplicate/conflicting official source rows and block all conflicted values from new assignments until ONP corrects the source list. |
| D-022 | Physical copy controls vs digital equivalents | Open | ONP uses blue/purple/red ink stamps, authorized copies, monthly hard-copy printouts, shredding, and emergency/ICU protocols used before coding. Decide what becomes digital, what stays on paper, and the provisional-issuance rule |
| D-023 | Corrections to the source documents | Open | Title size 12 vs 14 is resolved by D-030 (14 pt default, KMT-editable with version history). Annex numbering mismatch, DRRF form code mismatch, and GUID-002 header title remain open. The registration-related DRRF and annex mismatch is D-043 item 7. The system never auto-corrects migrated documents. |
| D-024 | Acknowledgment exemption authority and scope | Approved | KMT may exempt one recipient with a reason; no bulk target exemption. |
| D-025 | Operational records and disposition authority | Approved | Owner decision (2026-11-16): KMT manages operational records and approves disposition. Retention periods remain open under D-011. |
| D-026 | ONP three-year retention proposal | Open — revised proposal | Owner directed the proposal remain inactive and be revised; no trigger is proposed. See `RETENTION_SCHEDULE_PROPOSAL.md`. |
| D-027 | Backup schedule and destination timing | Approved | Defer production backup schedule and destination to Phase 8 deployment planning; D-013 remains open. |
| D-028 | Phase 7 reporting baseline | Approved | Provide JSON summary and audit reports for now; additional reports and exports are deferred. |
| D-029 | Type-specific approval flow and same-account KMT verification/release | Superseded by D-033 | Superseded by D-033 (2026-11-25): one flow for every type; the same KMT account may verify and release. Prior notes: For manuals, procedures (SOPs), and ordinary guidelines selected through the explicit per-document-type route setting only: Process Owner → KMT verification → head of the division that owns the document (scoped Division Head review) → MCC approval → Process Owner proposes the effective date → KMT confirms → KMT release; QMR excluded. Policies and specific-guideline templates retain source-defined routing; internal/external forms and resolutions remain outside this flow pending D-017. Same-account KMT verify/release defaults off and may be enabled by setting; separate audit events and setting-change actor/time are required. Amendments 2026-11-16: owner confirmed the Division Head resolution and effective-date proposal/confirmation steps; owner selected an explicit per-document-type route profile to distinguish ordinary guidelines from specific-guideline templates. |
| D-030 | Default title formatting setting | Approved | 14 pt title default, editable by KMT with setting version history; resolves the title-size part of D-023. |
| D-032 | Withdrawal/obsolete lifecycle state | Superseded by D-033 | Superseded by D-033 (2026-11-25): no withdrawal or obsolete action; releasing the next version supersedes the prior one. Prior notes: The pack defines a `withdrawn` version and document status (`workflows/DOCUMENT_LIFECYCLE.md` §Status concepts, §Withdrawal) and a `Released --> Withdrawn --> Archived` transition (`workflows/WORKFLOW_ENGINE.md` §7), but no `obsolete` lifecycle state. `obsolete` appears only as a migration verification value (`workflows/EXISTING_DOCUMENT_MIGRATION.md`, `specifications/PROPOSAL_BASELINE.md` §Migration verification) and as the institutional duty to prevent use of obsolete documents (`reference/ONP_ORIGINAL_GUIDELINES.md` lines 33–34, 159). Implementation currently has neither withdrawal nor an obsolete action; release marks the prior version `superseded`. Owner decision requested: implement `withdrawn` under the documented rules, treat `obsolete` as the display form of `superseded`, or leave both for a later phase. |
| D-031 | Submission validation and code extraction behavior | Approved | Retain D-010 formats; extraction is local/offline with no OCR in Phase 4B. Extract code from PDF text layers, DOCX text, or XLSX cells; JPEG/PNG and scanned PDFs always require KMT manual code entry. Only KMT enters or assigns codes. Submitters update the document to match the KMT-assigned code and resubmit; they never choose or enter a code. Formatting checks that cannot be evaluated must say “not checked, KMT to verify manually”, never “pass”. Amendment 2026-11-16: owner confirmed no OCR; PDFs without extractable text are treated as scanned, and code entry/assignment is KMT-only. Submitters never choose or enter codes; only KMT assigns them, and submitters update files to match the assigned code before resubmission. |
| D-033 | Approval workflow model | Approved | One fixed five-step chain for every document type: Owner: Creation / Revision → Division: Review → KMT: Format Review → MCC: Approval → KMT: Registration and Archiving. No configurable templates or per-type routing. Supersedes D-003, D-004, D-017, D-029, and D-032. Details in `specifications/SPEC.md`. |
| D-034 | Installer roles and bundled components | Approved | One installer asks Host or Client. Host installs the bundled app, MySQL, web server and window app as a Windows service; Client installs only the window app. The role is fixed at install. Program files stay separate from the data folder. |
| D-035 | Host network binding and port | Approved | Host setup shows the PC's own connections, verifies the chosen address belongs to the PC, warns on Wi-Fi or dynamic addressing, and defaults to port 8800 with an in-use rejection and a free-port suggestion. DCMS never changes the PC's network settings. |
| D-036 | Data folder, drive rules, and reuse | Approved | The Host setup Browse selects an internal local drive for the database and creates `DCMS-Data` with `database`, `documents` and `backups`. Network and removable drives are refused; the system drive is discouraged when another internal drive exists. Reinstall offers to reuse an existing `DCMS-Data`; moving the database afterwards is admin maintenance. |
| D-037 | Client connection and host pinning | Approved | The Client connect screen takes a manual host address and port, tests reachability, DCMS response and version compatibility, explains failures in plain words, and stores exactly one host. Changing the host requires an admin and passes the test before replacing the old address. Clients hold no data. |
| D-038 | Host permanence and firewall | Approved | The Host setup creates a private-network firewall rule for the chosen port on the Host only, starts the services with Windows, disables sleep on the Host, runs a self-test, and shows the client address with a copy button plus a "Give this to IT" summary. |
| D-039 | LAN coexistence and session isolation | Approved | DCMS joins the existing single institutional network without VLANs, runs beside the other system on the same client PCs, uses its own app window and a unique session cookie, opens no fixed local port on clients, uses plain HTTP on the LAN, and never adds a VPN or changes adapters. Host discovery, HTTPS/external access, backup scheduling, and data sharing with the other system are deferred. |
| D-040 | Installer and desktop-shell tooling | Partially approved 2026-12-11 | Installer tooling for Phase 8.9.1 host install. Items implemented per D-040 task: (1) Inno Setup host/client installer (dcms.iss) bundled VC++ redist and runs it /quiet /norestart before install-host.ps1, skip-if-already-installed; (2) Apache 2.4 + `mod_fcgid` + PHP 8.5 NTS with MySQL 8.4 as native Windows services (DCMSApache/DCMSMySQL); (3) installer script (install-host.ps1) fixed: Invoke-Native helper with `$ErrorActionPreference='Continue'`, `2>&1` stderr redirection prevents premature termination; (4) all native calls (mysqladmin, mysql, mysqld, httpd, sc.exe, netsh, msiexec, php) routed through Invoke-Native so stderr cannot terminate the pipeline; (5) password no longer passed on command line — MYSQL_PWD environment variable set before call, removed in finally; (6) idempotent reinstall: if C:\DCMS-Data\mysql exists, reuse stored secrets and skip initialization; stop and delete existing DCMSApache/DCMSMySQL services before reinstall, wait for full removal; (7) port-conflict detection: if 3306 or 8800 already LISTENING by a non-our process, fail with PID/process name (our processes identified by path under C:\DCMS, others reported as conflicts); (8) httpd.conf test: `httpd.exe -t -f C:\DCMS-Data\conf\httpd.conf` run and aborted on failure; (9) final verification: both services Running, 3306/8800 listening, HTTP health check returns ok; otherwise exit non-zero and write failing reason to install-host.log. Item 3 (Client window shell) remains open per original decision. code signing and ONP IT policy pending. Further items (VC++ redist requirement, full verification on clean/reinstall machines) verified as implemented but not yet test-evidenced. See the D-040 record below for full details. |
| D-041 | Single approval flow and return rules | Approved | Confirms the fixed five-step chain in D-033 and adds the owner's 2026-11-26 return rules: every return to the owner requires a comment, Returned and Rejected at MCC are the same outcome, a corrected document always restarts at step 2, no step may be skipped on the server, and every return comment stays in the history and is shown to the owner. Supplements D-033; does not supersede it. |
| D-042 | Registration and archiving at step 5 | Approved | Reserves `registered` for step 5. Code assignment becomes `code_assigned` with `code_assigned_at`/`code_assigned_by_user_id`; step 5 records `registered_at` and the registering KMT user. Rev/version label is assigned only at step 5, deliberately overriding `GUID-002` §VI.2.6. The owner-proposes/KMT-confirms effective-date handshake is dropped; KMT enters Date of Effectivity at registration (default registration date, editable), retention years, and confirms Next Review Date (default effectivity + 3 years, editable). On revision registration the prior released version becomes superseded, with an optional SF/SS remark and date. The Document Control Register row is built from stored data. Supersedes the step-5 date handshake and the pre-review Rev display in D-033. |
| D-043 | Registration and archiving open items | Partially resolved 2026-11-27 | Eleven of the thirteen items are now decided (D-044 to D-054): Annex 3 stays on paper and in the system; physical stamps, cabinet location, and the handover receipt are recorded in the system; e-signature is not required now (later a per-role setting); no retire/rescind and no delete path; the QMC role and `document.code.approve.high_risk` permission are retained unchanged and the high-risk code route is deferred (D-051); no immediate shredding or automatic deletion (SF/SS records the paper action); the retention period counts from the Date of Effectivity (D-052); Master Code Register and Document Control Register stay separate (D-019 stands); no email of any kind, in-app notifications only; registering a revision supersedes the prior version at registration, with the new version showing "Effective from <date>" when future-dated (D-053); and a user who owns a document may act on it at steps 2–4 when they hold the step permission, with a self-action flag on the audit event (D-054). Two items remain open and must not be built: external forms/exemption list (5) and DRRF form code/annex numbering (7). See the D-043 record below. |
| D-068 | Who directs a document to MCC | Deferred — current flow retained; committee/role later | Keep the current direct flow from KMT format review to MCC approval for now. Do not build a committee or routing role yet. A later decision will add the committee or role that can direct (send) a document to MCC. Open question for that later decision: does every document go to MCC, with the committee or role only choosing when it goes, or does it decide whether a document needs MCC approval at all? Possible shapes, not built: (i) a configurable routing action by an assignable role, placed after KMT format review; (ii) a separate committee step with its own members and decision rule; (iii) the current direct flow (selected for now). Constraint: any new role or committee is view-only plus return-with-comment; it never edits documents. The permission policy must deny by default for roles it does not know about. See the D-068 record below. |
| D-069 | Amend D-007: Host, optional editor, no VM/Linux/BIOS requirement | Approved; amends D-007 | The Host is a Windows machine (a PC or Windows Server); the in-browser editor is an optional module chosen at installation; DCMS works fully without it and never requires a VM, Linux, or BIOS changes. See the D-069 record below. |
| D-070 | Editor provider setting | Approved 2026-12-01 (record restored 2026-12-07) | Setting `document_preview.editor_provider` with values `none` (default), `onlyoffice`, `zetaoffice`; only `none` implemented; non-`none` and unknown values refuse all downloads; no warning logged; unknown not coerced to `none`. See record. |
| D-071 | Download fallback (amends the earlier no-download decision) | Approved; amends the earlier no-download decision (D-056/D-010 download clauses) | When the editor provider is `none`, the Process Owner may download only while the document is Drafting or Returned, with an "uncontrolled copy" notice, an audit entry, and re-upload through the save-edit service; nobody else can download. See the D-071 record below. |
| D-072 | LibreOffice preview module | Approved | DOCX and XLSX are previewed read-only by converting to PDF with LibreOffice on the Windows Host, fully offline, on demand into a temporary location that is deleted after serving; falls back to "Preview not available yet" if LibreOffice is missing or conversion fails. See the D-072 record below. |
| D-073 | Fonts and format fidelity | Approved; note conflict with the format-check specification below | Arial throughout; the automatic format check reads font family and size from the DOCX itself, never from the rendered preview. See the D-073 record below. |
| D-074 | Installer impact (record only) | Not stated in record (approved by Project owner, 2026-12-01) | LibreOffice is an optional add-on of about 500 MB to 1 GB; the editor provider is chosen at installation. Recorded only; Phase 8.9 was left untouched by that record. See the D-074 record below. |
| D-075 | Amend the locked Host Setup Config: admin and institution name (§3.4) | Approved 2026-12-07 | The installer and Host Setup Config ask nothing about the administrator. IT signs in as `dcms.admin` with the forced password change at first sign-in. The institution name is set only in the existing First-time institution setup screen, the single source. Amends `DCMS_Network_Install_Setup.md` §3.4 item 4; D-007 and D-034 to D-039 are otherwise unchanged. See the D-075 record below. |
| D-076 | Amend D-038: Host stays on, UPS/backup advice, Client unreachable message | Approved 2026-12-07 | The Host PC is assumed on for the whole working day with sleep disabled. The "Give this to IT" summary adds "The Host PC must stay on and must not sleep", plus a UPS and regular-backups recommendation. The Client shows a clear plain-words message when the Host cannot be reached. Amends D-038 and extends D-037. See the D-076 record below. |
| D-077 | Host Setup helper tool (language and framework) | Open | Deferred by the owner on 2026-12-07. Which language and framework builds the helper the installer runs after file copy for the dynamic Host Setup steps (connection list, IP ownership check, drive and free-space checks, firewall rule, power settings). Nothing chosen, nothing built. See the D-077 record below. |
| D-079 | Username-or-email sign-in and username rules | Approved 2026-12-09 | One sign-in field "Username or email": input containing "@" is looked up by email, otherwise by username, and both return the same reworded failure "The username, email or password is incorrect." Usernames are required for every user, 3-100 characters of letters, digits, dot, underscore or hyphen, no "@", unique, stored and looked up lowercase through one shared validator. `admin` is reserved for the default administrator. Sign-in is limited per normalized identifier + IP (5 per 60 s) and per IP (20 per 60 s). Email stays required and unique. Implements D-078. See the D-079 record below. |
| D-078 | Amend D-075: the default IT account `admin` with fixed initial password `1234` | Approved 2026-12-09 | The shipped default IT account is username `admin` with the fixed initial password `1234`, created once at first installation by the database seeder, and usable from any PC on the network. First sign-in forces a password change; the new password meets the normal rules and differs from the default. Reinstalling or updating, including reusing an existing `DCMS-Data` folder, never recreates the account or resets its password. The account stays permanent (the existing guard blocks deleting or disabling it) and failed sign-ins are rate-limited. The installer's final page and the "Give this to IT" summary tell IT to sign in and change the password immediately. Console recovery (`dcms:reset-admin-password`) stays available. Accepted risk: until the password is changed, anyone on the network who knows the default can sign in first and choose the new password; a Host-PC-only first sign-in rule is a possible later improvement. Also records that the production seed must run `ReferenceDataSeeder`, because a plain `migrate --seed` creates no sign-in account. Amends D-075; D-007 and D-034 to D-039 are unchanged. See the D-078 record below. |

## Decision recording template

- Decision ID:
- Question:
- Options considered:
- Approved decision:
- Reason:
- Impacted files/modules:
- Approved by:
- Date:
- Status: proposed / approved / superseded

## Recorded decisions

### D-041 — Single approval flow and return rules

- Decision ID: D-041
- Question: Which approval flow applies, and what happens when a step returns a document to its owner?
- Options considered: Keep the D-033 chain as implemented; or restate it with stricter return, resubmission, and history rules.
- Approved decision: The single fixed flow applies to every document type:
  1. **Owner: Creation / Revision** — create or revise, then submit.
  2. **Division Review** — Approved goes to step 3; Disapproved returns to step 1.
  3. **KMT Format Review** — Accepted goes to step 4; Corrections needed returns to step 1.
  4. **MCC Approval** — Approved goes to step 5; Returned or Rejected returns to step 1.
  5. **KMT Registration and Archiving** — registration and version assignment happen here only.
  Return rules:
  - Every return to the owner, from Division, KMT, or MCC, requires a comment. The action is blocked when the comment is empty.
  - “Rejected” and “Returned” at MCC are the same outcome: the document goes back to the owner and can be resubmitted. It is never closed.
  - After the owner corrects a returned document, it restarts at step 2 (Division Review), whoever returned it. There is no path from the owner directly to MCC or KMT format review.
  - The server refuses any status transition that skips a step.
  - All return comments remain in the document history with the actor, timestamp, step, pass, and comment text, and are shown to the owner on the returned document.
  - No Rev/version is shown or assigned during review; that remains a step-5 action under D-042.
- Reason: The project owner restated and locked the approval flow and return rules on 2026-11-26, replacing any conflicting earlier flow decision.
- Impacted files/modules: `specifications/SPEC.md`; `workflows/DOCUMENT_LIFECYCLE.md`; workflow service and controller; registry payload and return-reason UI; workflow decision history; notifications; PHPUnit and e2e tests; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved; supplements D-033 and does not supersede it

### D-042 — Registration and archiving at step 5

- Decision ID: D-042
- Question: What happens at KMT Registration and Archiving, when is the version label assigned, and what does “registered” mean?
- Options considered: Keep the current pre-review `registered` status and draft-time Rev label with the owner/KMT effective-date handshake; or reserve registration for step 5 and record all registration metadata there.
- Approved decision:
  - **Reserve “registered” for step 5.** Rename the code-assignment document status and timestamps: the document becomes `code_assigned` with `code_assigned_at` and `code_assigned_by_user_id`. Step 5 records `registered_at` and the registering KMT user separately.
  - **Assign Rev/version at step 5 only.** `revision_label` and `version_code` are written at registration; before that the version has no Rev label and the interface shows it as pending registration. This deliberately overrides `GUID-002` §VI.2.6, which issues an approved code containing “Rev 1.0” before the document is created.
  - **Drop the effective-date handshake.** The Process Owner no longer proposes an effective date and KMT no longer confirms one before release. KMT enters Date of Effectivity at registration, defaulting to the registration date and editable.
  - **Record retention and review dates.** KMT enters retention years and confirms Next Review Date, defaulting to Date of Effectivity + 3 years and editable.
  - **Supersede the prior release at registration.** Registering a revision marks the previously released version superseded. KMT may record the Annex 1 SF/SS remark and date on the superseded version.
  - **Preserve imported revision labels.** Migration-imported documents keep the source-supplied revision label as preserved evidence outside the approval flow. The Phase 4C backfill must not clear the stored `revision_label` of any imported document, and it clears no version label at all: a legacy in-flight version keeps the label already stored for it, while versions created after the change start with no label until registration. The interface shows a pending-registration label for any version that has not been registered.
  - **Build the register row from stored data.** The Document Control Register row (code and version, title, type, origination, date of effectivity, date registered, retention, remarks, KMT) is assembled from stored document, version, code-register, and registration records.
  - Registration is the step-5 release event. The `scheduled` status produced by the old handshake is no longer used; a future Date of Effectivity is recorded on the released version rather than creating a pre-release state.
- Reason: The project owner locked the step-5 model on 2026-11-26 and directed that Rev/version assignment, registration identity, effective date, retention, next review, and supersession all be recorded at registration.
- Impacted files/modules: `specifications/SPEC.md`; `workflows/DOCUMENT_LIFECYCLE.md`; `architecture/DATABASE_SCHEMA.md`; document/version models and migrations; code numbering service; lifecycle and workflow services; registry payload and registration form; Document Control Register report; notifications; PHPUnit and e2e tests; `reference/PLAN.md` Phase 4C.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved; supersedes the step-5 effective-date handshake and pre-review Rev display in D-033, and any earlier statement that `registered` means code assignment

### D-043 — Registration and archiving open items

- Decision ID: D-043
- Question: Which registration and archiving details remain unresolved and must not be built yet?
- Options considered: Resolve them now by inference; or log them for KMT/RMIC confirmation.
- Approved decision: Log the following as open. Do not resolve or build them.

| # | Open item | Existing reference | What remains unresolved | Confirmation needed from |
|---|---|---|---|---|
| 1 | Annex 3 distribution and retrieval | Annex 3; D-022; D-044 | **Decided (D-044):** kept on paper AND in the system. | Decided 2026-11-27 |
| 2 | Physical stamps and handover receipt | `GUID-001` definitions, §V.5.1.9, §V.5.3.3.1; Annex 2; D-022; D-045 | **Decided (D-045):** Blue (master), Purple (authorized), Red (superseded) stamps, cabinet location, and the handover receipt are recorded in the system. | Decided 2026-11-27 |
| 3 | Electronic signature | D-009; D-046 | **Decided (D-046):** not required now. Later becomes a per-role setting, so only roles that need it get the signature step. Deferred. | Decided 2026-11-27 (deferred) |
| 4 | Rescind without replacement | `GUID-001` §V.2 “Obsolete”; D-032 superseded by D-033; D-047 | **Decided (D-047):** no retire/rescind action. Registered documents stay in the database permanently; superseded versions stay as history. No delete path. | Decided 2026-11-27 |
| 5 | External forms and exemption list | `GUID-002` §III; `GUID-001` §V.5.1.4, §V.5.1.6–5.1.7 | How external codes are registered and how the exemption list is maintained | KMT / RMIC |
| 6 | High-risk code route | `GUID-002` §V.0.2, §VI.2.5; D-051 | **Decided (D-051):** the Quality Management Committee role and its `document.code.approve.high_risk` permission are retained unchanged in the seeder. The high-risk code approval route is not built now (deferred). Do not remove or rename the role. | Decided 2026-11-27 |
| 7 | DRRF form code and annex numbering | D-023 | `ONP-QMS-KMT-FORM-002` versus `ONP-QMS-FORM-001`, and the Annex 3/4 numbering mismatch | KMT / RMIC |
| 8 | Retention versus immediate shredding | `GUID-001` §V.5.3.4.1–5.3.4.2; D-011; D-048 | **Decided (D-048):** no immediate shredding and no automatic deletion of anything. The SF/SS remark only records what KMT did with the paper copy. | Decided 2026-11-27 |
| 9 | Start of the three-year period | `GUID-001` §V.5.3.4.1; D-011; D-052 | **Decided (D-052):** the retention period counts from the Date of Effectivity. The read-only Document Control Register row shows a "Retention until" date computed as effectivity date + retention years. Nothing is deleted or archived based on it. | Decided 2026-11-27 |
| 10 | Master Code Register versus Document Control Register | D-019; D-049 | **Decided (D-049):** keep the Master Code Register and the Document Control Register separate (D-019 stands). | Decided 2026-11-27 |
| 11 | Effective-date gap | D-042; D-053 | **Decided (D-053):** keep current behavior. Registering a revision supersedes the prior version at registration, and the new version shows "Effective from <date>" when future-dated. Every version's history shows `registered_at`, `effective_date`, and `superseded_at`, and the audit events for registration and supersession include them. | Decided 2026-11-27 |
| 12 | Email to Process Owner | `GUID-002` §VI.2.5; D-050 | **Decided (D-050):** no email of any kind, including the approved-code email in GUID-002 §VI.2.5. In-app notifications only. | Decided 2026-11-27 |
| 13 | Owner acting on their own document at steps 2–4 | D-041; D-054 | **Decided (D-054):** a user who owns a document may act on it at steps 2, 3, and 4 when they hold the permission for that step. The server no longer blocks the owner or version creator; the audit event for that decision carries a `self_action` flag and the history/return view labels it "self-review". An owner without the step permission still cannot act, and a different user's actions carry no flag. Wrong-step actions still return 422. | Decided 2026-11-27 |

- Reason: The project owner directed that these details be logged for KMT/RMIC confirmation rather than decided or built. On 2026-11-27 the owner decided items 1, 2, 3, 4, 6, 8, 9, 10, 11, 12, and 13 (D-044 to D-054); items 5 and 7 remain open.
- Impacted files/modules: `governance/OPEN_DECISIONS.md`; future `reference/PLAN.md` tasks; registration and distribution design.
- Approved by: Project owner (logging 2026-11-26; partial decisions 2026-11-27)
- Date: 2026-11-26 (logging); 2026-11-27 (partial decisions)
- Status: Partially resolved — 2 of 13 items remain open

### D-044 — Annex 3 distribution and retrieval: paper and system

- Decision ID: D-044
- Question: Does Annex 3 distribution/retrieval stay on paper only, or also become a system record? (D-043 item 1)
- Approved decision: Both. Annex 3 stays on paper AND in the system: copy type, number of copies issued, distribution and retrieval signatures are recorded in the system as well as on paper.
- Impacted files/modules: future Phase 4D.1; distribution and register views.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-045 — Physical stamps, master-copy cabinet, and handover receipt recorded in the system

- Decision ID: D-045
- Question: Are the Blue/Purple/Red stamps, cabinet location, and handover receipt recorded in the system? (D-043 item 2)
- Approved decision: Yes. Blue (master), Purple (authorized), and Red (superseded) stamps, the master-copy cabinet location, and the DRRF "returned document received by" handover receipt are recorded in the system.
- Impacted files/modules: future Phase 4D.2; registration and register views.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-046 — Electronic signature: not required now, later a per-role setting

- Decision ID: D-046
- Question: Is an electronic signature required for registration? (D-043 item 3; D-009)
- Approved decision: Not required now. The authenticated registration action is sufficient. Later, e-signature becomes a per-role setting, so only roles that need it get the signature step. Deferred.
- Impacted files/modules: future per-role setting; authentication and registration.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved (deferred)

### D-047 — No retire/rescind action; permanent retention

- Decision ID: D-047
- Question: How is a document retired when no newer version replaces it? (D-043 item 4)
- Approved decision: No retire or rescind action. Registered documents stay in the database permanently and superseded versions stay as history. Do not add any delete path.
- Impacted files/modules: lifecycle and data model; no delete path may be added.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-048 — No immediate shredding or automatic deletion; SF/SS records the paper action

- Decision ID: D-048
- Question: Immediate shredding versus retention of sensitive obsolete copies? (D-043 item 8; D-011)
- Approved decision: No immediate shredding and no automatic deletion of anything. The SF/SS remark only records what KMT did with the paper copy.
- Impacted files/modules: registration remarks; no deletion jobs.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-049 — Master Code Register and Document Control Register stay separate

- Decision ID: D-049
- Question: Do the two registers stay separate? (D-043 item 10; D-019)
- Approved decision: Yes. Keep the Master Code Register and the Document Control Register separate. D-019 stands.
- Impacted files/modules: code numbering and register views.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-050 — No email of any kind; in-app notifications only

- Decision ID: D-050
- Question: Email delivery to the Process Owner and the approved-code email? (D-043 item 12; GUID-002 §VI.2.5)
- Approved decision: No email of any kind, including the approved-code email in GUID-002 §VI.2.5. In-app notifications only.
- Impacted files/modules: notification service; no mail relay or email delivery.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-051 — High-risk code route deferred; QMC role retained

- Decision ID: D-051
- Question: Is the Quality Management Committee approval route for high-risk codes built now? (D-043 item 6; GUID-002 §V.0.2, §VI.2.5)
- Approved decision: The Quality Management Committee role and its `document.code.approve.high_risk` permission are retained unchanged in the seeder. The high-risk code approval route is not built now (deferred). Do not remove or rename the role.
- Impacted files/modules: `backend/database/seeders/OnpRolePermissionSeeder.php`; no route or workflow change.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved (deferred)

### D-052 — Retention period counts from the Date of Effectivity

- Decision ID: D-052
- Question: When does the retention period start? (D-043 item 9; GUID-001 §V.5.3.4.1; D-011)
- Approved decision: The retention period counts from the Date of Effectivity. The read-only Document Control Register row shows a "Retention until" date computed as effectivity date + retention years. Nothing is deleted or archived based on it.
- Impacted files/modules: `backend/app/Http/Controllers/DocumentRegistryController.php`; `frontend/src/DocumentRegistry.tsx`; `frontend/src/api.ts`.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-053 — Revision registration supersedes the prior version; all three dates recorded

- Decision ID: D-053
- Question: What happens to the effective-date gap when a revision is registered with a future Date of Effectivity? (D-043 item 11; D-042)
- Approved decision: Keep current behavior. Registering a revision supersedes the prior version at registration, and the new version shows "Effective from <date>" when future-dated. Every version's history shows `registered_at`, `effective_date`, and `superseded_at`, and the audit events for registration and supersession include them.
- Impacted files/modules: `backend/app/Services/DocumentLifecycleService.php`; `backend/app/Http/Controllers/DocumentRegistryController.php`; `frontend/src/DocumentRegistry.tsx`; `frontend/src/api.ts`.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-054 — Owner may act on their own document at steps 2–4 with self-review flag

- Decision ID: D-054
- Question: May a user who owns a document act on it at steps 2, 3, and 4 when they hold the permission for that step? (D-043 item 13; D-041; `specifications/SPEC.md`)
- Approved decision: Yes. A user who owns a document may act on it at steps 2, 3, and 4 when they hold the permission for that step. The server no longer blocks the document owner or version creator from acting; every other check remains (step permission with the right scope, document at that step, wrong-step actions return 422). When the actor is the document owner or the version creator, the audit event for that decision carries a `self_action` flag, and the history/return view labels it "self-review". An owner without the step permission still cannot act, and a different user's actions carry no flag.
- Impacted files/modules: `backend/app/Services/DocumentWorkflowService.php`; `backend/app/Http/Controllers/DocumentRegistryController.php`; `frontend/src/DocumentRegistry.tsx`; `frontend/src/api.ts`; tests.
- Approved by: Project owner
- Date: 2026-11-27
- Status: Approved

### D-034 — Installer roles and bundled components

- Decision ID: D-034
- Question: How is DCMS installed, and how is a PC's Host or Client role decided?
- Options considered: One installer that asks for Host or Client; two separate installers; manual component installation by IT.
- Approved decision: One installer asks **"What do you want to install: Host or Client?"**
  - **Host** installs the server components (DCMS application, MySQL database, web server, all bundled) and the DCMS window app. The server components run as a Windows service.
  - **Client** installs only the DCMS window app. It has no database or server components.
  - The role is fixed by what was installed; changing it means running the installer again.
  - The Host installer bundles PHP, MySQL, and the web server. IT installs one file and nothing else, and the installer asks nothing about the database location.
  - Program files and data are separate: updating or uninstalling the program never deletes the data folder.
- Reason: The project owner locked the installation model on 2026-11-26 in `DCMS_Network_Install_Setup.md`.
- Impacted files/modules: Installer and packaging; Windows service registration; program/data separation; `SETUP.md`; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-035 — Host network binding and port

- Decision ID: D-035
- Question: Which address and port does the Host listen on, and may DCMS change the PC's network settings?
- Options considered: Bind to every interface automatically; let IT choose an existing connection or type the reserved private IP; require a fixed port or allow IT to edit it.
- Approved decision: The Host Setup Config lists this PC's own connections (Ethernet or Wi-Fi) with type, IP address, and status. The person picks one or types the fixed private IP reserved by IT. Setup checks that the address belongs to this PC and refuses it otherwise, warns when the connection is Wi-Fi (Ethernet recommended) or the address is dynamic (fixed/reserved recommended), defaults the port to **8800**, allows IT to change it, rejects a port already in use, and suggests the next free port. This decides only the address DCMS listens on; DCMS never changes the PC's network settings.
- Reason: The project owner locked the Host network and port behavior on 2026-11-26.
- Impacted files/modules: Host Setup Config; server bind address and port configuration; firewall rule; installer validation.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-036 — Data folder, drive rules, and reuse

- Decision ID: D-036
- Question: Where is the live database kept, which drives are allowed, and what happens on reinstall?
- Options considered: Ask for a database path in the installer; choose one data location in Host Setup with fixed subfolders; allow any drive including network and USB.
- Approved decision: The Host Setup Config provides a **Browse** folder picker that can create a folder. Setup checks free space and write access; accepts only internal local drives; blocks network and removable/USB drives for the live database and explains why; and warns when the system drive is chosen while another internal drive exists. DCMS creates a `DCMS-Data` folder inside the chosen location with `database`, `documents`, and `backups` created automatically, and shows the final path. Documents and backups have no Browse button in setup. On reinstall, if an existing `DCMS-Data` folder is found, setup asks whether to reuse it instead of creating an empty one. Moving the database after install is an admin-only maintenance action: stop the service, move the data, confirm. Backup location and database location remain separate settings; backups default to the database drive until changed.
- Reason: The project owner locked the data-location rules on 2026-11-26.
- Impacted files/modules: Host Setup Config; private document storage path; backup path setting; installer upgrade/reinstall behavior; `SETUP.md`.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-037 — Client connection and host pinning

- Decision ID: D-037
- Question: How does a Client find and connect to the Host?
- Options considered: Automatic LAN discovery; manual host address and port with a connection test; a directory service.
- Approved decision: The Client connect screen takes the **host address and port** by manual entry only for this version. **Test connection** checks that the host is reachable, that DCMS answers, and that the versions are compatible, and explains any failure in plain words (for example, the PC is not on the same network as the host). Saving creates the shortcut and opens DCMS. The Client remembers exactly **one** DCMS host; changing it requires an admin, and the new address is tested before the old one is replaced. The Client holds no data.
- Reason: The project owner locked the client connection behavior on 2026-11-26; automatic discovery is deferred.
- Impacted files/modules: Client installer and connect screen; version handshake (`/api/health`); shortcut creation; host setting storage; admin change authorization.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-038 — Host permanence and firewall

- Decision ID: D-038
- Question: What does the Host do to remain reachable and survive a restart?
- Options considered: Rely on IT to configure Windows Firewall and startup; have setup apply a narrow private-network rule, auto-start, and power settings.
- Approved decision: The Host setup creates a firewall rule for the chosen port, **private network only**, on the Host only. It auto-starts the services with Windows and turns off sleep for the Host PC. On finish it runs a self-test, shows the address and port clients must use with a copy button, and shows a short **"Give this to IT"** summary (address, port, and what must be reachable). It also shows: "Backups are on the same drive as the database. Set another backup location in Admin Settings." The Host PC's own user opens DCMS through the same DCMS window app.
- Reason: The project owner locked the Host permanence and firewall behavior on 2026-11-26.
- Impacted files/modules: Host Setup Config; Windows Firewall rule; service startup; power settings; finish/self-test screen; Admin Settings.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-039 — LAN coexistence and session isolation

- Decision ID: D-039
- Question: How does DCMS coexist with the other system on the same institutional network and client PCs?
- Options considered: Share network configuration, sessions, or ports with the other system; keep DCMS isolated to its own window, cookie, and Host port.
- Approved decision: The institution has one existing network and DCMS joins it as is; no VLANs or department networks are handled. DCMS works side by side with the other system on the same client PCs, each in its own app window. DCMS uses a **unique session cookie name** so it cannot clash with the other system's login session, opens **no fixed local port** on client PCs, uses plain HTTP on the LAN for now, and never changes network settings, adds a VPN, or switches adapters. Firewall changes happen only on the Host. Deferred to a later version: automatic host discovery, HTTPS and access from outside the institution, backup schedule and destination, and sharing accounts or data with the other system.
- Reason: The project owner locked the network rules and deferred scope on 2026-11-26.
- Impacted files/modules: Session cookie configuration; client packaging; firewall scope; `SETUP.md`; `README.md`; deployment docs.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved

### D-033 — Single fixed five-step approval workflow

- Update 2026-11-26: D-041 confirms the chain and adds the return rules; D-042 supersedes the step-5 Process Owner effective-date proposal, KMT confirmation, and the pre-review Rev display. The fixed five-step order itself remains in force.

- Decision ID: D-033
- Question: Should ONP DCMS keep a configurable workflow engine, and which approval chain and rules apply?
- Options considered: Keep the configurable workflow engine with per-type routes and a same-account setting; or replace it with one fixed chain applying to every document type.
- Approved decision: One fixed five-step chain applies to every document type:
  1. **Owner: Creation / Revision** — the Process Owner submits the version (or resubmits after a return).
  2. **Division: Review** — the Division Head who owns the document's unit either forwards the version to KMT or returns it to the owner with a reason.
  3. **KMT: Format Review** — KMT accepts the submitted checks or returns the version for correction with a reason; a reason is required when warnings or manual findings are resolved.
  4. **MCC: Approval** — the Medical Center Chief records Approved, Returned, or Rejected. Returned and Rejected are separate decision values and both require a reason; both send the version back to its owner.
  5. **KMT: Registration and Archiving** — the Process Owner has proposed the effective date, KMT confirms it, and KMT releases. Release records the official version number as `<base code> Rev <revision label>` and marks the prior release superseded.
  Rules: approval is separate from release; a user who owns a document may decide it at steps 2–4 when they hold the step permission, and such a decision is flagged self_action in the audit event and labelled "self-review" in history; one account may not decide two of steps 2–4 in the same pass, while release is exempt; decisions are append-only; every return or rejection opens a new pass at step 2 on resubmission. QMR, Department Head, and Service Chief keep their roles and registry read access but have no workflow decision authority. The same KMT account may verify and release, so the same-KMT setting is removed. No per-type approval profile, workflow template, stage configuration, delegation, parallel stage, or quorum above one is retained. No withdrawal or obsolete action is added: releasing a newer version supersedes the earlier release, and any withdrawal flow requires a new decision.
- Reason: The project owner confirmed the five-step order and the diagram labels on 2026-11-25, rejected further configuration of the approval chain, confirmed the version number is recorded at release, kept the one-decision-per-account rule with release exempt, and left the register's Rev label unchanged.
- Impacted files/modules: `specifications/SPEC.md`; `workflows/WORKFLOW_ENGINE.md` (retired); workflow service, controller, registry payload, lifecycle service; workflow tables and `document_types.approval_flow_profile`; role-permission seeder; demo seeder and sample-document command; frontend review screen and document configuration; e2e and PHPUnit suites.
- Approved by: Project owner
- Date: 2026-11-25
- Status: Approved; supersedes D-003, D-004, D-017, D-029, and D-032

### D-029 — Type-specific approval flow and same-account KMT verification/release

- Decision ID: D-029
- Question: What approval sequence applies to manuals, procedures (SOPs), and guidelines, and may one KMT account verify and release the same document?
- Options considered: Preserve the source-defined routing for these types or adopt the proposed type-specific sequence; require separate KMT accounts or permit same-account verification/release under a setting.
- Approved decision: For manuals, procedures (SOPs), and ordinary guidelines selected through the explicit per-document-type route setting only, use Process Owner → KMT verification → review by the head of the division that owns the document (permission scoped to that document and division) → MCC approval → Process Owner proposes the effective date → KMT confirms the date → KMT release; QMR is excluded from this flow. Policies and specific-guideline templates retain their existing source-defined review chain. Internal and external forms and resolutions are outside this flow until D-017 resolves their routing. Same-account KMT verification and release is disallowed by default. A setting may enable it; when enabled, verification and release create separate audit events. Changes to this setting are logged with the actor and timestamp.
- Reason: The project owner approved this limited workflow and separation rule on 2026-11-16.
- Impacted files/modules: `reference/PLAN.md` Phase 4B; workflow templates and instances; workflow decision and lifecycle authorization; KMT verification/release permissions; configuration audit; API and UI; automated tests.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Superseded by D-033 (2026-11-25)

- Amendment (2026-11-16): The owner confirmed that Division Head review is assigned to the head of the division that owns the document, scoped to that document and division. After MCC approval, the Process Owner proposes the effective date and KMT confirms it before KMT release.

- Amendment (2026-11-16): The owner selected an explicit per-document-type route setting. Ordinary guidelines can use the D-029 chain while specific-guideline templates retain their source-defined chain.

### D-030 — Default title formatting setting

- Decision ID: D-030
- Question: What title size should be the default, and who may change it?
- Options considered: Retain the unresolved source difference or set an editable system default.
- Approved decision: Use 14 pt as the default title size. KMT may edit the setting; retain a version history of changes. This resolves the title-size part of D-023 only; other D-023 source issues remain open.
- Reason: The project owner approved this default and its edit/history controls on 2026-11-16.
- Impacted files/modules: `reference/PLAN.md` Phase 4B; formatting configuration and validation; KMT settings authorization and UI; audit/version history; automated tests.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

### D-031 — Submission validation and code extraction behavior

- Decision ID: D-031
- Question: How should submission code extraction, correction, validation, and scan handling work?
- Options considered: Reject unrecognized codes/files, allow submitters to update document content to match a KMT-assigned code with revalidation, or require KMT manual entry for scans.
- Approved decision: Retain D-010's accepted formats (PDF, DOCX, XLSX, JPEG, PNG), 50 MiB limit, and no-inline-preview setting. Extraction is local/offline and Phase 4B performs no OCR. Read the code from a PDF text layer, DOCX text, or XLSX cell text. JPEG/PNG files and scanned PDFs always require KMT manual code entry, recorded as manual. Only KMT enters or assigns codes. Submitters never choose or enter a code; they may update the document file to match a KMT-assigned code and resubmit, rerunning applicable checks for KMT verification. Automatic checks cover file type/readability, code format and approved-list validity, global uniqueness/conflicts, duplicates, and editable formatting rules. A formatting rule that cannot be evaluated must display “not checked, KMT to verify manually”, never pass. Do not silently alter source files.
- Reason: The project owner approved these validation and correction rules on 2026-11-16.
- Impacted files/modules: `reference/PLAN.md` Phase 4B; file intake and code extraction; validation services; KMT verification queue; submission UI/API; audit history; automated tests.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

- Amendment (2026-11-16): The owner confirmed extraction is local/offline with no OCR in Phase 4B. A PDF without extractable text is treated as scanned; scanned PDFs and JPEG/PNG always require KMT manual code entry. Formatting checks that cannot be evaluated must report “not checked, KMT to verify manually”, never “pass”.

- Amendment (2026-11-16): The owner confirmed that submitters never choose or enter codes. Only KMT enters or assigns codes; submitters may update the document to match the KMT-assigned code and resubmit.

### D-024 — Acknowledgment exemption authority and scope

- Decision ID: D-024
- Question: Who may exempt an acknowledgment, and at what scope?
- Options considered: KMT or recipient authority; one recipient or an entire target; require or omit a reason.
- Approved decision: An active KMT distribution assignee may exempt one recipient with a reason. An exemption applies only to that recipient's pending acknowledgment; bulk target exemptions are unavailable.
- Reason: The project owner directed that “KMT may exempt one recipient with a reason.”
- Impacted files/modules: Phase 5 distribution service, recipient status/audit, registry UI, API, tests, and `architecture/DATABASE_SCHEMA.md`.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

### D-025 — Operational records and disposition authority

- Decision ID: D-025
- Question: Which authority manages operational records and approves disposition requests?
- Options considered: KMT; RMIC/Records Officer with a separate approver; or configure roles and authorities first.
- Approved decision: KMT manages operational records and approves disposition. Applied retention periods remain unconfigured until D-011 is decided. Disposition records retain request, decision, and execution evidence; no automatic deletion occurs.
- Reason: The project owner directed that “KMT manages and approves disposition.”
- Impacted files/modules: Phase 7 record-management permissions, retention schedules, operational records, holds, disposition workflow, audit, and UI.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

### D-026 — ONP three-year retention proposal

- Decision ID: D-026
- Question: What retention schedule should be prepared for owner review from current ONP source evidence?
- Options considered: Apply one schedule to all records; use the ONP three-year wording only for its stated class; defer all schedule drafting.
- Approved decision: Prepare an inactive proposal for Master and Authorized controlled-document copies using the source's “3 years or until rescinded/revised” wording. Do not generalize to operational records. On 2026-11-16 the owner directed that the proposal remain inactive and be revised; no trigger is proposed. Digital/paper scope remains unresolved under D-022.
- Reason: The owner requested “Prepare ONP three-year proposal for review,” then directed “Keep inactive; revise the proposal.”
- Impacted files/modules: `governance/RETENTION_SCHEDULE_PROPOSAL.md`; retention configuration and Phase 7 disposition controls.
- Approved by: Project owner (proposal request)
- Date: 2026-11-16
- Status: Proposed; revised per owner direction

### D-027 — Backup schedule and destination deferral

- Decision ID: D-027
- Question: When should the production backup schedule and destination be selected?
- Options considered: Select during Phase 7 or defer to deployment planning.
- Approved decision: Defer schedule and destination to Phase 8 deployment planning. D-013 remains open for destination, cadence, RPO/RTO, and restore requirements.
- Reason: The owner directed “Defer schedule and destination to deployment.”
- Impacted files/modules: Backup configuration, monitoring, deployment and recovery documentation.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

### D-028 — Phase 7 reporting baseline

- Decision ID: D-028
- Question: Which initial Phase 7 reports and formats should be delivered now?
- Options considered: Select additional named reports and export formats or retain the current JSON summary/audit baseline.
- Approved decision: Keep the JSON summary and audit reports for now; defer additional report and export requirements under D-016.
- Reason: The owner directed “Keep JSON summary and audit reports for now.”
- Impacted files/modules: Reports API, Reports screen, and `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-11-16
- Status: Approved

### D-006 — Final technology stack

- Decision ID: D-006
- Question: Which backend, frontend, API, and database stack should DCMS use?
- Options considered: Candidate stack in `architecture/TECHNICAL_DECISIONS.md` and the additional TypeScript, Vite, and REST/JSON details in `specifications/PROPOSAL_BASELINE.md` section 14; MySQL or MariaDB.
- Approved decision: Laravel/PHP backend; React with TypeScript and Vite; Tailwind; authenticated REST/JSON API; MySQL database.
- Reason: The owner approved the candidate stack and selected MySQL.
- Impacted files/modules: `architecture/TECHNICAL_DECISIONS.md`; frontend; backend/API; database integration.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-007 — Server operating system and hardware

- Decision ID: D-007
- Question: Which operating system and server hardware should host the local DCMS installation?
- Options considered: Ubuntu Server on dedicated server hardware; a Windows host on an ordinary institutional PC with the DCMS installer providing the runtime.
- Approved decision: DCMS runs on a **Windows PC**, not a dedicated server. The Host installer bundles PHP, MySQL, and the web server, installs the application as a Windows service, and requires no separate Linux host or server purchase. The earlier Ubuntu Server 26.04.1 LTS and 8-core/32 GB/RAID hardware recommendation is withdrawn as a deployment baseline. Actual PC sizing, storage, and location are chosen with ONP IT under the data-location rules in D-036.
- Reason: The project owner locked the Windows PC installation model on 2026-11-26 in `DCMS_Network_Install_Setup.md`.
- Impacted files/modules: Deployment architecture, installer, service configuration, `governance/PHASE8_DEPLOYMENT_PROPOSAL.md`, backup planning.
- Approved by: Project owner
- Date: 2026-11-26
- Status: Approved; supersedes the 2026-11-12 Ubuntu planning assumption

### D-001 — First institution

- Decision ID: D-001
- Question: Which institution and facility type will this installation serve first?
- Options considered: The owner selected Ospital ng Palawan (ONP), a hospital identified by the source guidelines.
- Approved decision: ONP is the first and only institution for this installation.
- Reason: The owner confirmed “yes” to ONP as first institution and specified “this only for ONP.”
- Impacted files/modules: Institution configuration, deployment/tenancy assumptions, ONP reference data.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-002 — Initial size estimate

- Decision ID: D-002
- Question: What initial user and organizational-unit scale should be planned for?
- Options considered: Owner estimate; exact organizational-unit count not provided.
- Approved decision: Plan around approximately 100 users. Organizational-unit count remains open.
- Reason: The owner estimated “more or less 100.”
- Impacted files/modules: Capacity planning and initial configuration.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Partially approved

### D-003 — Approval governance source

- Decision ID: D-003
- Question: Which source governs ONP approval roles and authority?
- Options considered: Original ONP guidelines or a newly defined authority model.
- Approved decision: Follow only the original ONP guidelines. Do not introduce an AI-defined approval model. Conflicting or underspecified chains remain unresolved and are tracked under D-017 and the source issues in `reference/ONP_ORIGINAL_GUIDELINES.md`.
- Reason: The owner said, “we follow only the original guidelines.”
- Impacted files/modules: Approval governance, workflow templates, review and release configuration.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Superseded by D-033 (2026-11-25)

### D-005 — Installation tenancy

- Decision ID: D-005
- Question: Should an installation serve one institution or multiple institutions?
- Options considered: Single institution per installation or multi-tenant installation.
- Approved decision: One installation serves one institution: ONP only.
- Reason: The owner specified “one installation, one institution” and “this only for ONP.”
- Impacted files/modules: Deployment and institution configuration.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-008 — Offline authentication and roles

- Decision ID: D-008
- Question: What account model should work on the offline LAN, and how should access be recovered?
- Options considered: Local DCMS accounts; recovery method not yet specified.
- Approved decision: Use local DCMS accounts. The System Administrator role is distinct from user roles; administrators may modify system settings, manage user accounts, and reset user passwords. Users receive separate role-based permissions. A second individually named administrator can reset the primary administrator. If all administrators are locked out, recovery is performed through a documented server-side procedure requiring two authorized people; the reset is logged and the administrator must set a new password.
- Reason: The owner specified local accounts and separate roles, then approved this recovery recommendation.
- Impacted files/modules: Authentication, account administration, password recovery.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-018 — Phase roadmap

- Decision ID: D-018
- Question: Should the project follow the development pack's Phases 0–8 or the proposal's Phases 0–10?
- Options considered: Use the pack roadmap; use the proposal roadmap; include the work from both roadmaps.
- Approved decision: Use the development pack's Phases 0–8 as the controlling sequence and include every proposal Phase 0–10 deliverable, mapped into the corresponding pack phase.
- Reason: The owner approved the recommendation to use the existing pack sequence and incorporate all proposal work.
- Impacted files/modules: `reference/PLAN.md`; phase planning and acceptance criteria.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-019 — ONP document code structure and registers

- Decision ID: D-019
- Question: Which ONP document code structure and register arrangement should govern new code assignments?
- Options considered: Follow the structure table in section 6 or use conflicting examples; include or omit the unit component for unit-level documents; combine or separate the Master Code Register and Document Control Register.
- Approved decision: Follow the section 6 structure in `reference/ONP_ORIGINAL_GUIDELINES.md`: `ONP-[SER]-[SEC]-[DOC_TYPE]-[SEQ]`, with `-[UNI]` included for unit-level documents. Use the official code list and keep the Master Code Register separate from the Document Control Register.
- Reason: The owner said to follow the guidelines and to keep the registers separate.
- Impacted files/modules: Code configuration and generation; Master Code Register; Document Control Register.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-020 — Revision numbering

- Update 2026-11-26: D-042 moves assignment of the Major.Minor label from draft creation to step-5 registration. The scheme below is unchanged.

- Decision ID: D-020
- Question: Which revision numbering scheme should DCMS use?
- Options considered: Major.Minor numbering or Rev 0 / Rev 1 numbering.
- Approved decision: Use Major.Minor numbering. Start at 1.0; increment minor revisions by 0.1; increment major revisions by one and reset the minor component to .0 (for example, 1.1 to 2.0).
- Reason: The owner specified 1.0 for the first major version, 1.1 for the next minor revision, and 2.0 when a major revision is applied.
- Impacted files/modules: Document version labels, code display, revision history, and registry reports.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved

### D-021 — Code uniqueness and source-list handling

- Decision ID: D-021
- Question: What uniqueness scope and source-list handling should apply to ONP codes?
- Options considered: Global or per-service uniqueness; use only listed codes or add/correct entries; resolve repeated source entries before seeding.
- Approved decision: Enforce global uniqueness and use codes from the official list without adding unlisted codes. Preserve every repeated or conflicting source entry as source data, mark all affected code values conflicted, and block them from new code assignments until ONP issues a corrected official list. Do not choose a winning entry or create substitute codes.
- Reason: The owner specified global uniqueness, official-list-only codes, and approved blocking all conflicted codes.
- Impacted files/modules: Organization/code-list configuration, code generation, seed data, and duplicate validation.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved
### D-010 — Document file formats and limits

- Decision ID: D-010
- Question: Which file types, size limit, and preview behavior should DCMS support initially?
- Options considered: PDF, DOCX, XLSX, images, and other formats; different per-file limits; inline preview or download only.
- Approved decision: Accept PDF, DOCX, XLSX, JPEG, and PNG files up to 50 MiB each. Do not provide inline previews. Store files privately, retain SHA-256 integrity hashes, and authorize downloads by the user's institution or exact unit document-register scope.
- Reason: The project owner approved the proposed Task 3.4 baseline.
- Impacted files/modules: Versioned document storage, upload validation, file download authorization, and deployment PHP upload limits.
- Approved by: Project owner
- Date: 2026-11-12
- Status: Approved; partially superseded 2026-12-01 by D-056 and D-060 (preview/download portion only)

- Amendment (2026-12-01, D-056/D-060): the "Do not provide inline previews" and "authorize downloads" clauses are superseded. DCMS now previews documents inside the system (PDF now; DOCX pending the tooling decision in Prompt 3) and provides no download or export for any role. Formats (PDF, DOCX, XLSX, JPEG, PNG), the 50 MiB per-file limit, private storage, and SHA-256 hashing remain in force. The superseded clauses are retained as history.

### D-055 — Preview and edit inside DCMS

- Decision ID: D-055
- Question: Where is the official document file edited?
- Options considered: Allow download, external editing, and re-upload by reviewers; or require all editing inside DCMS.
- Approved decision: The file the Owner uploads is official only while it is inside DCMS. Any edit must also be made inside DCMS, in the browser. No editing outside the system.
- Reason: The Process Owner is responsible for creating and revising documents and for their content (ONP_ORIGINAL_GUIDELINES.md). Registered documents get no manual corrections, and every change goes through the revision process.
- Impacted files/modules: `specifications/SPEC.md`; `workflows/DOCUMENT_LIFECYCLE.md`; storage, preview, and edit services; audit log; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-056 — No document download

- Decision ID: D-056
- Question: May any role download or export a document file?
- Options considered: Allow Division Head/Reviewer download, edit, and re-upload until automatic checks pass (earlier rule); or prohibit download entirely.
- Approved decision: No role can download documents, because editing is done in the system. This replaces the earlier rule that let the Division Head download, edit, and re-upload until the automatic checks pass; that earlier rule is superseded (see D-010 amendment), not deleted. The file is served for preview only, inline, through an authorized route, with no download link in the UI; storage stays on the private disk. This is a policy and UI control, not DRM: a browser preview can still be screenshotted.
- Reason: Editing happens inside DCMS (D-055), so download is unnecessary and would bypass in-system controls. Amended by D-071 for the optional process-owner download fallback when the provider is `none`.
- Impacted files/modules: `architecture/DATABASE_SCHEMA.md`; version file routes and controllers; preview UI; `governance/OPEN_DECISIONS.md` (D-010 amendment).
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved; supersedes the download/edit/re-upload clause of the earlier rule (D-010 partially superseded)

### D-071 — Download fallback (amends the earlier no-download decision)

- Decision ID: D-071
- Question: When the in-browser editor is not installed, how does the Process Owner edit a document outside DCMS without breaking the no-download rule?
- Options considered: Close the no-download rule entirely; or allow a narrow Owner-only download fallback for Drafting/Returned documents with audit and re-upload.
- Approved decision: The earlier no-download decision is amended as follows. When the editor provider is `none`, the Process Owner may download the file only while the document is Drafting or Returned, to edit it. The UI shows an "uncontrolled copy" notice, the download is written to the audit log, and the file itself is not modified. The Owner then re-uploads it through the existing save-edit service. The file is official only once it is uploaded back into DCMS. Nobody else can ever download.
  - When an editor provider is active, no downloads at all, as already decided.
  - The Owner's edit-and-upload loop after each return (from Reviewer, KMT, or MCC) is the intended fallback flow.
- Reason: The owner's rule was that there is no download if the edit can be made inside the system; when the provider is `none`, the Owner must edit externally and re-upload through the save-edit service.
- Impacted files/modules: D-056; D-010; save-edit service; download route and audit; `reference/PLAN.md` step F.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved; amends the earlier no-download decision (D-056/D-010 download clauses)

### D-057 — Role rename: Division Head to Reviewer

- Decision ID: D-057
- Question: What is the role formerly called "Division Head" called?
- Options considered: Keep "Division Head"; rename to "Reviewer".
- Approved decision: The role "Division Head" is now called **Reviewer** everywhere in DCMS (UI labels, docs, specs). For database role keys and code identifiers, the required changes and their risk are reported first; migration happens only if it is safe and covered by tests (see Prompt 2).
- Reason: Owner decision to align terminology with the review responsibility; avoids implying division-management authority beyond review.
- Impacted files/modules: `specifications/SPEC.md`; `specifications/ROLES_AND_PERMISSIONS.md`; `workflows/DOCUMENT_LIFECYCLE.md`; UI labels and messages; role/permission seeders (identifier migration deferred).
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-058 — Who can edit

- Decision ID: D-058
- Question: Who may edit a document, and in which statuses?
- Options considered: Reviewer/KMT/MCC may edit; or only the Process Owner, and only while Drafting or Returned.
- Approved decision: Only the **Process Owner** can edit a document, and only while its status is Drafting or Returned. Reviewer, KMT, and MCC never edit. Editing is false for everyone else, and false after submission and after registration.
- Reason: The Process Owner is responsible for content; review roles comment and return only.
- Impacted files/modules: permission policy (`canEdit`); version edit routes; UI edit controls; `specifications/SPEC.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-059 — Lock on submission

- Decision ID: D-059
- Question: Can the Owner edit or withdraw a document after submitting it?
- Options considered: Allow the Owner to pull back or edit after submission; or lock on submission.
- Approved decision: Once the Owner submits, the Owner cannot edit or pull the document back. The Owner can edit again only after the Reviewer, KMT, or MCC returns it. A return reopens editing for the Owner only. After the Owner fixes a returned document it restarts at Reviewer review (existing single-flow rule, D-041).
- Reason: Submission transfers control to the review chain; returns are the only reopen path.
- Impacted files/modules: lifecycle status guards; workflow return handling; `specifications/SPEC.md`; `workflows/DOCUMENT_LIFECYCLE.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-060 — Who can view

- Decision ID: D-060
- Question: Who may preview a document?
- Options considered: All authenticated users; or only roles involved at the current stage.
- Approved decision: Preview is allowed for the roles involved at the current stage: the Owner, Reviewer, KMT, and MCC. After registration, authorized staff can view read-only. Reviewer, KMT, and MCC can comment and return with a comment. Assumption to confirm with the owner: the Owner can view their own document while it is in review.
- Reason: Preview follows the approval chain; registered documents become read-only reference material.
- Impacted files/modules: permission policy (`canView`, `canComment`, `canReturn`); preview route; UI; `specifications/SPEC.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved (assumption noted for owner confirmation)

### D-061 — Registered definition

- Decision ID: D-061
- Question: When is a document "registered", and what follows?
- Options considered: Code assignment counts as registration; or registration happens only at step 5.
- Approved decision: A document is "registered" only after MCC approves it and KMT registers the approved document (step 5). From registration it is read-only, and any change needs a new revision started by the Owner. Before registration it is a working document. (Consistent with D-042.)
- Reason: Registration is the step-5 release event; working documents remain editable under D-058/D-059.
- Impacted files/modules: `specifications/SPEC.md`; `workflows/DOCUMENT_LIFECYCLE.md`; status model.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-062 — Uncontrolled mark

- Decision ID: D-062
- Question: How is an unregistered document marked in preview?
- Options considered: No mark; or show "Uncontrolled, not for official use" until registration.
- Approved decision: Until KMT registers a document, the preview shows an "Uncontrolled, not for official use" mark. It is removed on registration.
- Reason: Prevents uncontrolled working copies being mistaken for official documents.
- Impacted files/modules: preview UI; registration flow; `specifications/SPEC.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-063 — Checks and versions on edit

- Decision ID: D-063
- Question: What happens to automatic checks and version numbers when an edit is saved during review?
- Options considered: Re-run checks on every save and allow version changes; or re-run checks only, with no version change.
- Approved decision: Every saved edit re-runs the automatic format, code, and duplicate checks. There is no version change during review. The version is assigned only when KMT registers the document (existing rule, D-042).
- Reason: Keeps review edits lightweight and avoids premature version labels.
- Impacted files/modules: save-edit service; check services; version model; `specifications/SPEC.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-064 — History and audit

- Decision ID: D-064
- Question: How are edits, views, and returns recorded?
- Options considered: Overwrite the file in place; or keep the original and store snapshots plus audit events.
- Approved decision: The original upload is kept untouched. Each saved edit is stored as an internal snapshot (document, user, time, file checksum, file path). Every view, edit, and return is written to the audit log.
- Reason: Preserves the original evidence and a full audit trail for registered-document control.
- Impacted files/modules: snapshot storage; audit log; save-edit service; `specifications/SPEC.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-065 — Server-side enforcement

- Decision ID: D-065
- Question: Is UI hiding sufficient to enforce the preview/edit rules?
- Options considered: Enforce only in the UI; or enforce on the server on every route.
- Approved decision: All of the above is enforced on the server on every route. Hiding buttons in the UI is not enough.
- Reason: Prevents bypass through direct API calls.
- Impacted files/modules: all preview/edit/download routes; permission policy; tests.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-066 — Controlled print (open)

- Decision ID: D-066
- Question: How does KMT print stamped Authorized Copies after registration, and do the blue/purple/red stamps become digital marks?
- Options considered: Not decided.
- Approved decision: Not decided. Open item. Related to D-022 (physical copy controls).
- Reason: Owner left this open; depends on the existing stamp decision.
- Impacted files/modules: future controlled-print feature; D-022.
- Approved by: (open)
- Date: 2026-12-01
- Status: Open

### D-067 — Editor tooling (open)

- Decision ID: D-067
- Question: Which in-browser editor is used for DOCX, how are DOCX previews produced, and does it run on the Windows PC Host?
- Options considered: Not decided; research in Prompt 3.
- Approved decision: No in-browser editor is integrated. The editor provider stays `none` permanently: DOCX/XLSX preview is by LibreOffice conversion (D-072), and editing is by the Process Owner downloading the file while Drafting/Returned, editing on the desktop, and re-uploading through the save-edit service (F.1/F.3). Editor integration and its callback tests (PLAN C.2/C.4) are closed as not applicable. Revisit only by a future decision that picks a native-Windows editor meeting the offline/all-in-one constraints.
- Reason: Owner decision 2026-12-10 after research (see update below). Collabora was rejected because it needs firmware virtualization + WSL2/Docker on target Hosts, which cannot be assumed; ONLYOFFICE officially requires Windows Server and its embedding licence tier is unresolved; browser-only JS editors carry unproven DOCX fidelity risk. The decided model (LibreOffice preview + download-edit-reupload) is already implemented, tested, offline, and bundles into the all-in-one installer with no extra runtime.
- Research update 2026-12-10 (owner chose to keep pursuing in-browser editing; all-in-one constraint: the DCMS installer must bundle the editor and its runtime with no downloads at the target unit):
  - LibreOffice preview is already solved separately (D-072, implemented): headless DOCX/XLSX-to-PDF conversion for reading. It is not in-browser editing (no session, no save callback).
  - Collabora CODE (LibreOffice-based online suite): free development edition (MPL; vendor states not recommended for production, supported builds are paid). Runs via Docker (`collabora/code`, 476.1 MB image verified downloadable as a single 499,237,376-byte tar on 2026-12-10 for offline bundling). On Windows Hosts it needs Docker via WSL2, which requires firmware virtualization enabled plus a one-time reboot; the development PC used for the POC has virtualization disabled in firmware (`Virtualization Enabled In Firmware: No`, Docker log `HCS_E_HYPERV_NOT_INSTALLED`), so a live Collabora session is not yet tested here.
  - WOPI host contract prototyped standalone on 2026-12-10 (throwaway PHP host, real ONP sample DOCX): CheckFileInfo returns edit rights for the Owner token and view-only for the Reviewer token; GetFile returns the stored bytes hash-identical; LOCK/UNLOCK succeed; PutFile from the Owner saves through the host (saved file verified to contain the edited marker, SHA-256 changed accordingly) and PutFile from the view-only token is refused (403). Production integration would implement these endpoints in Laravel in front of the existing save-edit service (checks, snapshot, audit).
  - ONLYOFFICE Docs Community: AGPL v3 free edition, recommended up to 20 users, DIY integration/support; Enterprise/Developer are commercial, Developer being the vendor's embedding-into-a-product path (licence applicability unverified). Official Windows installation exists with silent (`/SILENT`) and offline-prerequisites modes, but system requirements state 64-bit Windows Server 2016 or higher — Windows 10/11 Host PCs are officially unsupported.
  - ZetaOffice (value in the PLAN editor-provider setting): no verifiable product or official site found in 2026-12-10 research; treat as a placeholder name, not an option.
  - Browser-only JavaScript DOCX editors remain an untested alternative: they would bundle inside the frontend with no server runtime (best all-in-one fit) but carry DOCX round-trip fidelity risk for controlled templates; only a spike against a real ONP template can settle it.
  - Owner decision 2026-12-10: the Collabora/Docker route is not pursued. It requires firmware virtualization and WSL2 on the target Host, and target hospital PCs cannot be assumed to have virtualization enabled (the development PC itself has it disabled in firmware); the DCMS installer must work on a standard Windows 10/11 Host with no BIOS changes and no target downloads. Collabora could only return if a future target guarantees virtualization-enabled hosts.
- Impacted files/modules: future DOCX preview/edit feature; `reference/PLAN.md` step C.
- Approved by: Project owner
- Date: 2026-12-10
- Status: Approved

### D-072 — LibreOffice preview module

- Decision ID: D-072
- Question: How are DOCX and XLSX previewed when the editor provider is `none`?
- Options considered: Ship no preview at all; or add a read-only LibreOffice PDF preview on the Windows Host.
- Approved decision: DOCX and XLSX are previewed read-only by converting them to PDF with LibreOffice, installed on the Windows Host and working fully offline. Conversion happens on demand into a temporary location, not into record storage. The converted PDF is deleted immediately after it has been served to the browser, and a cleanup job removes any leftover temporary files after a short time. The converted PDF is never a record. The uploaded source file, its SHA-256, and its audit trail are never touched. The "Uncontrolled, not for official use" mark applies until registration, as before. The preview shows the fonts detected in the DOCX next to the document. If LibreOffice is not installed or conversion fails, the existing "Preview not available yet" response applies. Conversions run one at a time, with a timeout, macros off, a limited Windows account, and a cleaned temp folder.
- Reason: The owner chose option A in Prompt 4: a read-only LibreOffice PDF preview for DOCX/XLSX on the Windows Host.
- Impacted files/modules: DOCX/XLSX preview; temporary-file handling; audit; `reference/PLAN.md` step E.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-073 — Fonts and format fidelity

- Decision ID: D-073
- Question: Which fonts are required, and where does the automatic format check read font family and size?
- Options considered: Use the rendered preview as the format-truth source; or read fonts from the DOCX and treat preview differences as non-authoritative.
- Approved decision: The guidelines specify Arial throughout (codes Arial 10 Bold, body Arial 11, titles Arial 12 or 14; the title-size conflict is already D-023). The automatic format check must read font family and size from the DOCX itself (styles, runs, headers, footers, tables), never from the rendered preview. A font that is not installed on the Host only affects how the preview looks. LibreOffice and Word can lay out text slightly differently, so exact placement (header code box, footer code, table borders) in the preview is a good view, not a pixel-exact copy.
- Test noted: Record an open test to convert real ONP documents (one policy, one procedure, one form, one with tables) and compare them with Word. The owner does not have the exact files at hand yet.
- Reason: Format fidelity is judged from the source DOCX, not from the preview; the preview is a read-only good view.
- Impacted files/modules: format-check implementation; preview; `reference/PLAN.md` step E; open test item.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved; note conflict with the format-check specification below

### D-074 — Installer impact (record only)

- Decision ID: D-074
- Question: What is the installer impact of adding LibreOffice and choosing an editor provider?
- Options considered: Record the impact now; or let Phase 8.9 decide.
- Approved decision: LibreOffice is an optional add-on of about 500 MB to 1 GB. The editor provider is chosen at installation. This is recorded only here; Phase 8.9 stays untouched.
- Reason: The owner asked for a record only, not a change to Phase 8.9.
- Impacted files/modules: D-074 record; installer planning (Phase 8.9 unchanged).
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved

### D-068 — Who directs a document to MCC (deferred)

- Decision ID: D-068
- Question: Who directs a document to MCC, and what does that direction decide?
- Owner request: A committee or a user role should be able to direct (send) a document to MCC. How it is implemented is not yet decided.
- Question for the later decision: Does every document go to MCC, with this committee or role only choosing when it goes, or does it decide whether a document needs MCC approval at all?
- Options considered (not built):
  - (i) A configurable routing action by an assignable role, placed after KMT format review.
  - (ii) A separate committee step with its own members and decision rule.
  - (iii) Keep the current direct flow from KMT to MCC.
- Approved decision: Keep option (iii), the current direct flow from KMT format review to MCC approval, for now. Do not build a committee or routing role yet. The committee or role that directs documents to MCC will be added later by a separate decision.
- Constraint: Whichever shape is chosen later, any new role or committee is view-only plus return-with-comment. It never edits documents. The permission policy must deny by default for roles it does not know about.
- Reason: Owner decided on 2026-12-01 to retain the current flow for now and defer the committee/role to a later decision; build nothing for it now.
- Impacted files/modules: future routing/workflow decision; `specifications/SPEC.md`; `specifications/ROLES_AND_PERMISSIONS.md`; permission policy; `reference/PLAN.md`.
- Related decision: D-033 and D-041 fix the current five-step chain with MCC approval as step 4. Option (iii) keeps that chain. Options (i) and (ii) would amend or supersede it later and must not be built now.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Deferred — current flow retained; committee/role later

### D-069 — Amend D-007: Host, optional editor, no VM/Linux/BIOS requirement

- Decision ID: D-069
- Question: Does DCMS require a VM, Linux, or BIOS changes, and is the in-browser editor required?
- Options considered: Treat the in-browser editor as required on a special Host; or record it as an optional module on the approved Windows Host.
- Approved decision: The Host is a Windows machine (a PC or Windows Server). The in-browser editor is an OPTIONAL module chosen at installation. DCMS works fully without it. DCMS core never requires a VM, Linux, or BIOS changes. Amends D-007.
- Reason: The owner settled that DCMS must stay simple to deploy on an ordinary PC or on a server PC where virtualization, BIOS changes, or Linux cannot be assumed.
- Impacted files/modules: D-007 record; `specifications/SPEC.md`; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved; amends D-007

### D-070 — Editor provider setting

- Decision ID: D-070
- Question: What is the editor provider setting, what values does it take, and what happens for a value other than 'none' or an unknown value?
- Options considered: a single setting selecting the in-browser editor, with values 'none', 'onlyoffice', 'zetaoffice'.
- Approved decision: DCMS gets a setting `editor_provider` (config key `document_preview.editor_provider`, env `DOCUMENT_EDITOR_PROVIDER`) with allowed values `none` (default), `onlyoffice`, `zetaoffice`. Only `none` is implemented; no in-browser editor is built yet (D-067 stays OPEN). When the value is `none`, the Process Owner may download the document file while it is Drafting or Returned (D-071). When the value is `onlyoffice`, `zetaoffice`, or any value other than `none`, no download is exposed: `canDownloadForEdit` returns false for every user and status, so the download route returns 403. An unknown value is not coerced to `none` and is treated the same as a non-`none` value (refused); the implementation logs no warning. ONLYOFFICE's Windows installer officially requires Windows Server 2016 or higher and is not supported on Windows 10/11. All editor providers, when implemented, must save through the existing save-edit service (permissions, snapshot, re-run checks, audit). The setting does not change the save-edit rules in PLAN.md step C.2. Known gap: the config comment and Prompt 4 said a warning is logged for an invalid value; the implementation does not log one. Logging a warning is a possible later improvement.
- Reason: The owner settled the editor as an optional module chosen at installation (D-069); this record fixes the setting name, its values, and the fallback/refusal behaviour. Verified against the implementation in `backend/app/Services/DocumentPermissionPolicy.php`.
- Impacted files/modules: `backend/config/document_preview.php`; `backend/app/Services/DocumentPermissionPolicy.php`; `backend/app/Http/Controllers/DocumentFileDownloadController.php`; `reference/PLAN.md` step C.1 (cites D-070).
- Approved by: Project owner
- Date: 2026-12-01
- Status: Approved 2026-12-01 (record restored 2026-12-07)

### D-040 — Installer and desktop-shell tooling

- Decision ID: D-040
- Question: Which installer, Windows-service and web-server stack, client window shell, MySQL delivery method, and LibreOffice delivery method should Phase 8.9 use so the locked Host/Client model (D-034 to D-039) can be built?
- Options considered: Per item below. Every option is Windows-only; Linux and macOS are out of scope.
- Approved decision: **Partially approved.** Status is Partially approved (2026-12-07): the owner answered the delivery and licensing questions (see "Owner answers" below) and approved item 1 (Inno Setup) and item 2 (Apache 2.4 + `mod_fcgid` + PHP 8.5 NTS; MySQL 8.4 as a native Windows service; no WinSW/NSSM for the core stack) on 2026-12-07. Item 3 (Client window shell) stays Open pending the owner's Client-size answer; items 4 and 5 stand as recorded. Only the stage-1 Host runtime proof-of-concept scripts and config templates exist in `installer/poc/`; no installer, service installation, shell code, dependency, or committed binary exists.

#### Facts checked in the repository before proposing

- Stack: Laravel 13.17 (`backend/composer.json`), React 19 + TypeScript 7 + Vite 8 (`frontend/package.json`), MySQL 8.4 is the approved production engine (D-006).
- PHP constraint mismatch: `composer.json` declares `"php": "^8.3"` and `composer.lock` carries `platform.php = ^8.3`, but **16 locked packages require PHP `>=8.4.1`** (`symfony/clock`, `symfony/console`, `symfony/css-selector`, `symfony/error-handler`, `symfony/event-dispatcher`, and 11 others). The Host must therefore bundle **PHP 8.4.1 or newer**; the `^8.3` declaration is wrong and should be corrected separately. Proposal: bundle PHP **8.5.x** (security support to 2029-12-31) rather than 8.4 (security support to 2028-12-31).
- No tooling exists yet: no `.iss`, `.wxs`, `tauri.conf.json`, Electron main process, or installer folder anywhere in the repository. Phase 8.9 has only the in-repo groundwork recorded in 8.9.9 (`/api/health`, `dcms_session` cookie, `SETUP.md` Host/Client section).
- The built client is not served by the backend today: Vite writes `frontend/dist`, and Laravel has no route that serves it. Whatever web server is chosen must serve that folder and send `/api` to `backend/public/index.php` on one origin, because the client calls the API by relative path and the session cookie is same-origin.
- `QUEUE_CONNECTION=sync` and `CACHE_STORE=file` are the defaults, so no queue worker or scheduler daemon is required today; that matters for item 2 (no service wrapper is needed for the core stack).

#### Item 1 — Installer tool

| Option | Version checked | Strengths | Costs |
|---|---|---|---|
| **Inno Setup** | 7.1.1 (2026-10-28) | Free; source available; single text `.iss` script; custom wizard pages for Host/Client in Pascal Script; `/VERYSILENT` silent install and silent uninstall; `[UninstallDelete]` lets us guarantee `DCMS-Data` is never touched; code signing and timestamping built in; ~2 MB overhead | Pascal Script is a niche language; no native MSI, so no Group Policy / SMS deployment; commercial licence is requested, not required |
| WiX Toolset | v7.0.1 (2026-10-26) | Native MSI + Burn bootstrapper; best enterprise deployment story; precise component/upgrade rules; `msiexec /qn` | MS-RL source and, since v6, binary releases fall under the Open Source Maintenance Fee EULA for revenue-generating users; needs .NET SDK 8+ to build; most authoring effort of the three |
| NSIS | 3.13 | zlib licence; smallest overhead; `/S` silent | Custom pages are clunkier than Inno's; weaker built-in wizard framework; fewer worked examples for a Host/Client fork |

- **Recommendation: Inno Setup 7.**
- **Owner decision (2026-12-07): approved — Inno Setup (item 1).**
- Reason: one declarative text file an AI agent can read end to end, first-class custom pages for the Host/Client fork, explicit uninstall control (the one thing that must never go wrong), silent install for institutional rollout, and no licence fee or maintenance-fee obligation.
- Main risk: the installer will be unsigned at first, so Windows SmartScreen and UAC will warn IT on every PC. A code-signing certificate and timestamping are a separate owner cost; this cannot be fixed by tooling choice.
- Repository change: new `installer/` folder — `dcms.iss`, `assets/` (icons, licence texts), committed `config/` templates, and a gitignored `payload/` holding the built PHP, Apache, LibreOffice, backend release, frontend `dist`, and client installer. A version-pin plus SHA-256 checksum file is committed; binaries never are.
- Note for the owner: the live dynamic steps (enumerating the PC's connections, validating the chosen IP, free-space and drive-type checks, firewall, power settings) are not good fits for Inno's Pascal Script. The proposal assumes they are implemented by a small helper executable that the installer runs after file copy, and that helper's language is **not decided here** (see owner questions).

#### Item 2 — Windows service wrapper and web-server stack

| Option | How each part runs | Strengths | Costs |
|---|---|---|---|
| **Apache 2.4 (Apache Lounge x64) + `mod_fcgid` + PHP 8.5 NTS; MySQL 8.4 native service** | `httpd -k install` registers Apache as a service; `mysqld --install` registers MySQL; `mod_fcgid` supervises `php-cgi.exe` | No wrapper at all; both services are native and start with Windows; logs are plain files; `sc failure` gives restart-on-failure; single origin serves `frontend/dist` and proxies to Laravel | PHP+FastCGI on Windows is the least-travelled path in the stack; build pairing must be pinned and tested; Windows PHP has no FPM |
| IIS + PHP FastCGI + MySQL native service | IIS is the Windows `W3SVC` service; PHP registered as a FastCGI application | Microsoft-supported server, already on Windows, no third-party web-server binaries | Requires enabling the IIS Windows role (a system change beyond DCMS, and often locked down by institutional policy); configuration through `appcmd`/`applicationHost.config` is harder to version and verify |
| Nginx for Windows + `php-cgi` under a wrapper | Nginx as a service; `php-cgi` needs a supervisor | Small, simple config; nginx config is familiar | Windows nginx has documented limitations (single worker, no graceful reload parity); two processes to supervise; wrapper needed for `php-cgi` |

Wrapper comparison: **WinSW 2.14.2** (MIT, maintained, XML config, restart-on-failure, log rotation) is the wrapper to use if one is ever needed. **NSSM 2.24** is not maintained (last release 2014) and should not be chosen. Native `sc.exe`/`mysqld --install`/`httpd -k install` need no wrapper.

- **Recommendation: Apache 2.4 + `mod_fcgid` + PHP 8.5 NTS, MySQL 8.4 installed as a native service, and no WinSW/NSSM for the core stack.** WinSW is reserved for a future queue worker or scheduled job, not needed while `QUEUE_CONNECTION=sync`.
- **Owner decision (2026-12-07): approved — Apache 2.4 + `mod_fcgid` + PHP 8.5 NTS, MySQL 8.4 as a Windows service, no WinSW/NSSM for the core stack (item 2).**
- Reason: the smallest number of moving parts that still starts at boot, restarts on failure, writes readable logs, and can be updated file-by-file. It also gives the single origin the client needs without CORS.
- Main risk: PHP 8.5 + Apache 2.4 + `mod_fcgid` on Windows is not the configuration Laravel's docs exercise most; a pinned, smoke-tested combination and an explicit `php.ini`/`httpd.conf` in the repo are required, and FastCGI process-account permissions on `DCMS-Data` must be solved before installation can be called done.
- Repository change: committed text templates `installer/config/httpd.conf`, `php.ini`, and `my.ini`; `installer/payload/{apache,php}` for the built binaries (ignored); no service scripts are written until approval.

#### Item 3 — Client window shell

| Option | Size / runtime | Window, storage, host setting | Strengths | Costs |
|---|---|---|---|---|
| **Electron** | ~120–180 MB installed; bundles Chromium | Own `BrowserWindow`; `session.fromPartition('persist:dcms')` isolates storage per app; loads `http://host:8800` directly, no local server or port | No runtime prerequisite at all, which matters on an offline LAN where Edge/WebView2 may be absent or policy-managed; TypeScript only, matching the repo; excellent packaging docs (`electron-builder`) incl. silent NSIS install and signing | Large per-client footprint; Chromium security fixes arrive only when DCMS ships a new client build |
| Tauri 2 | ~5–10 MB installer; uses system WebView2 | Own window; app data directory per app; loads the host URL | Small; WebView2 is preinstalled on Windows 11 and on eligible Windows 10 | WebView2 can be missing (clean/older Windows 10, LTSC), and the offline Evergreen standalone adds ~150 MB anyway; needs a Rust + MSVC toolchain that the repo does not have |
| WebView2 shell (C# WinForms, .NET Framework 4.8) | ~2–5 MB; uses system WebView2 | Own window; explicit `UserDataFolder`; URL from config | Smallest and no extra runtime beyond WebView2 and .NET Framework 4.8 (built into Windows 10/11) | Introduces C#/.NET to a repository that has none; WebView2 still may be missing |

- **Recommendation: Electron.**
- **Owner decision (2026-12-07): still open.** Item 3 is not approved; the owner is deciding between Electron and a smaller option and asked for the Client download size (Electron is roughly 100 MB per Client). The recommendation stands as Proposed until that answer is recorded.
- Reason: it removes the WebView2 prerequisite entirely (a real concern on an institutional LAN with no internet), keeps the client in the same language and toolchain as `frontend/`, and makes "test the connection, then save one host" a normal app screen rather than an installer trick.
- Main risk: installer size and the fact that an outdated bundled Chromium only gets fixed by a new DCMS release. Mitigation: rebuild the client every release and keep it loading only the trusted Host origin, with Node integration off and a narrow preload bridge.
- Repository change: new `desktop/` workspace (`package.json`, `src/main.ts`, `src/preload.ts`, `src/connect/` for the host/port test screen, `build/` icons and signing config). Host and port are stored in `%APPDATA%\DCMS\client-config.json`; no document data, no local port, no network changes.

#### Item 4 — MySQL bundling

| Option | What ships to ONP | Licensing position |
|---|---|---|
| Bundle MySQL 8.4 Community inside the DCMS installer | MySQL binaries are redistributed by the project | **GPLv2.** Shipping the binaries is distribution, so GPL reaches the combined work unless DCMS itself is GPL-compatible or an Oracle commercial/OEM licence is bought. The Universal FOSS Exception covers MySQL client libraries used by FOSS applications; DCMS is not stated to be FOSS. |
| **Require the official MySQL 8.4 LTS package (installed by IT, or the installer runs an IT-supplied official MSI silently)** | No MySQL binaries in the DCMS installer | No distribution of MySQL by the project; ONP obtains MySQL from Oracle. Licensing question disappears. |
| Bundle a MySQL-compatible fork (MariaDB) | Fork binaries redistributed | Also GPLv2, same distribution problem, and it changes the approved engine (D-006). Not recommended. |

- **Proposal at the time: do not redistribute MySQL** (the Host installer would require the official Oracle MySQL 8.4 LTS package). **This was not adopted.** It also conflicted with D-034 ("bundles MySQL … IT installs one file and nothing else"), which is why the point stopped there on 2026-12-07.
- **Owner decision (2026-12-07): MySQL stays bundled in the Host installer, and D-034 is unchanged.** The owner accepted the licensing consequence, with these requirements:
  - The DCMS source stays private.
  - The installer ships MySQL's GPL license text and a source offer, so the MySQL source the bundled binaries were built from is available.
  - MySQL runs as a separate program, in its own Windows service and its own data folder; DCMS only connects to it and links nothing of MySQL into DCMS's own binaries.
  - A lawyer must check this once before release. This is recorded, not resolved: GPLv2 distribution of the server binaries and the Universal FOSS Exception (client libraries in FOSS applications only) still apply, and the review may change the plan.
- Main risk: an unfavourable legal review arriving after the installer is built. The separate-program boundary and the shipped notices keep the fallback (IT installs the official Oracle package instead) a one-step change if the review requires it.
- Repository change: MySQL binaries in the ignored `installer/payload/mysql`; `installer/config/my.ini`; a committed MySQL licence text and source-offer document under `installer/assets/`; build task 8.9.8.

#### Item 5 — LibreOffice preview dependency (D-072, D-073, D-074)

| Option | Behaviour | Licensing position |
|---|---|---|
| **Bundle the official LibreOffice MSI as an optional Host component (selected by default)** | Installed silently with `msiexec /qn` when the component is ticked; skipped if `soffice.exe` is already present; path written as `DOCUMENT_PREVIEW_LIBREOFFICE_PATH` | **MPL 2.0.** Redistribution inside an installer is allowed; it does not make DCMS open source; keep LibreOffice's licence notices and make its source available as MPL requires. No fee. |
| Require it as an IT prerequisite | Installer only checks `soffice.exe` and warns | No redistribution; same MPL result if ONP installs it themselves |
| Download and install during setup | Impossible offline; rejected | n/a |

- **Proposal at the time: bundle the official LibreOffice MSI as an optional Host component, ticked by default.**
- **Owner decision (2026-12-07): bundle it in the Host installer and install it by default, Host only.** Clients never get LibreOffice. Keep the check that skips the install when `soffice.exe` already exists, and keep the D-072 fallback when it is missing or conversion fails. The editor module (ONLYOFFICE or another) stays outside the installer. The Host installer grows to roughly 1 GB.
- Reason: D-072 requires a fully offline preview and D-074 already budgets 500 MB–1 GB; bundling is the only delivery that works with no internet and no extra IT step, and MPL 2.0 imposes no obligation on DCMS's own licence.
- Main risk: installer size grows to roughly 1 GB, so the offline media and install time grow with it; LibreOffice upgrades then mean a new DCMS release rather than a Microsoft-Store-style update. Headless conversion must still run one at a time under a limited account with its own profile folder (PLAN step E.5).
- Repository change: LibreOffice MSI in the ignored `payload/`; a Host-only component in `dcms.iss` that installs by default and is skipped when `soffice.exe` is present; `DOCUMENT_PREVIEW_LIBREOFFICE_PATH` written into the Host `.env`; the editor module (ONLYOFFICE or other) stays outside the installer, per D-074 and PLAN step C.

#### Owner answers (recorded 2026-12-07)

Recorded exactly as given by the project owner. These answers, plus the 2026-12-07 approval of items 1 and 2, set the status of D-040 to **Partially approved**.

1. **MySQL:** stays bundled in the Host installer. D-034 is unchanged. The DCMS source stays private. Add a requirement that the installer ships MySQL's GPL license text and a source offer, and that MySQL runs as a separate program that DCMS only connects to. Note that a lawyer should check this once before release.
2. **Host PC:** assumed always on during working hours, sleep disabled. Add to the "Give this to IT" summary: "The Host PC must stay on and must not sleep." Add a clear plain-words message on the Client when the Host is unreachable. Recommend a UPS and regular backups in the IT summary.
3. **First admin:** the installer asks nothing about the admin. IT signs in as `dcms.admin` (forced password change at first sign-in).
4. **Institution name:** set in the existing First-time institution setup screen, the single source. The installer does not ask for it.
5. **PHP:** bundle PHP 8.5.x in the Host installer. Fix `backend/composer.json` from `^8.3` to `^8.4.1` as a separate small task (8.9.10), not part of this documentation task.
6. **LibreOffice:** bundled in the Host installer and installed by default, Host only. Clients never get it. Keep the check that skips the install if `soffice.exe` already exists, and keep the D-072 fallback if it is missing. The editor module (ONLYOFFICE or other) stays outside the installer. Note the Host installer size grows to roughly 1 GB.
7. **Host Setup helper tool** (PowerShell/WinForms, .NET, or other): not decided now. It has its own decision number, D-077.

Decided by these answers: MySQL delivery (item 4) and its licence-notice requirement; PHP 8.5.x bundling; LibreOffice bundling and default install on the Host only; the admin and institution-name handling (D-075); Host availability wording, UPS/backup advice, and the Client unreachable message (D-076).

Approved on 2026-12-07 after these answers: item 1, Inno Setup; item 2, Apache 2.4 (Apache Lounge) + `mod_fcgid` + PHP 8.5 NTS, MySQL 8.4 as a Windows service, no WinSW/NSSM for the core stack.

Left open by these answers: item 3, the Client window shell, Electron versus a smaller option, pending the owner's answer on Client download size (Electron is roughly 100 MB per Client); code signing (certificate availability, whether unsigned is acceptable); ONP IT policy on services, firewall rules, and disabling sleep (test on the owner's two test desktops first, then confirm with ONP IT); the Host Setup helper tool (D-077, Open); and the document editor module for in-system editing, which stays outside the installer.

#### Overlap flagged in the proposal: installer-created admin versus the shipped default administrator (resolved by D-075)

This was flagged, not decided, in the proposal, and the owner resolved it on 2026-12-07 (see D-075). The analysis is kept as the record of why. The locked spec (`DCMS_Network_Install_Setup.md` §3.4) has the Host Setup Config create the **first admin account and institution name**. The application now seeds a **permanent default administrator** instead: `DefaultAdministratorSeeder` creates username `dcms.admin` / `admin@dcms.local` with `is_default_admin = 1`, a generated temporary password shown once, and `must_change_password = true`; `dcms:reset-admin-password` rotates it from the server console; `ReferenceDataSeeder` runs the seeder; the app also has a **First-time institution setup** screen after first sign-in.

If both flows are built as written, install creates an administrator the app never uses, or the app creates a second administrator with a password nobody sees. The installer flow must pick one of these, and only the owner can:

1. **Installer collects the admin email/name and passes them to the seeder** (`DCMS_ADMIN_USERNAME`, `DCMS_ADMIN_EMAIL`, `DCMS_ADMIN_INITIAL_PASSWORD`), so there is exactly one default administrator and the forced password change still happens; or
2. **Installer collects nothing about accounts**; IT completes the Host setup and then signs in as `dcms.admin` with the password printed during installation, changing it at first sign-in; or
3. **Installer creates a normal system administrator** and the default administrator is disabled, which contradicts the current default-admin design and needs a separate decision.

Institution name has the same shape: the app's Institution setup screen already collects it, and there is one ONP institution (D-001, D-005). Duplicating it in the installer risks two sources of truth.

**Recorded resolution (D-075):** option 2. The installer and Host Setup Config ask nothing about the administrator or the institution name. IT signs in as `dcms.admin` with the forced password change at first sign-in, and the First-time institution setup screen stays the single source for the institution name.

#### Still open

D-040 is **Partially approved** as of 2026-12-07. Approved on 2026-12-07: item 1, Inno Setup; item 2, Apache 2.4 (Apache Lounge) + `mod_fcgid` + PHP 8.5 NTS with MySQL 8.4 as a native Windows service and no WinSW/NSSM for the core stack. Also decided: MySQL bundled inside the Host installer with GPL notices and a source offer (D-034 unchanged); no admin or institution-name question in the installer (D-075); Host availability wording, UPS/backup advice, and the Client unreachable message (D-076); PHP 8.5.x bundled; LibreOffice bundled and installed by default on the Host only.

Still open:
- Item 3, the Client window shell: Electron versus a smaller option, pending the owner's answer on Client download size (Electron is roughly 100 MB per Client).
- Code signing: whether a certificate is available, and whether an unsigned installer is acceptable.
- ONP IT policy on services, firewall rules, and disabling sleep: test first on the owner's two test desktops, then confirm with ONP IT.
- The Host Setup helper tool's language and framework: D-077 (Open).
- The document editor module for in-system editing. Until one is chosen, the Owner edits by download, Word on their own PC, and re-uploads (the D-071 fallback).

- Impacted files/modules: `installer/` (new), `desktop/` (new), `SETUP.md`, `README.md`, `DCMS_Network_Install_Setup.md` (§3.4 item 4 and §3.6/§4.2 wording, amended by D-075 and D-076 but not yet corrected in that file), `reference/PLAN.md` Phase 8.9 (updated by this task), `backend/composer.json` (PHP constraint correction, task 8.9.10).
- Approved by: partially — project owner recorded answers to items 1-7 on 2026-12-07 and approved items 1 and 2 on 2026-12-07; item 3 (Client window shell) is not approved
- Date: 2026-12-07
- Status: Partially approved (2026-12-07) — items 1-2 approved; item 3 open; items 4-5 as recorded

### D-075 — Amend the locked Host Setup Config: no admin or institution name in the installer

- Decision ID: D-075
- Question: Does the Host installer (or the Host Setup Config it runs) create the first administrator account and set the institution name?
- Options considered:
  - (i) Installer collects the admin username/email/password and the institution name, and passes them to the seeder.
  - (ii) Installer asks nothing about accounts; IT signs in as the shipped default administrator and changes the password at first sign-in.
  - (iii) Installer creates a normal system administrator and the shipped default administrator is disabled.
- Approved decision:
  - **First admin:** the installer and the Host Setup Config ask nothing about the administrator. IT signs in as `dcms.admin` with the password produced by `DefaultAdministratorSeeder` (or rotated with `dcms:reset-admin-password`), and the forced password change at first sign-in stands (`must_change_password = true`).
  - **Institution name:** set only in the existing First-time institution setup screen, which is the single source. The installer does not ask for it.
- Amends: `DCMS_Network_Install_Setup.md` §3.4 item 4 ("First admin account and institution name"), locked 2026-11-26 and recorded with D-034 to D-039. No single decision of that group owns §3.4 item 4, so this amendment cites the section itself plus D-034's installer scope. D-007 and D-034 to D-039 are not edited and otherwise stand.
- Reason: Owner answers 3 and 4 on 2026-12-07. One source of truth per setting, and the application already implements both flows: the default administrator seeder and the First-time institution setup screen.
- Impacted files/modules (nothing changed by this documentation task): `reference/PLAN.md` 8.9.4 (edited in this task); `DCMS_Network_Install_Setup.md` §3.4 still carries the old wording and needs a separate documentation correction; `backend/database/seeders/DefaultAdministratorSeeder.php`, `ResetAdminPassword` command, and the First-time institution setup screen describe the behaviour that now applies.
- Approved by: Project owner
- Date: 2026-12-07
- Status: Approved; amends `DCMS_Network_Install_Setup.md` §3.4
- Implementation note (2026-12-09): see D-078 (default IT account username and fixed initial password) and D-079 (username-or-email sign-in). The text above is kept as recorded.

### D-076 — Amend D-038: Host stays on, UPS and backup advice, Client unreachable message

- Decision ID: D-076
- Question: What does the installer assume and tell IT about Host availability, and what does the Client show when the Host cannot be reached?
- Options considered: Leave availability to the IT summary as written in D-038; or record the availability assumption and add explicit IT-summary wording plus a Client-side message.
- Approved decision:
  - The Host PC is assumed to be on for the whole working day, and sleep stays disabled (D-038 already required disabling sleep; this records the availability assumption behind it).
  - The "Give this to IT" summary adds, in plain words: "The Host PC must stay on and must not sleep."
  - The same summary recommends a UPS and regular backups.
  - The Client shows a clear plain-words message when the Host cannot be reached, separate from a wrong-address or version-mismatch failure (this extends the plain-word failure explanations already required by D-037).
- Amends: D-038. Extends: D-037. D-007 and the rest of D-034 to D-039 are unchanged.
- Reason: Owner answer 2 on 2026-12-07. On an offline LAN with one Host, a sleeping or switched-off Host looks like a broken system to every Client, so IT must be told plainly and the Client must say so plainly rather than showing a generic error.
- Impacted files/modules (nothing built): installer "Give this to IT" summary text; Client connect/reachability screen; `reference/PLAN.md` 8.9.4 and 8.9.5; `DCMS_Network_Install_Setup.md` §3.6 and §4.2 still carry the old wording and need a separate documentation correction.
- Approved by: Project owner
- Date: 2026-12-07
- Status: Approved; amends D-038

### D-077 — Host Setup helper tool (language and framework)

- Decision ID: D-077
- Question: Which language and framework builds the Host Setup helper that the installer runs after file copy, for the steps that are not good fits for an installer script (listing the PC's connections, checking the chosen address belongs to the PC, drive-type and free-space checks, the private-network firewall rule, power settings)?
- Options considered (nothing built, nothing chosen):
  - PowerShell + WinForms — present on every supported Windows install, no build toolchain, embeds in the installer as a script plus assembly.
  - PowerShell + WPF — same availability, richer layout, more XAML to maintain.
  - C#/.NET WinForms or WPF — a compiled helper, self-contained publish (larger payload), consistent with a signed binary.
  - No helper: keep the logic in Inno Setup's Pascal Script — avoids a second language but has no practical network-interface or firewall APIs.
- Approved decision: **None. Not decided.** Owner deferred it on 2026-12-07 (D-040 owner answer 7). Status Open.
- Constraints for whichever option is chosen: fully offline with no module or runtime download at install time; signed with the same certificate as the installer; never changes the PC's Windows network settings; every check re-runnable by hand after install.
- Reason: The owner asked for it to be tracked as its own decision instead of being assumed inside D-040.
- Impacted files/modules (nothing built): `installer/` (new folder, does not exist); `reference/PLAN.md` 8.9.2 and 8.9.4.
- Approved by: (pending — deferred by the project owner)
- Date: 2026-12-07
- Status: Open

### D-078 — Amend D-075: the default IT account `admin` with fixed initial password `1234`

- Decision ID: D-078
- Question: What exactly is the shipped default IT account — its username, initial password, creation and lifetime rules, and what the installer tells IT about it?
- Options considered:
  - (i) Keep D-075 as recorded: username `dcms.admin`, and a temporary password generated by `DefaultAdministratorSeeder` and shown once at seeding time.
  - (ii) A fixed, documented default: username `admin` with the fixed initial password `1234`, force a password change at first sign-in, and tell IT to change it immediately.
- Approved decision: option (ii), with these rules:
  - **The account.** The default IT account is username `admin` with the fixed initial password `1234`, created once at first installation by the database seeder. It can sign in from any PC on the network.
  - **First sign-in.** Signing in with the default password forces a password change before anything else. The new password must meet the normal password rules and must differ from the default.
  - **Created once only.** Reinstalling or updating, including reusing an existing `DCMS-Data` folder, must never recreate the account or reset its password.
  - **Permanence and abuse control.** The account stays permanent — the existing guard (`AdministratorAccountGuard`) prevents deleting or disabling it — and failed sign-ins are rate-limited.
  - **Install-time instructions.** The installer's final page and the "Give this to IT" summary tell IT to sign in and change the password immediately after installing.
  - **Recovery.** Console recovery stays available: `dcms:reset-admin-password` from the server console.
  - **Seed requirement.** The production seed must run `ReferenceDataSeeder`. A plain `migrate --seed` creates no sign-in account at all (`DatabaseSeeder` seeds only the disposable local/testing demo user).
- Known risk (accepted by the owner): until the password is changed, anyone on the network who knows the default password can sign in first and choose the new password. A Host-PC-only first sign-in rule is a possible later improvement and is not built.
- Amends: D-075 (username `dcms.admin` and a generated temporary password become username `admin` with the fixed initial password `1234`). The rest of D-075 stands: the installer and Host Setup Config still ask nothing about the administrator, and the institution name still comes only from the First-time institution setup screen. D-007 and D-034 to D-039 are not edited and otherwise stand.
- Reason: Owner decision on 2026-12-09. One documented default that IT can be told in writing in the installer, instead of a one-time generated value that may be lost between seeding and handover; the forced change, the permanent account, rate limiting, and console recovery keep the exposure bounded.
- Impacted files/modules (nothing changed by this documentation task): `backend/database/seeders/DefaultAdministratorSeeder.php` (`DEFAULT_USERNAME` and the fixed initial password), tests for the seeder and sign-in (`backend/tests/Feature/DefaultAdministratorTest.php`), `reference/PLAN.md` 8.9.4 and the new 8.9.11, and the future installer final page and "Give this to IT" summary. Known repository contradictions are listed in the PLAN.md 8.9.11 note.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved; amends D-075

### D-079 — Username-or-email sign-in and username rules

- Decision ID: D-079
- Question: How do users sign in when the default account is a plain word (`admin`) rather than an email address, and what are the username rules?
- Options considered:
  - (i) Keep email-only sign-in and make the default account's email the credential (`admin@dcms.local`), leaving usernames a display label.
  - (ii) One sign-in field that accepts either a username or an email address, with required, lowercased, unique usernames and `admin` reserved for the default administrator.
- Approved decision: option (ii).
  - **Sign-in field.** One field labeled "Username or email". Input containing "@" is looked up by email; anything else is looked up by username. The same failure is returned for an unknown account and a wrong password, reworded to "The username, email or password is incorrect." The API accepts `login` and keeps `email` as a temporary alias.
  - **Username rules.** Required for every user; 3 to 100 characters; letters, digits, dot, underscore or hyphen; no "@"; unique; stored lowercase and looked up lowercase, through one shared validator, so MySQL and SQLite behave the same.
  - **Reserved name.** The username `admin` is reserved for the default administrator and refused for every other account, including the migration's generated names.
  - **Rate limiting.** Per normalized identifier + IP, 5 attempts per 60 seconds, plus a looser per-IP limit of 20 attempts per 60 seconds. The per-identifier limit is cleared on success; the per-IP limit counts failures only.
  - **Default account.** Username `admin`, initial password `1234` (an optional `DCMS_ADMIN_INITIAL_PASSWORD` environment override stays, defaulting to `1234`), created once, never reset or renamed on reinstall or upgrade; an existing `dcms.admin` keeps its name. `must_change_password` stays on and the replacement must meet the normal rules and differ from the default.
  - **Email.** Stays required and unique on every account.
- Amends/extends: implements D-078; the earlier D-075 rule that the installer asks nothing about the administrator stands. D-007 and D-034 to D-039 are unchanged.
- Reason: Owner decision on 2026-12-09. A plain word is what IT can be given in writing, and accepting either identifier in one field avoids a second sign-in screen or forcing every user to remember an internal email address. Lowercasing and one shared validator remove the MySQL/SQLite difference in uniqueness. The reserved `admin` name and the second rate-limit bucket close the two obvious ways the fixed default password could be abused.
- Impacted files/modules: `backend/database/migrations/2026_12_09_000024_make_username_required_and_sign_in_ready.php`, `backend/app/Support/Username.php`, `backend/app/Models/User.php`, `backend/app/Http/Controllers/AuthController.php`, `backend/app/Http/Controllers/UserAdministrationController.php`, `backend/database/seeders/DefaultAdministratorSeeder.php`, `frontend/src/App.tsx`, `frontend/src/UserAdministration.tsx`, `frontend/src/MyAccount.tsx`, backend feature tests, Playwright specs and helpers, `DCMS_Network_Install_Setup.md` §3.4 note, `installer/poc/manual-checklist.md`.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved; implements D-078

### D-080 — DCMS is for users, not offices; institution setup creates committees

- Decision ID: D-080
- Question: Should DCMS be organized around offices/departments/divisions/sections, or should the only grouping be a committee?
- Options considered:
  - (i) Keep organizational units (offices, departments, divisions, sections) as the primary grouping, with users assigned to units.
  - (ii) Repurpose organizational_units as committees: a committee has only a name, an active flag, and the setting "May submit directly to MCC" (off by default). Members are NOT added on the committee screen; committee membership is assigned when IT creates or edits a user.
- Approved decision: option (ii). DCMS is for users, not offices. Institution setup no longer creates offices, departments, divisions, sections or units. The only grouping is a committee.
- Reason: Owner decision 2026-12-09. The system's only grouping is a committee; all other organizational unit structures are deprecated.
- Amends/extends: repurposes the organizational unit concept; amends institution setup flow. D-033 (fixed five-step chain) remains unchanged; D-034 to D-039 are unchanged; D-075 administrator signing-in rule stands.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; institution setup screen; user form; document ownership; `reference/PLAN.md` phase mapping.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-081 — Committee creation in Institution setup

- Decision ID: D-081
- Question: How are committees created in Institution setup, and what fields does a committee have?
- Options considered:
  - (i) Committees have multiple fields (description, members list, role assignments, etc.) and are managed on a dedicated screen.
  - (ii) A committee has only a name, an active flag, and the setting "May submit directly to MCC" (off by default). Members are NOT added on the committee screen; membership is assigned when IT creates or edits a user.
- Approved decision: option (ii). A committee has only a name, an active flag and the setting "May submit directly to MCC" (off by default). Members are NOT added on the committee screen.
- Reason: Owner decision 2026-12-09. Minimal committee structure keeps the screen simple and avoids duplicating role-assignment scope.
- Amends/extends: committee screen in institution setup; D-033 five-step chain remains the workflow for all documents.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; institution setup screen; UserAdministration form.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-082 — Committee membership assigned when IT creates/edits a user

- Decision ID: D-082
- Question: How is a user's committee membership determined, and is it required?
- Options considered:
  - (i) Users select their committee(s) on a self-service form; committee is optional.
  - (ii) IT assigns committee membership when creating or editing a user; the committee question is required only for users who hold a Process Owner or Reviewer role. KMT, MCC, the system administrator and other institution-wide roles belong to no committee. A user with no committee cannot own documents.
- Approved decision: option (ii). Committee membership is assigned when IT creates or edits a user. The user form asks which committee or committees the user belongs to and the user's role in each (Process Owner and/or Reviewer). A user can belong to several committees. The committee question is required only for users who hold a Process Owner or Reviewer role. KMT, MCC, the system administrator and other institution-wide roles belong to no committee. A user with no committee cannot own documents.
- Reason: Owner decision 2026-12-09. Committee assignment is an IT responsibility; the requirement is scoped to roles that need it; no committee = no document ownership.
- Amends/extends: user form; role assignment scope; document ownership rules. D-033 workflow unchanged; D-075 administrator rule stands.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; user form; `backend/app/Models/User.php`; `backend/app/Http/Controllers/UserAdministrationController.php`.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-083 — Document belongs to one committee; Owner/Reviewer roles

- Decision ID: D-083
- Question: How does document ownership relate to committee membership, and what are the Owner/Reviewer responsibilities?
- Options considered:
  - (i) Documents can belong to multiple committees; Owner and Reviewer roles are global.
  - (ii) Every document belongs to one committee. The committee's members with the Process Owner role are the Owners; those with the Reviewer role perform Division: Review in the normal flow.
- Approved decision: option (ii). Every document belongs to one committee. The committee's members with the Process Owner role are the Owners; those with the Reviewer role perform Division: Review in the normal flow.
- Reason: Owner decision 2026-12-09. Document ownership is scoped to a single committee; the Reviewer role performs the division review step as in the normal five-step chain.
- Amends/extends: document-to-committee mapping; D-033 five-step chain (Division: Review step applies within committee); D-075 administrator rule stands.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; document ownership; workflow service; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-084 — Direct path choice when "May submit directly to MCC" is enabled

- Decision ID: D-084
- Question: What happens when a committee has "May submit directly to MCC" enabled, and how does the submitter choose between paths?
- Options considered:
  - (i) The direct path is always used; no choice is presented.
  - (ii) When a committee has "May submit directly to MCC" on, an Owner in that committee chooses at submit time between the normal flow and the direct path. When it is off, the normal flow only.
- Approved decision: option (ii). When a committee has "May submit directly to MCC" on, an Owner in that committee chooses at submit time between the normal flow and the direct path. When it is off, the normal flow only.
- Reason: Owner decision 2026-12-09. The direct path is an optional submit-time choice, not an automatic override; the default (off) preserves the normal five-step chain.
- Amends/extends: submit control in the user form; D-033 normal flow is the default (off); direct path is available when the setting is on.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; submit control; user form; workflow service.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-085 — Normal flow unchanged

- Decision ID: D-085
- Question: Is the normal five-step approval flow unchanged when committees and the direct path are introduced?
- Options considered:
  - (i) The normal flow is modified or replaced by committee-based routing.
  - (ii) The normal flow is unchanged: Owner submits, Division: Review, KMT: Format Review, MCC: Approval, KMT: Registration and Archiving.
- Approved decision: option (ii). The normal flow is unchanged: Owner submits, Division: Review, KMT: Format Review, MCC: Approval, KMT: Registration and Archiving.
- Reason: Owner decision 2026-12-09. Committees and the direct path choice do not alter the default five-step chain; they add optional behavior around it.
- Amends/extends: D-033 fixed five-step chain remains the default; committee behavior is additive only.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; workflow service; SPEC.md; D-033 unchanged.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-086 — Direct path: MCC approves in one step, then KMT registration

- Decision ID: D-086
- Question: What happens under the direct path when "May submit directly to MCC" is enabled?
- Options considered:
  - (i) The direct path skips all steps and the document is immediately released by the MCC approval, with no registration.
  - (ii) The direct path skips Division: Review and KMT: Format Review only. The MCC approves in one step, and KMT: Registration and Archiving still registers and archives the version exactly like the normal flow.
- Approved decision: option (ii). When the submitting committee has "May submit directly to MCC" enabled and the Owner chooses the direct path, the version skips Division: Review and KMT: Format Review and goes straight to MCC: Approval. The MCC reviews and approves in one step; the owner may also return or reject with a reason, as at the normal MCC step. The MCC approval does **not** release the document. It moves the version to KMT: Registration and Archiving (`workflow_step = kmt_release`) with status `approved`, exactly like the normal approval step. Registration records the Rev label, version code, effective date, retention and next review date, and supersedes the prior release. The Rev label and registration date are not written at approval.
- Reason: Owner decision 2026-12-09. The direct path removes the two review steps that a committee that may already deal directly with the MCC does not need; it does not remove the control that assigns the official Rev label and records the release. Approval stays separate from registration (D-040, D-042). Keeping the same terminal step means the audit trail, the Document Control Register and the distribution rules are identical for both paths.
- Amends/extends: D-084 (choice of path at submit time) and D-085 (normal flow unchanged). The direct path is an additive branch of the fixed five-step chain; D-033 is not replaced. Implements the registration control from D-040 and D-042 for direct-path documents.
- Behaviour details:
  - The submit audit trail records that the owner sent the version directly to the MCC, by name, with `direct_path = true` (`document.submission.direct_to_mcc`); the workflow start event also carries `direct_path = true`.
  - The automated submission checks still run at submit time and their findings stay visible to the MCC at the approval screen; a hard block cannot be bypassed by using the direct path.
  - The MCC approval audit event carries `direct_path = true` so reports can tell the two approval routes apart.
  - A returned or rejected direct-path version goes back to the Owner at pass start; resubmitting keeps the same avenue (direct again when the choice is still offered).
  - Only a system administrator can release or reassign a stuck Reviewer (D-087); that does not change the direct path.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; `backend/app/Services/DocumentWorkflowService.php` (`STEP_DIRECT_MCC`, `beginDirectMcc()`, transition map); `backend/app/Http/Controllers/DocumentLifecycleController.php`; `frontend/src/DocumentRegistry.tsx`; `DCMS_AI_Development_Pack/specifications/SPEC.md`, `ROLES_AND_PERMISSIONS.md`, `workflows/DOCUMENT_LIFECYCLE.md`, `architecture/DATABASE_SCHEMA.md`; `reference/PLAN.md` Phase 9.
- Approved by: Project owner
- Date: 2026-12-09
- Status: Approved

### D-087 — System administrator may release or reassign a stuck Reviewer

- Decision ID: D-087
- Question: What happens when the Reviewer assigned to a document can no longer act (for example the account is deactivated, or the Reviewer was removed from the committee), so the document is stuck?
- Options considered:
  - (i) Nobody can free the document; it stays stuck with the unavailable Reviewer.
  - (ii) A system administrator may release or reassign the stuck Reviewer assignment, with a reason and an audit event.
- Approved decision: option (ii). Only a system administrator may release or reassign a genuinely stuck Reviewer (account inactive, or no active Reviewer assignment on the owning committee). The action requires a reason, is recorded as `document.reviewer.released` or `document.reviewer.reassigned`, and is the only route that frees a reserved Reviewer outside the normal forward/return flow (D-082).
- Reason: Owner rule C in the fix-pass instructions. A deactivated or removed Reviewer must not deadlock a committee's documents, but freeing a Reviewer is an administrative override, so it is limited to system administrators, to genuinely stuck assignments, and to reasoned, audited actions.
- Amends/extends: D-082 (one document per Reviewer; reviewer busy until forwarded to KMT). The direct path (D-086) is unchanged.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; `backend/app/Services/DocumentLifecycleService.php` (`releaseReviewer()`); `backend/app/Http/Controllers/DocumentLifecycleController.php`; `backend/routes/api.php` (`POST /api/admin/documents/{document}/versions/{documentVersion}/reviewer`); `backend/tests/Feature/FixedDocumentWorkflowTest.php`.
- Approved by: Project owner
- Date: 2026-12-10
- Status: Approved

### D-088 — KMT may download or print registered documents

- Decision ID: D-088
- Question: Who may download a registered document file, and how does KMT take the registered copy for archiving or printing?
- Options considered:
  - (i) Nobody downloads registered files; every role only previews them in DCMS (the previous behaviour under PLAN Prompt 2 F.1).
  - (ii) KMT: Registration and Archiving may download released or superseded (registered) versions from the register and print them from the preview; all other download rules stay unchanged.
- Approved decision: option (ii). Holders of `document.release.registered` may download a version in `released` or `superseded` status — directly from the register version card ("Download registered document") or from the preview dialog, which also offers "Print registered document". The download serves the exact stored file as an attachment after SHA-256 verification and writes a `document.downloaded_registered` audit event. It does not depend on the editor-provider setting. The Owner's edit download is unchanged (Process Owner only, Drafting/Returned only, editor provider `none`, `document.downloaded_for_edit`), and Reviewer, MCC, and staff still never download.
- Reason: Owner decision 2026-12-10. KMT: Registration and Archiving owns the registered archive; it must be able to choose a registered document and download or print the official copy instead of previewing only.
- Amends/extends: PLAN Prompt 2 F.1/F.2 ("Nobody else can download" / "no downloads at all") now applies to edit downloads and unregistered files; the registered KMT download is a separate right. No change to registration itself (D-042, D-086) or to preview permissions.
- Impacted files/modules: `DCMS_AI_Development_Pack/governance/OPEN_DECISIONS.md`; `backend/app/Services/DocumentPermissionPolicy.php` (`canDownloadRegistered()`); `backend/app/Http/Controllers/DocumentFileDownloadController.php` (download/context, `document.downloaded_registered`); `backend/app/Services/DocumentLifecycleService.php` (`download` available action); `frontend/src/DocumentRegistry.tsx`, `frontend/src/api.ts`; `backend/tests/Feature/DocumentDownloadFallbackTest.php`; `frontend/e2e/registry-permissions.spec.ts`; `specifications/ROLES_AND_PERMISSIONS.md`; `workflows/DOCUMENT_LIFECYCLE.md`; `reference/PLAN.md`.
- Approved by: Project owner
- Date: 2026-12-10
- Status: Approved

### D-089 — Setup completion is computed from stored data

- Decision ID: D-089
- Question: How does DCMS decide that first-time institution setup is finished, and does that decision ever revert?
- Options considered:
  - (i) Keep a manually set flag or a fixed checklist in the interface; the flag can be set or cleared independently of the data.
  - (ii) Compute completion in one backend service (`SetupStatus`) from four stored facts: the institution name exists, at least one active committee exists, at least one active non-administrator account exists, and the Host network choice was checked and recorded. When all four are true, write `institutions.setup_completed_at` once and never clear it.
- Approved decision: option (ii). Completion is derived from data, exposed to the administrator as a per-item done/not-done checklist at `GET /api/admin/setup-status`, and recorded once in `setup_completed_at`. A later data change (for example deactivating a committee) does not make the system look uninstalled again.
- Reason: Owner decision 2026-12-11. The old screen showed a hard-coded "Setup required" label and a fixed `0 / 3` count that never changed after data was entered, so the banner could not be trusted. One computed service gives one source of truth and a checklist the administrator can act on.
- Amends/extends: the institution setup screen introduced under D-080/D-081. No workflow, role, or installer decision is changed.
- Impacted files/modules: `backend/app/Services/SetupStatus.php`; `backend/app/Http/Controllers/SetupStatusController.php`; `backend/routes/api.php`; `backend/database/migrations/2026_12_11_000028_add_setup_completion_to_institutions.php`; `backend/app/Models/Institution.php`; `backend/app/Http/Controllers/HostNetworkController.php`; `frontend/src/App.tsx`; `frontend/src/InstitutionConfiguration.tsx`; `frontend/src/api.ts`; `backend/tests/Feature/InstitutionSetupAccessTest.php`; `backend/tests/TestCase.php`.
- Approved by: Project owner
- Date: 2026-12-11
- Status: Approved

### D-090 — Only the default administrator signs in until setup is complete

- Decision ID: D-090
- Question: Who may sign in and use DCMS before first-time setup is complete?
- Options considered:
  - (i) Everyone may sign in, and only the interface warns that setup is unfinished.
  - (ii) Until `setup_completed_at` is set, only a system administrator may sign in. Every other account is refused at sign-in and on every authenticated request with the plain message "System is not ready yet. Please contact IT." The administrator lands on the setup screen and, after the forced first password change of D-078, completes setup. Normal sign-in opens for everyone once setup is recorded.
- Approved decision: option (ii), enforced on the server in the sign-in endpoint and in middleware on the whole authenticated route group, not only in the interface.
- Reason: Owner decision 2026-12-11. A fresh install holds reference data but no institution, committee, or staff accounts, so letting staff sign in produces empty screens and misleading errors. Gating on the server makes the rule real even if the interface is bypassed.
- Amends/extends: applies the D-078 default administrator and D-079 sign-in rules. D-075 (installer asks nothing) is unchanged.
- Impacted files/modules: `backend/app/Http/Middleware/EnsureSetupComplete.php`; `backend/bootstrap/app.php`; `backend/routes/api.php`; `backend/app/Http/Controllers/AuthController.php`; `backend/tests/Feature/InstitutionSetupAccessTest.php`; `backend/tests/TestCase.php`; `backend/database/seeders/LocalPhase8DemoSeeder.php` (demo databases are a finished install); `frontend/src/App.tsx`.
- Approved by: Project owner
- Date: 2026-12-11
- Status: Approved

### D-091 — Database location stays in the Host Setup config

- Decision ID: D-091
- Question: Is the database location chosen or changed from the web Institution setup screen?
- Options considered:
  - (i) Add a database-location field to the web setup screen.
  - (ii) Keep the database location in the Host Setup config (installer step with Browse, D-036) and show the current location in the application as read-only text only.
- Approved decision: option (ii). No database-location input is added to the web Institution setup. The administrator can read the current database location from the setup status response; it is display-only and cannot be edited there. Moving the database after install remains the admin-only maintenance action recorded under D-036.
- Reason: Owner decision 2026-12-11. The database location is a Host installation concern with drive-type, free-space, and service-restart rules that the web form cannot enforce; duplicating it would create two sources of truth.
- Amends/extends: D-036 (data folder and Browse rules) is unchanged; this confirms it for the web setup screen.
- Impacted files/modules: `backend/app/Http/Controllers/SetupStatusController.php` (`database` payload); `frontend/src/InstitutionConfiguration.tsx` (read-only line); `frontend/src/api.ts`.
- Approved by: Project owner
- Date: 2026-12-11
- Status: Approved

### D-092 — No developer-facing text in the production interface

- Decision ID: D-092
- Question: May the production interface show internal decision IDs, database or seeding instructions, phase labels, configuration keys, route or API names, and debug notes?
- Options considered:
  - (i) Allow internal notes in the interface for traceability.
  - (ii) Keep the production interface in plain language: no decision IDs, seeder or migration instructions, phase/step labels, configuration keys, route or API names, or debug notes. Internal identifiers stay in code, comments, and governance documents. Text needed only for diagnosis appears only when `APP_DEBUG` is on.
- Approved decision: option (ii). The interface uses plain language for end users; internal references are removed from labels, help text, and error messages. Where diagnostic detail is retained it is code-level or gated by `APP_DEBUG`, never shown in the normal production interface.
- Reason: Owner decision 2026-12-11. Decision IDs and seeding instructions mean nothing to ONP staff and expose internal process detail in an institutional system.
- Amends/extends: no functional behavior; presentation rule for every screen and API message.
- Impacted files/modules: `frontend/src/DocumentConfiguration.tsx`; `frontend/src/UserAdministration.tsx`; `frontend/src/App.tsx`; `backend/app/Http/Controllers/DocumentLifecycleController.php`; `backend/app/Services/OperationalRecordsService.php`; `backend/database/seeders/OnpRolePermissionSeeder.php`; `frontend/src/InstitutionConfiguration.tsx`.
- Approved by: Project owner
- Date: 2026-12-11
- Status: Approved

### D-093 — DCMS ships institution-neutral; no institution data is preloaded

- Decision ID: D-093
- Question: May a fresh DCMS installation ship with Ospital ng Palawan (ONP) institution-specific data already seeded?
- Options considered:
  - (i) Keep the ONP institution row, code lists, committee names, office codes, and role job titles in the default seed so a new install resembles the source institution.
  - (ii) Ship institution-neutral. A fresh install creates only the configurable roles/permissions and the default administrator, plus one empty institution row flagged incomplete. Institution name, short name, facility type, committees, units, document types, and code components are entered by the administrator in Institution setup.
- Approved decision: option (ii). No ONP institution name, short name, code list, committee, unit, document type, sample user, or ONP job title is created or displayed by a fresh install. The seeded role codes stay stable, but role display names are generic and editable (Final Approver, Document Control, Process Owner, Reviewer, Unit Chief, Supervisor, and the committees). Permission descriptions no longer name ONP roles or forms. Setup gating (D-089 to D-092) is unchanged: the administrator signs in to an empty institution, sees the setup checklist, and other accounts stay blocked until setup completes.
- ONP source material and sample records are preserved as reference and test fixtures. `DemoInstitutionSeeder` loads the ONP code-list source plus the fictional local demo data and is never run by migrations, the installer, or a plain `db:seed`. `ReferenceDataSeeder` now seeds only `OnpRolePermissionSeeder` and `DefaultAdministratorSeeder`.
- Reason: Owner decision 2026-12-11. A hospital-specific system cannot ship another institution's identity, codes, or job titles as its defaults; doing so would misrepresent a new installation's records.
- Amends/extends: D-078 (default administrator unchanged), D-089 to D-092 (setup gate and admin-only setup unchanged), and D-019 to D-021 (ONP code rules remain reference material, not preloaded data).
- Impacted files/modules: `backend/database/migrations/2026_11_12_000003_create_institution_and_organizational_units.php`; `backend/database/seeders/ReferenceDataSeeder.php`; `backend/database/seeders/OnpRolePermissionSeeder.php`; `backend/database/seeders/DemoInstitutionSeeder.php` (new); `backend/database/seeders/OnpCodeListSeeder.php`; `backend/app/Http/Controllers/DocumentRegistryController.php`; `backend/app/Console/Commands/DevAccount.php`; `backend/.env.example`; `frontend/index.html`; `frontend/public/favicon.svg`; `frontend/src/App.tsx`; `frontend/src/DocumentRegistry.tsx`; `frontend/e2e/*`; `installer/dcms.iss`; `installer/build-payload.ps1`; `installer/poc/httpd.conf.template`.
- Approved by: Project owner
- Date: 2026-12-11
- Status: Approved
## Decision ID: D-095 (already approved, no change needed)
- Question: Under Apache+mod_fcgid, php-cgi.exe exits silently when SystemRoot/windir/TEMP/TMP are absent from its environment; every PHP request returns 500 ("(OS 109)The pipe has been ended"). Does the installer need to ensure these variables are present, or is the problem in the application code?
- Options considered:
  - (i) Add FcgidInitialEnv directives to the httpd.conf template (SystemRoot, windir, TEMP, TMP, PHPRC, PATH, COMSPEC) so mod_fcgid passes them to php-cgi.exe; add a pre-flight check in install-host.ps1 that runs php-cgi.exe -v with the minimal environment and fails fast if it exits with non-zero.
  - (ii) Leave the template unchanged and rely on the health probe error reporting (D-094) to surface the 500; accept that PHP-FCGI will not work on this Windows setup without the environment variables.
  - (iii) Switch from mod_fcgid to a different PHP handler (e.g., php-fpm with Apache) which passes environment variables differently.
- Approved decision: option (i). The FcgidInitialEnv directives ensure mod_fcgid passes required Windows environment variables to php-cgi.exe. The pre-flight check in install-host.ps1 runs php-cgi.exe -v with the minimal environment and stops with a clear message if it fails, preventing a service start that would only produce 500s. The health probe (D-094) then shows the real error instead of hiding it behind a timeout. The data-root\tmp folder is created and LocalSystem is granted modify rights, which is required by mod_fcgid / php-cgi.exe.
- Reason: Root cause confirmed (2026-12-14 manual test): php-cgi.exe exits with code -2 when SystemRoot/windir/TEMP/TMP are absent. Under the Apache service, mod_fcgid does not pass them, so every PHP request returns 500. Adding FcgidInitialEnv directives to the template and the pre-flight check fixes the issue at the source rather than papering over it with better error reporting.
- Amends/extends: D-094 (health probe error reporting). Does not change application behavior; it makes the environment correct so PHP actually works.
- Impacted files/modules: `installer/host/httpd.conf.template` (new, added FcgidInitialEnv block); `installer/host/install-host.ps1` (added 10a/10 php-cgi pre-flight check with DataRoot\tmp folder creation and icacls modify for LocalSystem; improved health probe error reporting); `SETUP.md` (troubleshooting entry for 10/10 Host install fails).
- Approved by: Project owner
- Date: 2026-12-14
- Status: Approved
## Decision ID: D-096 — Guard installer payload and preserve backups
- Question: How should DCMS prevent an incomplete Host package from reaching setup, ensure setup failures remain diagnosable, and protect backups during uninstall?
- Decision: Require the approved Apache 2.4 + mod_fcgid, PHP 8.5 NTS and MySQL 8.4 binary layout and app prerequisites at build time; audit staged files and generate role-specific SHA-256 manifests. At install time verify the Host or Client manifest before the corresponding setup script proceeds, create setup logs in `{app}\logs` with `%ProgramData%\DCMS\logs` fallback, and show the failing step/reason in Host failure dialogs. Host runtime preflight checks php-cgi, mysqld and httpd with the configured service environment. Uninstall asks before deleting the database/data, defaults to No, validates paths under known DCMS roots and preserves every folder named `backups`.
- Reason: The failed Host package was built from incomplete Apache/MySQL folders without a completeness guard. An incomplete package must stop before service configuration; setup logs must survive an unwritable install directory; recovery and uninstall must not silently erase data or backups.
- Impacted files: `installer/build-payload.ps1`, `installer/dcms.iss`, `installer/host/install-host.ps1`, `installer/host/uninstall-dcms.ps1`, `installer/client/dcms-client.ps1`, `installer/tests/`.
- Verification: Temporary-folder dry runs and PowerShell parsing passed on 2026-12-14. The configured `C:\dcms-poc` binary stack is absent. Inno Setup 7 is present but was not run; full build and live install remain UNVERIFIED.
- Approved by: Project owner (explicit request in this task)
- Date: 2026-12-14
- Status: Approved
