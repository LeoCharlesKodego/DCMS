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
| D-007 | Server operating system and hardware | Approved | Windows host on an ordinary PC, installed by the DCMS Host installer as a Windows service (D-034); no separate server purchase, Linux host, or Ubuntu baseline. The earlier Ubuntu/hardware proposal in `governance/PHASE8_DEPLOYMENT_PROPOSAL.md` is superseded. |
| D-008 | Authentication and account recovery on offline LAN | Approved | Local DCMS accounts; separate administrator and user roles; administrators may manage system settings, user accounts, and user password resets. A second individual administrator can recover the primary admin; if both are locked out, use a logged, two-person server-side recovery procedure and require a new password. |
| D-009 | Electronic signature requirements | Open | Determine whether typed approval, authenticated action, or legally compliant digital signature is required. Registration follow-up is D-043 item 3. |
| D-010 | Document file formats, size limits, and preview needs | Approved | PDF, DOCX, XLSX, JPEG, and PNG; 50 MiB per file; no inline preview |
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
| D-041 | Single approval flow and return rules | Approved | Confirms the fixed five-step chain in D-033 and adds the owner's 2026-11-26 return rules: every return to the owner requires a comment, Returned and Rejected at MCC are the same outcome, a corrected document always restarts at step 2, no step may be skipped on the server, and every return comment stays in the history and is shown to the owner. Supplements D-033; does not supersede it. |
| D-042 | Registration and archiving at step 5 | Approved | Reserves `registered` for step 5. Code assignment becomes `code_assigned` with `code_assigned_at`/`code_assigned_by_user_id`; step 5 records `registered_at` and the registering KMT user. Rev/version label is assigned only at step 5, deliberately overriding `GUID-002` §VI.2.6. The owner-proposes/KMT-confirms effective-date handshake is dropped; KMT enters Date of Effectivity at registration (default registration date, editable), retention years, and confirms Next Review Date (default effectivity + 3 years, editable). On revision registration the prior released version becomes superseded, with an optional SF/SS remark and date. The Document Control Register row is built from stored data. Supersedes the step-5 date handshake and the pre-review Rev display in D-033. |
| D-043 | Registration and archiving open items | Partially resolved 2026-11-27 | Eleven of the thirteen items are now decided (D-044 to D-054): Annex 3 stays on paper and in the system; physical stamps, cabinet location, and the handover receipt are recorded in the system; e-signature is not required now (later a per-role setting); no retire/rescind and no delete path; the QMC role and `document.code.approve.high_risk` permission are retained unchanged and the high-risk code route is deferred (D-051); no immediate shredding or automatic deletion (SF/SS records the paper action); the retention period counts from the Date of Effectivity (D-052); Master Code Register and Document Control Register stay separate (D-019 stands); no email of any kind, in-app notifications only; registering a revision supersedes the prior version at registration, with the new version showing "Effective from <date>" when future-dated (D-053); and a user who owns a document may act on it at steps 2–4 when they hold the step permission, with a self-action flag on the audit event (D-054). Two items remain open and must not be built: external forms/exemption list (5) and DRRF form code/annex numbering (7). See the D-043 record below. |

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
- Status: Approved
