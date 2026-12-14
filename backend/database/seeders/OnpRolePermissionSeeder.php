<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OnpRolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'document.code.assign' => 'Document Control assigns document codes after validating the request form.',
            'document.registry.view' => 'Access to register records required by the assigned document-control duty.',
            'document.register' => 'Document Control registers documents and maintains the document-control records.',
            'document.release.registered' => 'Registration and release are assigned to Document Control.',
            'document.stamp' => 'Document Control stamps controlled documents.',
            'document.distribute' => 'Document Control distributes and controls documents.',
            'document.audit.annual' => 'Annual physical inventory and register audit duty for Document Control and the Quality Management Representative.',
            'document.create_revise' => 'Process Owner creates and revises unit documents and maintains content accuracy.',
            'document.review.periodic' => 'Process Owner reviews each document every three years or sooner.',
            'document.copy_list.maintain' => 'Process Owner maintains the unit list of authorized copies.',
            'document.submission.verify' => 'Document Control verifies submission checks and returns submissions for revision.',
            'document.review.division_head' => 'Reviewer reviews manuals, SOPs, and guidelines.',
            'document.master_copy.approve.manual_sop_guideline' => 'Final Approver approves Master Copies of manuals, SOPs, and guidelines.',
            'document.code.consult.division' => 'Reviewer is consulted on committee-specific codes and high-risk content.',
            'document.code.approve.high_risk' => 'Quality Management Committee approves codes for high-risk documents.',
            'qms.requirements.identify' => 'Management Committee identifies required QMS documentation.',
            'form.internal.approve_before_coding' => 'Forms Committee approves internal forms before Document Control coding.',
            'document.copy.safeguard' => 'Authorized Person safeguards authorized copies in their unit.',
            'records.manage' => 'Document Control manages operational records and approves disposition.',
            'document.cascade' => 'Supervisor cascades documents to staff.',
        ];

        $roles = [
            'MCC' => ['Final Approver', ['document.master_copy.approve.manual_sop_guideline' => 'institution', 'document.registry.view' => 'institution']],
            'QMR' => ['Quality Management Representative', ['document.audit.annual' => 'institution', 'document.registry.view' => 'institution']],
            'KMT' => ['Document Control', ['document.code.assign' => 'institution', 'document.submission.verify' => 'institution', 'document.register' => 'institution', 'document.release.registered' => 'institution', 'document.stamp' => 'institution', 'document.distribute' => 'institution', 'document.audit.annual' => 'institution', 'document.registry.view' => 'institution', 'records.manage' => 'institution']],
            'PROCESS_OWNER' => ['Process Owner', ['document.create_revise' => 'organizational_unit', 'document.review.periodic' => 'organizational_unit', 'document.copy_list.maintain' => 'organizational_unit', 'document.registry.view' => 'organizational_unit']],
            'DIVISION_HEAD' => ['Reviewer', ['document.code.consult.division' => 'organizational_unit', 'document.review.division_head' => 'organizational_unit', 'document.create_revise' => 'organizational_unit', 'document.registry.view' => 'organizational_unit']],
            'DEPARTMENT_HEAD' => ['Department Head', ['document.registry.view' => 'organizational_unit']],
            'SERVICE_CHIEF' => ['Unit Chief', ['document.registry.view' => 'organizational_unit']],
            'QUALITY_MANAGEMENT_COMMITTEE' => ['Quality Management Committee', ['document.code.approve.high_risk' => 'institution']],
            'MANAGEMENT_COMMITTEE' => ['Management Committee', ['qms.requirements.identify' => 'institution']],
            'FORMS_COMMITTEE' => ['Forms Committee', ['form.internal.approve_before_coding' => 'institution']],
            'RMIC' => ['Records Management Committee', []],
            'AUTHORIZED_PERSON' => ['Authorized Person', ['document.copy.safeguard' => 'organizational_unit']],
            'SUPERVISOR_UNIT_SECTION_HEAD' => ['Supervisor', ['document.cascade' => 'organizational_unit']],
        ];

        DB::transaction(function () use ($permissions, $roles): void {
            $permissionModels = [];
            foreach ($permissions as $code => $description) {
                $permissionModels[$code] = Permission::query()->updateOrCreate(['code' => $code], ['description' => $description]);
            }

            foreach ($roles as $code => [$name, $grants]) {
                $role = Role::query()->where('code', $code)->first();
                if (! $role) {
                    $role = Role::query()->firstOrNew(['name' => $name]);
                }
                $role->fill(['code' => $code, 'name' => $name, 'is_active' => true])->save();

                $sync = [];
                foreach ($grants as $permissionCode => $scopeType) {
                    $sync[$permissionModels[$permissionCode]->id] = ['scope_type' => $scopeType];
                }
                $role->permissions()->sync($sync);
            }

            // The single fixed workflow has no stage for these grants. Remove any
            // row left by an earlier seed so the database matches the declaration.
            Permission::query()->whereIn('code', [
                'document.review.verify',
                'document.review.policy_specific_guideline_template',
            ])->delete();
        });
    }
}
