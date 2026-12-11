<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * OPTIONAL demo/institution-specific data. Never run by migrations, the
 * installer, `DatabaseSeeder`, or a plain `db:seed`.
 *
 * Loads the official ONP code-list source material as editable data and then the
 * fictional local demo institution, committees, accounts and sample documents.
 * Use it only for development, tests, or a deliberate ONP demonstration:
 *
 *   php artisan db:seed --class=DemoInstitutionSeeder --force
 */
class DemoInstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OnpCodeListSeeder::class,
            LocalPhase8DemoSeeder::class,
        ]);
    }
}
