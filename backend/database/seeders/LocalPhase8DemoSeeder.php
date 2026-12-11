<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Seed only a disposable localhost database with clearly fictional records.
 *
 * The seeder refuses production and is idempotent: running it again refreshes
 * the same fictional institution fixtures instead of duplicating them.
 */
class LocalPhase8DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Refused: LocalPhase8DemoSeeder writes fictional data and is only available outside production.');
        }

        $this->call(OnpRolePermissionSeeder::class);

        DB::table('institutions')->where('id', 1)->update([
            'name' => 'Sample Training Facility',
            'short_name' => 'DEMO',
            'facility_type' => 'Fictional training site',
            'timezone' => 'Asia/Manila',
            'updated_at' => now(),
        ]);

        $unit = DB::table('organizational_units')->where('name', 'Sample Operations Unit')->first();
        $unitId = $unit
            ? (int) $unit->id
            : DB::table('organizational_units')->insertGetId([
                'name' => 'Sample Operations Unit',
                'unit_type' => 'committee',
                'is_committee' => true,
                'direct_to_mcc' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $recordsUnit = DB::table('organizational_units')->where('name', 'Sample Records Unit')->first();
        if (! $recordsUnit) {
            DB::table('organizational_units')->insert([
                'name' => 'Sample Records Unit',
                'unit_type' => 'committee',
                'is_committee' => true,
                'direct_to_mcc' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! DB::table('document_types')->where('code', 'PROC')->exists()) {
            DB::table('document_types')->insert([
                'code' => 'PROC',
                'name' => 'Sample Procedure',
                'description' => 'Fictional document type for localhost testing only.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $component = function (string $key, ?int $parentId, string $type, string $code, string $name): int {
            $existing = DB::table('document_code_components')->where('source_key', 'LOCAL-DEMO-'.$key)->first();
            if ($existing) {
                return (int) $existing->id;
            }

            return DB::table('document_code_components')->insertGetId([
                'source_key' => 'LOCAL-DEMO-'.$key,
                'parent_service_id' => $parentId,
                'component_type' => $type,
                'code' => $code,
                'name' => $name,
                'source_group' => 'LOCAL FAKE TRAINING DATA',
                'source_flags' => null,
                'is_conflicted' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };
        $serviceId = $component('SERVICE', null, 'service', 'TRN', 'Training Service');
        $component('SECTION', $serviceId, 'section_unit', 'OPS', 'Operations Section');
        $component('DOCTYPE', null, 'document_type', 'PROC', 'Sample Procedure');

        $demoPassword = 'LocalDemo!2026';
        $users = [
            'process.owner@example.test' => ['Sample Process Owner', 'PROCESS_OWNER', $unitId],
            'kmt@example.test' => ['Sample KMT', 'KMT', null],
            'kmt.release@example.test' => ['Sample KMT Release Officer', 'KMT', null],
            'division.head@example.test' => ['Sample Reviewer', 'DIVISION_HEAD', $unitId],
            'reviewer.two@example.test' => ['Sample Second Reviewer', 'DIVISION_HEAD', $unitId],
            'mcc@example.test' => ['Sample MCC', 'MCC', null],
            'rmic@example.test' => ['Sample RMIC', 'RMIC', null],
        ];

        foreach ($users as $email => [$name, $roleCode, $scopeUnitId]) {
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make($demoPassword), 'is_active' => true, 'is_system_admin' => false, 'must_change_password' => false],
            );
            $role = Role::query()->where('code', $roleCode)->firstOrFail();
            $user->roleAssignments()->updateOrCreate(
                ['role_id' => $role->id],
                ['organizational_unit_id' => $scopeUnitId, 'work_scope' => 'Fictional localhost test assignment', 'valid_from' => now()->toDateString(), 'valid_until' => null],
            );
        }

        // A technical administrator has no document-control role; a staff recipient gets no approval authority.
        User::query()->updateOrCreate(
            ['email' => 'system.admin@example.test'],
            ['name' => 'Sample System Administrator', 'password' => Hash::make($demoPassword), 'is_active' => true, 'is_system_admin' => true, 'must_change_password' => false],
        );
        User::query()->updateOrCreate(
            ['email' => 'staff.recipient@example.test'],
            ['name' => 'Sample Staff Recipient', 'password' => Hash::make($demoPassword), 'is_active' => true, 'is_system_admin' => false, 'must_change_password' => false],
        );
        // The fixed five-step workflow needs no per-type template rows here: the
        // Process Owner proposes the effective date after approval, then KMT confirms
        // it and releases the version through the lifecycle service.

        // A demo database is a finished installation: record the Host network and
        // let SetupStatus stamp completion from the seeded data so browser tests
        // and staff sign-in behave like a configured system.
        DB::table('institutions')->where('id', 1)->update([
            'host_network_configured_at' => now(),
            'host_network_address' => '127.0.0.1',
            'host_network_port' => 8800,
            'updated_at' => now(),
        ]);
        app(\App\Services\SetupStatus::class)->report();
    }
}
