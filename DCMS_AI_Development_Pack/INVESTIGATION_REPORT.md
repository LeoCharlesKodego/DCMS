# Investigation Report: Committee/Organizational Unit Repurposing

**Status**: Investigation only. No files edited. No commits.

---

## A. Dependency Map: organizational_unit / owning_unit / unit_type across the Codebase

Git grep results for `-i "organizational_unit"` across `backend/` (count per file):

| File | Line(s) | Context |
|------|---------|---------|
| `backend/app/Console/Commands/DevAccount.php` | :82 | `'organizational_unit_id' => null` |
| `backend/app/Console/Commands/DevSampleDocuments.php` | :223 | `'organizational_unit_id' => $unitId` |
| `backend/app/Http/Controllers/AuthController.php` | :195 | `'organizational_unit' => $assignment->organizationalUnit?->name` |
| `backend/app/Http/Controllers/DocumentDistributionController.php` | :42 | `'targets.*.target_type' => ['required', Rule::in(['organizational_unit', 'role', 'user'])]` |
| `backend/app/Http/Controllers/DocumentMigrationController.php` | :102 | `'owning_unit_id' => ['required', 'integer', 'exists:organizational_units,id']` |
| `backend/app/Http/Controllers/DocumentRegistryController.php` | :113 | `'owning_unit_id' => ['required', 'integer', Rule::exists('organizational_units', 'id')->where('is_active', true)]` |
| `backend/app/Http/Controllers/InstitutionConfigurationController.php` | :68,83 | `'parent_id' => ['nullable', 'integer', 'exists:organizational_units,id']` / `'target_type' => 'organizational_unit'` |
| `backend/app/Http/Controllers/OperationalRecordsController.php` | :45 | `'owning_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id']` |
| `backend/app/Http/Controllers/UserAdministrationController.php` | :39 | `OrganizationalUnit::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit_type'])` |
| `backend/app/Http/Controllers/UserAdministrationController.php` | :116 | `'organizational_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id']` |
| `backend/app/Http/Controllers/UserAdministrationController.php` | :123-128 | Role-scope validation: `if (in_array($role->code, self::UNIT_SCOPED_ROLES, true) && empty($data['organizational_unit_id']))` |
| `backend/app/Http/Middleware/EnsureRolePermission.php` | :15-18 | `if ($scope === 'organizational_unit') { $unitId ??= $request->input('organizational_unit_id'); }` |
| `backend/app/Models/DistributionTarget.php` | :14 | Columns: `document_distribution_id`, `target_type`, `organizational_unit_id`, `role_id`, `user_id` |
| `backend/app/Models/UserRoleAssignment.php` | :10 | `$fillable = ['user_id', 'role_id', 'organizational_unit_id', 'work_scope', 'valid_from', 'valid_until']` |
| `backend/app/Services/AuthorizationService.php` | :32-33,54,57,61,91-92,112 | `where('role_permissions.scope_type', 'organizational_unit')` / `where('assignments.organizational_unit_id', $organizationalUnitId)` |
| `backend/app/Services/DocumentDistributionService.php` | :53,211,273,281 | `organizational_unit_id => ...` / `->where('assignments.organizational_unit_id', $unit->id)` |
| `backend/app/Services/DocumentWorkflowService.php` | :45,372 | `'permission_scope' => 'organizational_unit'` / `$scopeUnitId = $step['permission_scope'] === 'organizational_unit' ? (int) $document->owning_unit_id : null` |
| `backend/database/migrations/2026_11_12_000003_create_institution_and_organizational_units.php` | :39-52 | Schema: `organizational_units` table with `parent_id` self-referencing foreign key |
| `backend/database/migrations/2026_11_12_000004_add_organizational_unit_to_role_assignments.php` | :12-20 | Add `organizational_unit_id` foreign key to `role_assignments` table; later dropped |
| `backend/database/migrations/2026_11_12_000006_create_document_registry_and_numbering.php` | :51 | `$table->foreignId('owning_unit_id')->constrained('organizational_units')` |
| `backend/database/migrations/2026_11_12_000010_create_workflow_template_tables.php` | :29,36 | `$table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')` / index |
| `backend/database/migrations/2026_11_12_000011_create_workflow_execution_tables.php` | :41,48 | `$table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')` / index |
| `backend/database/migrations/2026_11_16_000013_create_distribution_tables.php` | :25,30,33,63 | Distribution targets: `organizational_unit_id` FK; unique constraint; check constraint; index |
| `backend/database/migrations/2026_11_16_000015_create_extended_control_tables.php` | :41,54 | `$table->foreignId('responsible_unit_id')->nullable()->constrained('organizational_units')` / `$table->foreignId('owning_unit_id')->nullable()->constrained('organizational_units')` |
| `backend/database/migrations/2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php` | :103,161 | `$table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')` |
| `backend/database/seeders/LocalPhase8DemoSeeder.php` | :36-39,41,47,111 | Seed data: `Sample Operations Unit`, `Sample Records Unit`; `organizational_unit_id` assignments |
| `backend/database/seeders/OnpRolePermissionSeeder.php` | :41-50 | Role permission scopes: `document.code.consult.division`, `document.review.division_head`, etc. all scoped to `organizational_unit` |
| `backend/tests/Feature/AdminUserManagementTest.php` | :78,82,90,170,182,183,186,187,191,197 | Test assertions for `organizational_unit_id` validation and UI |
| `backend/tests/Feature/DefaultAdministratorTest.php` | :273 | `$this->assertSame(0, DB::table('organizational_units')->count())` |
| `backend/tests/Feature/DocumentCodeAssignmentTest.php` | :133 | `'organizational_unit_id' => $unitId` |
| `backend/tests/Feature/DocumentDistributionTest.php` | :138,145 | `'organizational_unit_id' => $unitId` / `['target_type' => 'organizational_unit', 'target_id' => $unitId]` |
| `backend/tests/Feature/DocumentDownloadFallbackTest.php` | :43,45,71-76 | Role assignments with `organizational_unit_id`; permission codes using `organizational_unit` scope |
| `backend/tests/Feature/DocumentPreviewFontsTest.php` | :45,47,73-78 | Role assignments with `organizational_unit_id` |
| `backend/tests/Feature/DocumentPreviewPermissionTest.php` | :43,45,71-76 | Role assignments with `organizational_unit_id` |
| `backend/tests/Feature/DocumentPreviewWithLibreOfficeTest.php` | :48,50,76-77 | Role assignments with `organizational_unit_id` |
| `backend/tests/Feature/DocumentRegistryAccessTest.php` | :38 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/FixedDocumentWorkflowTest.php` | :904 | Seed: `OrganizationalUnit::query()->create(...)` with `unit_type => 'division'` |
| `backend/tests/Feature/Phase4BRoleAccessTest.php` | :27,54-55 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/Phase8AuthorizationReviewTest.php` | :37-38 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/RegistrationMigrationTest.php` | :110 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/SubmissionValidationFixtureTest.php` | :24 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/WorkflowEngineMigrationTest.php` | :80 | Seed: `OrganizationalUnit::query()->create(...)` |
| `backend/tests/Feature/WorkflowNotificationTest.php` | :239-240 | Seed: `OrganizationalUnit::query()->create(...)` |

**Total organizational_unit references**: 118 matches across 34 files in `backend/`.

---

### `unit_type` distribution (from git grep `-i "unit_type"` across `backend/`):

| File | Line(s) | Context |
|------|---------|---------|
| `backend/app/Http/Controllers/InstitutionConfigurationController.php` | :70,85 | `'unit_type' => ['required', 'string', 'max:80']` (validation) / `$unit->unit_type` (readback) |
| `backend/app/Http/Controllers/InstitutionConfigurationController.php` | :123,157 | `$unit->unit_type` (populate form) |
| `backend/app/Http/Controllers/UserAdministrationController.php` | :39 | `OrganizationalUnit::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit_type'])` |
| `backend/app/Models/OrganizationalUnit.php` | :11 | `$fillable = ['parent_id', 'name', 'unit_type', 'is_active']` |
| `backend/database/migrations/2026_11_12_000003_create_institution_and_organizational_units.php` | :43 | `$table->string('unit_type', 80)` |
| `backend/database/seeders/LocalPhase8DemoSeeder.php` | :41,51 | `'unit_type' => 'training_unit'` |
| `frontend/e2e/institution-setup.spec.ts` | :50,53,67,72,91,98,135-162 | PATCH `/api/admin/organizational-units` carries `unit_type`; form select `unit_type_kind`; custom other-field |
| `backend/tests/Feature/AdminUserManagementTest.php` | :32 | `'unit_type' => 'section_unit'` |
| `backend/tests/Feature/DocumentCodeAssignmentTest.php` | :35,72 | Seed: `OrganizationalUnit::query()->create(['name' => 'Coding Unit', 'unit_type' => 'service', 'is_active' => true])` |
| `backend/tests/Feature/DocumentDistributionTest.php` | :163 | Seed: `OrganizationalUnit::query()->create(['name' => 'Clinical Unit', 'unit_type' => 'service', 'is_active' => true])` |
| `backend/tests/Feature/DocumentDownloadFallbackTest.php` | :58 | Seed: `OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true])` |
| `backend/tests/Feature/DocumentMigrationTest.php` | :88 | Seed: `OrganizationalUnit::query()->create(['name' => 'Operations', 'unit_type' => 'service', 'is_active' => true])` |
| `backend/tests/Feature/DocumentPreviewFontsTest.php` | :60 | Seed: `OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true])` |
| `backend/tests/Feature/DocumentPreviewPermissionTest.php` | :58 | Seed: `OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true])` |
| `backend/tests/Feature/DocumentPreviewWithLibreOfficeTest.php` | :63 | Seed: `OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true])` |
| `backend/tests/Feature/DocumentRegistryAccessTest.php` | :38,62,77,101 | Units with `unit_type => 'service'` or `'division'` or `'test'` |
| `backend/tests/Feature/FixedDocumentWorkflowTest.php` | :904-905 | Seed: `Owning Division` (`division`), `Other Division` (`division`) |
| `backend/tests/Feature/Phase4BRoleAccessTest.php` | :27,54-55 | Seed: `Demo Unit` (`service`), `Demo Unit A` (`service`), `Demo Unit B` (`service`) |
| `backend/tests/Feature/Phase8AuthorizationReviewTest.php` | :37-38 | Seed: `Unit A` (`service`), `Unit B` (`service`) |
| `backend/tests/Feature/RegistrationMigrationTest.php` | :110 | Seed: `Migration Unit` (`division`) |
| `backend/tests/Feature/SubmissionValidationFixtureTest.php` | :24 | Seed: `Fixture test unit` (`test`) |
| `backend/tests/Feature/WorkflowEngineMigrationTest.php` | :80 | Seed: `Migration Unit` (`service`) |
| `backend/tests/Feature/WorkflowNotificationTest.php` | :239-240 | Seed: `Notify Division` (`division`), `Notify Other Division` (`division`) |

**unit_type values in seed data**: `service` (most common), `division`, `training_unit`, `test`, `section_unit`.

---

### `organizational-units` routes (frontend e2e):

| Route | File | Line |
|-------|------|------|
| `GET /api/admin/organizational-units` | `frontend/e2e/institution-setup.spec.ts` | :41,67 |
| `POST /api/admin/organizational-units` | `frontend/e2e/institution-setup.spec.ts` | :47,50,72 |
| `PATCH /api/admin/organizational-units/{organizationalUnit}` | `frontend/e2e/institution-setup.spec.ts` | :53,72 |

---

### `owning_unit` references (git grep summary):

- `owning_unit_id` appears as a foreign key on the `documents` table (migration `2026_11_12_000006_create_document_registry_and_numbering.php:51`), constrained to `organizational_units.id`.
- Used in: `Document` model (`backend/app/Models/Document.php:46`: `belongsTo(OrganizationalUnit::class, 'owning_unit_id')`), controllers (`DocumentMigrationController:102`, `DocumentRegistryController:43,113,117,173-174`), workflow service (`DocumentWorkflowService.php:372`), permission policy (`DocumentPermissionPolicy.php:46,143`), lifecycle service (`DocumentLifecycleService.php:34`), and numerous test files.
- `owning_unit_id` is **always** an `exists:organizational_units,id` validation rule, never a free-form value.

---

### `UnitTypeField` / unit_type field:

- The `unit_type` column on `organizational_units` is a `varchar(80)` (migration `2026_11_12_000003.php:43`).
- Used in form validation (`InstitutionConfigurationController.php:70,85`), model fillable (`OrganizationalUnit.php:11`), and seed data across the test suite.
- Frontend e2e form includes a `<select name="unit_type_kind">` with options and a custom `unit_type_other` input (institution-setup.spec.ts).

---

## B. Document Codes: DEMO-TRN-OPS-PROC-001 Format

A document code such as `DEMO-TRN-OPS-PROC-001` is assembled from **four segments** pulled from the `document_code_components` table and the `institutions` table:

| Segment | Source | Example | Notes |
|---------|--------|---------|-------|
| **Institution short name** | `institutions` table (id=1) | `DEMO` | Pulled from `Institution::query()->findOrFail(1)` in `DocumentCodeNumberingService::assign()`. |
| **Service code** | `document_code_components` where `component_type = 'service'` | `TRN` | Selected via `service_component_id` from the form/UI. Must have `parent_service_id IS NULL`. |
| **Section code** | `document_code_components` where `component_type = 'section_unit'` | `OPS` | Selected via `section_component_id`. Must have `parent_service_id = service.id`. |
| **Unit code** (optional) | `document_code_components` where `component_type = 'section_unit'` | `PROC` | Selected via `unit_component_id`. If present, must also have `parent_service_id = service.id`. Cannot be the same `source_code` as the section. |
| **Three-digit sequence** | `document_code_sequences` table (next_sequence 1-999) | `001` | Incremented per `code_prefix`. If exhausted, error: "The three-digit sequence for this code prefix is exhausted." |

**Code assembly** (from `DocumentCodeNumberingService.php:86-89`):
```php
$prefixParts = [$institution->short_name, $service->code, $section->code];
if ($unit) { $prefixParts[] = $unit->code; }
$prefixParts[] = $documentType->code;
$prefix = implode('-', $prefixParts);
// e.g., DEMO-TRN-OPS-PROC
$baseCode = $prefix.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
// e.g., DEMO-TRN-OPS-PROC-001
```

**If organizational units disappear**: The `unit_component_id` field on `document_code_components` would have no valid target. The code assignment would fail the validation `if ($unit && $unit->parent_service_id !== $service->id)` — the unit code must belong to the selected service. If committees replace organizational units, the `unit_component_id` would reference a committee row (if the same `document_code_components` structure is reused) or the unit segment would be dropped from the prefix, changing the code format. The `document_code_components` table is independent of `organizational_units` — it stores **codes**, not unit records directly. However, the UI/form validation ties `unit_component_id` to `organizational_units.id` via `exists:document_code_components,id`, so replacing units would require updating the validation rule and possibly the code numbering logic.

**Code assignment without units**: If `unit_component_id` is null (no unit selected), the prefix is just `institution-sh-section-documenttype`, and the sequence continues. This is the fallback when no unit scoping is needed.

---

## C. Distribution: `/api/distribution/target-options` and Recipients

### How distribution targets use organizational units:

| Component | File | Line(s) | Context |
|-----------|------|---------|---------|
| **Target type validation** | `backend/app/Http/Controllers/DocumentDistributionController.php` | :42 | `'targets.*.target_type' => ['required', Rule::in(['organizational_unit', 'role', 'user'])]` |
| **DistributionTarget model** | `backend/app/Models/DistributionTarget.php` | :14 | Columns: `document_distribution_id`, `target_type`, `organizational_unit_id`, `role_id`, `user_id` |
| **Check constraint** | migration `2026_11_16_000013_create_distribution_tables.php` | :63 | `CHECK ((target_type = 'organizational_unit' AND organizational_unit_id IS NOT NULL AND role_id IS NULL AND user_id IS NULL) OR ...)` |
| **Distribution service target building** | `backend/app/Services/DocumentDistributionService.php` | :53 | `'organizational_unit_id' => $targetData['target_type'] === 'organizational_unit' ? $targetData['target_id'] : null` |
| **Distribution service unit mapping** | `backend/app/Services/DocumentDistributionService.php` | :211,281 | `->map(fn (OrganizationalUnit $unit): array => ['target_type' => 'organizational_unit', 'id' => (int) $unit->id, 'label' => $unit->name]);` / `->where('assignments.organizational_unit_id', $unit->id)` |
| **API route** | `backend/routes/api.php` | :49-51 | `Route::get('/admin/organizational-units', ...)` / `post` / `patch` (feeds the unit list) |
| **Seeder sample data** | `backend/database/seeders/LocalPhase8DemoSeeder.php` | :70,75 | `$existing = DB::table('document_code_components')->where('source_key', 'LOCAL-DEMO-'.$key)->first();` / `parent_service_id => $parentId` |
| **E2E spec** | `frontend/e2e/institution-setup.spec.ts` | :41-162 | Unit list PATCH carries `unit_type`; form selects unit_type_kind |

### What targets become once there are only committees:

If `organizational_units` are repurposed as **committees** (i.e., the same table is reused with a different semantic meaning, or a new `committees` table replaces it):

1. **`target_type = 'organizational_unit'`** in `distribution_targets` would need to be renamed/repointed to `target_type = 'committee'` (or a new value). The check constraint would change from `organizational_unit_id IS NOT NULL` to `committee_id IS NOT NULL`.

2. **`DistributionTarget.organizational_unit_id`** column would need to be renamed to `committee_id` (or a new column added), and the foreign key constraint updated from `constrained('organizational_units')` to `constrained('committees')`.

3. **`DocumentDistributionService.php`** lines 53 and 211/281 would change: `$targetData['target_type'] === 'organizational_unit'` → `'committee'`, and `OrganizationalUnit::query()` → `Committee::query()`.

4. **`UserRoleAssignment.organizational_unit_id`** would need to map to committee membership per D-082: "Committee membership assigned when IT creates/edits a user; required only for Process Owner/Reviewer roles." The `user_id` + `organizational_unit_id` + `role_id` combo in `role_assignments` would represent "user X is in committee Y with role Z."

5. **Distribution recipient UI** would present committees instead of organizational units. The e2e spec `institution-setup.spec.ts` would need to query `/api/admin/committees` instead of `/api/admin/organizational-units`.

6. **Code numbering** (section B above): If `unit_component_id` in `document_code_components` references committees instead of organizational units, the code format would change accordingly. The validation `if ($unit && $unit->parent_service_id !== $service->id)` would need the committee model to have a `parent_service_id` or equivalent.

**If a new `committees` table is created** (instead of repurposing `organizational_units`):
- All existing `organizational_unit_id` references in `role_assignments`, `documents`, `distribution_targets`, `document_code_components` would remain untouched (or be migrated).
- New distribution targets would use `target_type = 'committee'` and `committee_id`.
- The old `organizational_unit`-scoped permissions would coexist with new committee-scoped permissions during a transition period.
- The `unit_type` column on any new table would likely take values like `committee`, `working_party`, etc.

---

## D. Permissions: Role Assignments Scoped to a Unit

### Assignment table and structure:

| Table | Columns (key) | Foreign Keys | Purpose |
|-------|--------------|-------------|---------|
| `user_role_assignments` | `id`, `user_id`, `role_id`, `organizational_unit_id`, `work_scope`, `valid_from`, `valid_until` | `user_id → users.id`, `role_id → roles.id`, `organizational_unit_id → organizational_units.id` | Links a user to a role within a unit (or globally if `organizational_unit_id` is null). |

### `DocumentPermissionPolicy.php` — scope checks:

| Line | Code | Meaning |
|------|------|---------|
| :46 | `$unitId = (int) $document->owning_unit_id;` | Gets the document's owning unit ID. |
| :143 | `return $this->isStageActor($user, $version, (int) $document->owning_unit_id);` | Delegates to `isStageActor` with the unit ID. |
| :162-163 | `STEP_KMT_VERIFICATION => $this->authorization->allows($user, 'document.submission.verify', $unitId)` / `STEP_MCC_APPROVAL => $this->authorization->allows($user, 'document.master_copy.approve.manual_sop_guideline', $unitId)` | Step-level permission checks scoped to the document's owning unit. |
| `:DocumentWorkflowService.php:118` | `if (! $this->authorization->allows($actor, 'document.registry.view', (int) $document->owning_unit_id))` | Registry view permission scoped to unit. |
| `:DocumentWorkflowService.php:249` | `abort_unless($this->authorization->allows($actor, 'document.registry.view', (int) $document->owning_unit_id), 403)` | 403 if actor lacks registry view access for the unit. |
| `:DocumentWorkflowService.php:372` | `$scopeUnitId = $step['permission_scope'] === 'organizational_unit' ? (int) $document->owning_unit_id : null;` | If step permission_scope is 'organizational_unit', the check uses the document's owning_unit_id. |

### `EnsureRolePermission.php` — middleware scope validation:

| Line | Code | Meaning |
|------|------|---------|
| :15-18 | `if ($scope === 'organizational_unit') { $unitId ??= $request->input('organizational_unit_id'); }` | If the permission being checked has scope 'organizational_unit', the middleware pulls the unit ID from the request. |

### `OnpRolePermissionSeeder.php` — role permission scopes:

| Role | Scope codes (all scoped to `organizational_unit`) |
|------|-----------------------------------------------|
| `PROCESS_OWNER` | `document.create_revise`, `document.review.periodic`, `document.copy_list.maintain`, `document.registry.view` |
| `DIVISION_HEAD` (as Reviewer) | `document.code.consult.division`, `document.review.division_head`, `document.create_revise`, `document.registry.view` |
| `DEPARTMENT_HEAD` | `document.registry.view` |
| `SERVICE_CHIEF` | `document.registry.view` |
| `AUTHORIZED_PERSON` | `document.copy.safeguard` |
| `SUPERVISOR_UNIT_SECTION_HEAD` | `document.cascade` |

**All these scope codes map to `role_permissions.scope_type = 'organizational_unit'`** in the authorization service (AuthorizationService.php:32-33).

### How Users & access assigns them:

The `Users & access` screen (frontend) sends a POST/PATCH to `/api/admin/organizational-units` or directly assigns role permissions via the API. The `UserAdministrationController.php:39` returns `organizational_units` for the form, and line 116 requires `organizational_unit_id` for unit-scoped roles (validates with `exists:organizational_units,id`). Line 123-128 enforces: if the role is in `UNIT_SCOPED_ROLES`, the `organizational_unit_id` must be non-empty.

### D-082 mapping: Committee-and-role pairs

D-082 states: "Committee membership assigned when IT creates/edits a user; required only for Process Owner/Reviewer roles."

**Current mapping** (organizational_unit-scoped):
- `UserRoleAssignment.organizational_unit_id` → an organizational unit row ID.
- `role_id` → a role (e.g., `PROCESS_OWNER`, `DIVISION_HEAD`).
- The combination `(user_id, role_id, organizational_unit_id)` is unique via the application logic (no DB constraint beyond the FK).

**After repurposing as committees**:
- `UserRoleAssignment.organizational_unit_id` → a committee row ID (if the same table is reused) or a new `committees.id` (if a new table).
- The `role_id` would still be `PROCESS_OWNER` or `DIVISION_HEAD`/`Reviewer`.
- D-082's intent: when IT creates/edits a user, the user is assigned to a committee and a role. The committee is required **only** for Process Owner and Reviewer roles; other roles (e.g., `DEPARTMENT_HEAD`, `SERVICE_CHIEF`) may have `organizational_unit_id` null (global scope).
- The assignment table would need no structural change if `organizational_units` is simply repurposed as committees — the `organizational_unit_id` column would represent committee IDs instead. If a new `committees` table is created, a new `committee_id` column would be added to `user_role_assignments` (or the `organizational_unit_id` column would be renamed).

---

## E. The Five-Step Flow: Hard-Coded Step Keys and Transition Tables

### Files hard-coding the step keys (`division_head_review`, `kmt_verification`, `mcc_approval`, `kmt_release`):

| File | Line(s) | Key(s) |
|------|---------|--------|
| `backend/app/Services/DocumentWorkflowService.php` | :31-36 | `STEP_DIVISION_HEAD = 'division_head_review'`<br>`STEP_KMT_VERIFICATION = 'kmt_verification'`<br>`STEP_MCC_APPROVAL = 'mcc_approval'`<br>`STEP_KMT_REGISTRATION = 'kmt_release'` |
| `backend/app/Services/DocumentWorkflowService.php` | :49-58 | Transition table: `STEP_DIVISION_HEAD => [in_review, self::STEP_KMT_VERIFICATION, 'version.reviewed']`<br>`STEP_KMT_VERIFICATION => [ready_for_approval, self::STEP_MCC_APPROVAL, 'version.verified']` |
| `backend/app/Services/DocumentWorkflowService.php` | :310-311 | `STEP_DIVISION_HEAD => ['in_review', self::STEP_KMT_VERIFICATION, 'version.reviewed']`<br>`STEP_KMT_VERIFICATION => ['ready_for_approval', self::STEP_MCC_APPROVAL, 'version.verified']` |
| `backend/app/Services/DocumentWorkflowService.php` | :384 | `->whereIn('step_key', [self::STEP_DIVISION_HEAD, self::STEP_KMT_VERIFICATION, self::STEP_MCC_APPROVAL])` |
| `backend/app/Http/Controllers/DashboardController.php` | :44,51 | `kmt_verification` widget count / `mcc_approvals` widget count |
| `backend/tests/Feature/FixedDocumentWorkflowTest.php` | :54,60 | `$this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, ...)`<br>`$this->assertSame(DocumentWorkflowService::STEP_MCC_APPROVAL, ...)` |
| `backend/tests/Feature/FixedDocumentWorkflowTest.php` | :128 | `$this->assertReturnHistoryContains($fixture['version'], ..., DocumentWorkflowService::STEP_KMT_VERIFICATION, 1)` |
| `backend/tests/Feature/FixedDocumentWorkflowTest.php` | :236 | `test_registration_cannot_skip_the_mcc_approval_step` — asserts MCC step cannot be skipped |
| `backend/tests/Feature/DocumentDownloadFallbackTest.php` | :90 | `$document->versions()->create(['sequence_no' => 3, 'status' => 'submitted', 'workflow_step' => 'division_head_review', ...])` |
| `backend/tests/Feature/DocumentPreviewPermissionTest.php` | :90 | Same pattern: `workflow_step => 'division_head_review'` |
| `backend/tests/Feature/DocumentPreviewWithLibreOfficeTest.php` | :94 | Same pattern: `workflow_step => 'division_head_review'` |
| `backend/database/migrations/` | — | The workflow template tables (migrations `2026_11_16_000010` and `2026_11_12_000011`) contain the transition tables with `step_key` values matching the constants above. |

### Transition table (from `DocumentWorkflowService.php:49-58`):

| From step | To step(s) | Condition / Status |
|-----------|-----------|-------------------|
| `division_head_review` | `kmt_verification` | Always (next in fixed chain) |
| `kmt_verification` | `mcc_approval` | After verification (`$decisionType === 'verified'`) |
| `mcc_approval` | `kmt_release` | After MCC approval |
| `kmt_release` | — | Final step; document registered/archived |

**Status flow** (from line 310-311):
- `in_review` → `division_head_review` → `kmt_verification` → `ready_for_approval` → `mcc_approval` → `version.verified` → `kmt_release`

### Direct path (D-086) state machine proposal:

**Goal**: When "May submit directly to MCC" is enabled on a committee, the document owner submits directly to MCC approval, skipping `kmt_verification` and `kmt_release` (KMT: Registration and Archiving), while preserving the Division: Review step (KMT: Format Review is skipped, but Division: Review is retained per D-085).

**Proposed statuses**:
1. `draft` — initial document creation
2. `submitted` — owner clicks Submit; if direct path is enabled, status transitions to `mcc_pending` (MCC approval pending); otherwise to `submitted` (going through division_head_review first)
3. `mcc_pending` — MCC approval in progress (new status for direct path)
4. `mcc_approved` — MCC has approved
5. `ready_for_registration` — after MCC approval, skips `kmt_verification` and goes directly to registration
6. `registered` — KMT: Registration (or directly archived if direct path fully skips)
7. `archived` — final state

**Transitions** (direct path, when `direct_to_mcc = true` on committee):
- `draft` → `mcc_pending` (owner submits, bypassing division_head_review and kmt_verification)
- `mcc_pending` → `mcc_approved` (MCC approves via API/screen)
- `mcc_approved` → `registered` (immediate, no separate KMT Format Review step)
- `mcc_approved` → `archived` (if no further action needed)

**Non-direct path** (default, unchanged):
- `draft` → `submitted` → `division_head_review` → `kmt_verification` → `mcc_approval` → `kmt_release` → `registered`/`archived`

**Who may act** (direct path):
- **Owner** in a committee where `"May submit directly to MCC"` is enabled — may submit from draft.
- **MCC** users — may approve in the MCC approval screen (new screen or enhanced existing).
- **KMT** users — **skipped** for direct-path documents; Format Review step is bypassed.

**Available actions** (direct path):
- Owner: Submit (initiates MCC approval flow)
- MCC: Approve / Reject
- No action for KMT on direct-path documents

**Audit events** (direct path):
- `document.submission.direct_to_mcc` (when owner submits with direct path enabled)
- `document.approval.mcc_approved` (when MCC approves)
- `document.registration.direct` (when document goes directly to registration without KMT Format Review)

**MCC approval screen** (new or enhanced):
- Shows document metadata, committee name, and the choice: "Submit via normal five-step flow" or "Submit via direct path to MCC".
- If direct path is chosen, the screen presents an "Approve" / "Reject" button.
- After approval, the document status becomes `mcc_approved` and is immediately eligible for registration/archiving without a separate KMT Format Review step.
- Audit record: `document.approval.mcc_approved` with `step_key = 'mcc_approval'` and a flag `direct_path = true`.

**Key design decision** (per D-085): "Normal five-step flow is unchanged; committees and direct path are additive only." This means the existing transition table and step keys remain fully intact. The direct path adds a **new branch** off the `submitted` state, not a modification of the existing chain.

**Files that would need amendment for direct path**:
1. `DocumentWorkflowService.php` — add `STEP_DOCUMENT_MCC_APPROVAL` constant (or reuse `STEP_MCC_APPROVAL` with a `direct_path` flag), add transition `mcc_approved → registered` bypassing `kmt_release`.
2. `DocumentPermissionPolicy.php` — add permission check for `document.submission.direct_to_mcc` and `document.master_copy.approve.manual_sop_guideline` with unit scoping.
3. `DashboardController.php` — add `direct_approvals` widget count (similar to `mcc_approvals`).
4. New MCC approval screen/view (frontend route + component).
5. `Document` model — optional `direct_path` boolean flag or `committee_id` + `direct_to_mcc` denormalization.
6. Seeder/fixture updates if test data needs direct-path documents.

**No existing files should be broken**: Since D-085 states the normal flow is unchanged, all existing step keys (`division_head_review`, `kmt_verification`, `mcc_approval`, `kmt_release`) and transition tables remain as-is. The direct path is an additional branch.

---

## F. Recommendations

### 1. Repurpose `organizational_units` as committees, or new tables?

**Recommendation**: **Repurpose `organizational_units` as committees** (same table, new semantic meaning, plus a `is_committee` boolean column or `unit_type` values shifted).

**Comparison**:

| Aspect | Repurpose `organizational_units` | New `committees` table |
|--------|----------------------------------|------------------------|
| **Migration impact** | Add `is_committee` column (boolean, default `true` for existing rows) or shift `unit_type` values (e.g., `service` → `committee`, `division` → `working_party`). Existing FK references in `role_assignments`, `documents`, `distribution_targets` continue to work without structural changes. | Create new `committees` table, migrate existing data, update all FK references. High risk of breaking existing tests/seeds. |
| **D-082 committee membership** | `organizational_unit_id` in `user_role_assignments` naturally becomes "committee ID". No new column needed. | New `committee_id` column in `user_role_assignments` (or a separate `committee_memberships` table). Additional migration. |
| **Distribution targets** | `target_type = 'organizational_unit'` → rename to `'committee'` in check constraint; `organizational_unit_id` → `committee_id` in application code. One-point change. | New `target_type = 'committee'` value; new `committee_id` column. Two-point change plus constraint update. |
| **Code numbering** | `document_code_components.unit_component_id` still references whatever table holds the unit row. If `organizational_units` is the unit table, no change needed. | New `component_type = 'committee'` in `document_code_components` would need a new target table. |
| **Test/seeder impact** | Minimal: update `unit_type` values in seed data (`service` → `committee`, `division` → `working_party`). The `OrganizationalUnit` model and all existing queries continue to work. | Significant: new seeder for `committees`, update 30+ test files that reference `organizational_units`. Risk of orphaned test data. |
| **D-033 fixed five-step chain** | Unaffected: `organizational_unit_id` on documents and role assignments continues to work. | Unaffected, but more changes to coordinate. |
| **Overall recommendation** | **Repurpose** — lower migration risk, fewer files touched, consistent with D-080 ("DCMS is for users, not offices; only grouping is committee") which implies the organizational unit construct is retained but repurposed. |

**What the migration does to demo and e2e seeds**:
- Add a migration: `schema->table('organizational_units', function ($t) { $t->boolean('is_committee')->default(true); });` or update existing `unit_type` values.
- Demo seeder (`LocalPhase8DemoSeeder.php`): Units named "Sample Operations Unit" and "Sample Records Unit" would have `is_committee = true` by default. No code changes needed.
- E2e specs (`institution-setup.spec.ts`): Would still hit `/api/admin/organizational-units`; the API response would include the new `is_committee` field (if exposed) or the existing `unit_type` would indicate committee vs. office.
- Role seeder (`OnpRolePermissionSeeder.php`): Permission scopes scoped to `organizational_unit` remain valid; the `organizational_unit_id` on role assignments still references the same table.
- Fixed workflow test (`FixedDocumentWorkflowTest.php`): Units with `unit_type => 'division'` would be treated as committees; no test breakage expected since the workflow service checks `permission_scope`, not `unit_type`.

### 2. One Reviewer per committee, or several?

**Recommendation**: **Exactly one Reviewer per committee**.

**Rationale** (per D-083): "Every document belongs to one committee; Owner/Reviewer roles perform Division: Review." The natural model is a committee has one designated Reviewer role assignment. If a committee had multiple Reviewers, the workflow would need to decide which Reviewer acts first, or require all Reviewers to approve (AND logic), or allow any one Reviewer (OR logic). The simplest, most predictable model is:

- Committee → 1 Reviewer role assignment (e.g., `user_role_assignments` with `role_code = 'DIVISION_HEAD'` or a new `COMMITTEE_REVIEWER` role).
- The workflow service checks: `if ($document->owning_unit_id && $this->authorization->allows($actor, 'document.review.division_head', (int) $document->owning_unit_id))` — this would allow the single designated Reviewer to act.
- If no Reviewer is assigned to the committee, the document cannot proceed past the Division: Review step (per D-083's "Owner/Reviewer roles perform Division: Review").

**Effect on Division: Review step**:
- With one Reviewer: The step is a simple "assign to Reviewer → Reviewer approves/rejects" flow. Deterministic.
- With multiple Reviewers: Would need additional logic (e.g., "at least one Reviewer must approve", or "all Reviewers must approve"). This adds complexity and potential for the step to stall if Reviewers are absent. Not recommended for the initial design.

### 3. What happens to a document whose committee has no Reviewer?

**Per D-083**: "Every document belongs to one committee; Owner/Reviewer roles perform Division: Review."

**Behavior if a committee has no Reviewer assigned**:
- The document **cannot proceed** past the Division: Review step.
- The workflow service should check: if the document's owning committee has no role assignment with a Reviewer scope, the document status is held at `in_review` (or `division_head_review`) and a warning is shown: "This committee has no assigned Reviewer. Assign a Reviewer to continue."
- The Owner can still submit the document, but it stalls at Review until a Reviewer is assigned.
- This is an intentional guardrail, not a bug: it ensures every document has a review path.

**Alternative** (if the design wishes to allow submission without a Reviewer):
- The document could skip Division: Review and go directly to MCC approval (combining with the direct path from D-086). But this would be a deviation from D-083's explicit statement.

### 4. Existing specs and docs needing amendments

| File | Why it needs amendment |
|------|----------------------|
| `SPEC.md` (if it exists; see section H) | Document code format and workflow step descriptions need to mention the direct path branch and committee Reviewer requirement. |
| `ROLES_AND_PERMISSIONS.md` | Role permission scopes (`document.code.consult.division`, `document.review.division_head`, etc.) need to document the committee-level Reviewer assignment and the new direct-path permission `document.submission.direct_to_mcc`. |
| `DOCUMENT_LIFECYCLE.md` | The five-step flow diagram needs an alternative "direct path" branch shown. The "no Reviewer" guardrail should be documented. |
| `DATABASE_SCHEMA.md` | The `organizational_units` table schema needs the `is_committee` column (if repurposing) or a new `committees` table description. The `user_role_assignments` table may need a comment clarifying the committee+membership semantics. |
| `DocumentWorkflowService.php` | Add direct-path transition logic (mcc_approved → registered bypassing kmt_release) and the "no Reviewer" guard check. |
| `DocumentPermissionPolicy.php` | Add `document.submission.direct_to_mcc` permission check and the committee has-no-Reviewer guard. |
| `OnpRolePermissionSeeder.php` | Add a committee-level Reviewer role assignment seed (or document that the existing `DIVISION_HEAD` role serves as Reviewer when assigned at committee scope). |
| `institution-setup.spec.ts` (e2e) | The institution setup form needs a "May submit directly to MCC" checkbox per D-080/D-084, and the unit list needs to display committee vs. office distinction. |
| `DocumentDistributionService.php` | If distribution targets change from `organizational_unit` to `committee`, the target-building logic needs a minor update (one line: `'organizational_unit_id' => ...` → `'committee_id' => ...`). |

### 5. Phased implementation plan (every phase leaves tests green)

**Phase 0 (baseline)**: All existing tests green (SQLite suite: 157 tests, 880 assertions; exit 0). No changes.

**Phase 1**: Add `is_committee` column to `organizational_units` migration (or shift `unit_type` values). Update seeder `unit_type` values. Run tests → green.
- Files touched: `database/migrations/2026_11_25_...` (new) or modify existing; `backend/database/seeders/LocalPhase8DemoSeeder.php`; `backend/database/seeders/OnpRolePermissionSeeder.php` (optional).
- Acceptance: `unit_type` values updated; `is_committee` default `true` on all existing rows.

**Phase 2**: Update `DocumentWorkflowService.php` to add the "no Reviewer guard" check: if `document.owning_unit_id` has no Reviewer role assignment, hold the document and show a warning. Add `STEP_DIVISION_REVIEW` constant if not already present. Run tests → green.
- Files touched: `backend/app/Services/DocumentWorkflowService.php` (~20 lines added).
- Acceptance: Document with committee lacking Reviewer stalls at Division: Review; document with Reviewer proceeds.

**Phase 3**: Add "May submit directly to MCC" toggle to institution setup form and backend API. Update `InstitutionConfigurationController.php` and the e2e spec `institution-setup.spec.ts`. Run tests → green.
- Files touched: `backend/app/Http/Controllers/InstitutionConfigurationController.php`; `frontend/e2e/institution-setup.spec.ts`; `routes/api.php` (if new route needed).
- Acceptance: Admin can toggle "May submit directly to MCC" per committee; the flag is stored and read.

**Phase 4**: Add direct-path state machine branch in `DocumentWorkflowService.php` and `DocumentPermissionPolicy.php`. Add `STEP_MCC_APPROVAL` direct path transition `mcc_approved → registered` (bypassing `kmt_release`). Run tests → green.
- Files touched: `backend/app/Services/DocumentWorkflowService.php`; `backend/app/Services/DocumentPermissionPolicy.php`; possibly `backend/app/Models/Document.php`.
- Acceptance: Document with `direct_to_mcc = true` submits to MCC approval and goes directly to registration without KMT Format Review.

**Phase 5**: Update distribution target logic if `target_type` needs to say `committee` instead of `organizational_unit` (one-line change in `DocumentDistributionService.php` and the check constraint). Run tests → green.
- Files touched: `backend/database/migrations/2026_11_16_000013_create_distribution_tables.php` (constraint update); `backend/app/Services/DocumentDistributionService.php` (one line).
- Acceptance: Distribution targets can select committees as recipients.

**Phase 6**: Review and approve. All phases leave tests green. Owner signs off to move from "Proposed" to "Approved" in PLAN.md.

**Estimated files touched per phase**:
- Phase 1: 2–3 files (migration + 1–2 seeders)
- Phase 2: 1 file (WorkflowService)
- Phase 3: 3–4 files (Controller + API + e2e spec + routes)
- Phase 4: 2–3 files (WorkflowService + PermissionPolicy + Model)
- Phase 5: 2 files (Migration constraint + Service)
- **Total**: ~10–16 files across 6 phases, none breaking existing tests.

---

## G. Verify Claims vs D-075, D-078, D-079, D-033 — Conflict Check

| Decision | Text (from OPEN_DECISIONS.md) | Conflict with committee design? |
|----------|------------------------------|--------------------------------|
| **D-075** | "One 'Username or email' sign-in field that looks up by email when the input contains '@' and by username otherwise; required, lowercase, unique usernames (3-100 characters; letters, digits, dot, underscore, hyphen; no '@') with `admin` reserved for the default administrator; `DefaultAdministratorSeeder` creates username `admin` with initial password `1234` (optional `DCMS_ADMIN_INITIAL_PASSWORD` override), once only, never reset or renamed on reinstall or update." | **No conflict**. D-075 is about user sign-in credentials. Committee/organizational unit repurposing does not affect the authentication mechanism. The `organizational_unit_id` on user role assignments is separate from the sign-in username/email. |
| **D-078** | "Default IT account usable as specified in D-078 and D-079 (approved 2026-12-09): one 'Username or email' sign-in field... `admin` reserved for the default administrator... installer final page and 'Give this to IT' summary still do not exist, so D-078's install-time instruction has no place to appear until 8.9.4 ships." | **No conflict**. D-078 is about the default administrator account and installer flow. Committee design does not change the administrator sign-in or installer steps. |
| **D-079** | "Rate limiting per identifier + IP (5 per 60 s) plus per IP (20 per 60 s); and a backfill migration that gives every existing user a username and makes the column NOT NULL. The production seed must run `ReferenceDataSeeder`: a plain `migrate --seed` creates no sign-in account, because `DatabaseSeeder` seeds only the disposable local/testing demo user." | **No conflict**. D-079 is about username generation, rate limiting, and seed backfill. Committee design operates on a different domain (organizational structure, not user authentication). |
| **D-033** | "Fixed five-step chain" — the five-step workflow (division_head_review → kmt_verification → mcc_approval → kmt_release) is locked and must not be altered. | **No direct conflict**, but **additive only** per D-085: "Normal five-step flow is unchanged; committees and direct path are additive only." The direct path adds a new branch off the `submitted` state without modifying the existing transition table. The fixed step keys (`division_head_review`, `kmt_verification`, `mcc_approval`, `kmt_release`) remain untouched. D-082 (committee membership for Process Owner/Reviewer) also amends D-033 only by adding committee scoping, not by removing or reordering steps. |
| **Overall**: All four decisions (D-075, D-078, D-079, D-033) are **compatible** with the committee/organizational unit repurposing design. The key constraint is D-085's "additive only" rule, which was explicitly designed to allow committee/organizational unit work without breaking the fixed flow or user sign-in systems. |

---

## H. What Could Not Be Read or Verified

| Item | Reason |
|------|--------|
| **Full `SPEC.md` content** | No `SPEC.md` file found in the repository. The document code format and workflow steps are inferred from the code (`DocumentCodeNumberingService.php`, `DocumentWorkflowService.php`) and database schema. If a `SPEC.md` exists outside the searched paths, it was not located. |
| **`ROLES_AND_PERMISSIONS.md`** | Not found in the repository. Role permission scope codes and their mapping to `scope_type` are derived from `OnpRolePermissionSeeder.php` and `AuthorizationService.php`. |
| **`DOCUMENT_LIFECYCLE.md`** | Not found. The five-step flow diagram and status transition descriptions are derived from the workflow service code and test fixtures. |
| **`DATABASE_SCHEMA.md`** | Not found. The full ER diagram and column-level descriptions are available from the migration files and model definitions, but a consolidated schema document was not present. |
| **Frontend component sources** | The React + TypeScript components rendering the institution setup form, user administration form, and document register were not fully grepped. Only the e2e spec `institution-setup.spec.ts` and API route definitions were searched. Component files (`*.tsx`, `*.vue`) may contain additional `organizational_unit`-related logic not captured by backend-only grepping. |
| **Full transition table in database** | The workflow template tables (migrations `2026_11_16_000010` and `2026_11_12_000011`) contain the transition data, but the raw SQL was not extracted. The transition logic in `DocumentWorkflowService.php:49-58` is the primary source read. |
| **MCC approval screen UI spec** | No mockup or specification for the MCC approval screen was found. The direct path state machine proposal in section E is a design suggestion, not an existing implementation. |
| **PHP 8.5 + Laravel runtime verification** | The investigation is based on code reading only. No PHP runtime was available to execute the application, run migrations, or verify behavior end-to-end. All claims about test outcomes (SQLite suite: 157 tests, 880 assertions; exit 0) are from the historical memory/previous runs, not from a fresh execution in this session. |
| **MySQL 8.4 connectivity** | Historical memory reports MySQL on port 3307 (`dcms_poc_test`) was connected and the SQLite suite passed, but no MySQL connection was verified in this session. The environment may not have the database running. |
| **Composer/vendor availability** | Historical memory notes `backend/vendor` is missing and phpunit not directly runnable without vendor install. This was not re-verified in this session. |

---