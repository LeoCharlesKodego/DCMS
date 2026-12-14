<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Institution-neutral (D-093): the default database seed creates only the
     * configurable roles/permissions and the default administrator. It creates
     * no sample account, no institution identity, no committees, units,
     * document types, code components, or documents.
     *
     * Institution-specific source material and fictional sample records live in
     * DemoInstitutionSeeder and are never run here, by a migration, or by the
     * installer.
     */
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);
    }
}
