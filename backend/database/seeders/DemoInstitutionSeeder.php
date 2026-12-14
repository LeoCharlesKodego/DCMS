<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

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
        if (app()->environment('production')) {
            throw new RuntimeException('Refused: DemoInstitutionSeeder writes institution-specific demo data and is only available outside production.');
        }

        $this->call([
            OnpCodeListSeeder::class,
            LocalPhase8DemoSeeder::class,
        ]);
    }
}
