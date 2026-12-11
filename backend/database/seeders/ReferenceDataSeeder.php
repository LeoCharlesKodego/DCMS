<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Institution-neutral REFERENCE data only: the configurable role/permission
 * starting points and the permanent default administrator. It creates no
 * institution identity, no committees, no document types, no code components,
 * no demo users and no sample documents.
 *
 * Institution-specific source data and demo records live in
 * DemoInstitutionSeeder and LocalPhase8DemoSeeder; neither is run by migrations,
 * the installer, or a plain `db:seed`.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OnpRolePermissionSeeder::class,
            DefaultAdministratorSeeder::class,
        ]);
    }
}
