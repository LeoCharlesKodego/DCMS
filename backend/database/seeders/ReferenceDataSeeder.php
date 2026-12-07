<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * REFERENCE data only: roles, permissions, the official ONP code lists and the
 * permanent default administrator. No demo documents, demo users or demo units.
 *
 * Demo accounts and sample documents live in LocalPhase8DemoSeeder and are loaded
 * on demand with: php artisan dcms:dev-sample-documents
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OnpRolePermissionSeeder::class,
            OnpCodeListSeeder::class,
            DefaultAdministratorSeeder::class,
        ]);
    }
}
