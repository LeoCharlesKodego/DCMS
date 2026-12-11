<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            // SQLite cannot ALTER a table to change a check constraint;
            // target_type values are enforced by application validation.
            return;
        }

        DB::statement("ALTER TABLE distribution_targets DROP CONSTRAINT distribution_target_type_check");
        DB::statement("ALTER TABLE distribution_targets ADD CONSTRAINT distribution_target_type_check CHECK ((target_type = 'committee' AND organizational_unit_id IS NOT NULL AND role_id IS NULL AND user_id IS NULL) OR (target_type = 'role' AND organizational_unit_id IS NULL AND role_id IS NOT NULL AND user_id IS NULL) OR (target_type = 'user' AND organizational_unit_id IS NULL AND role_id IS NULL AND user_id IS NOT NULL))");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE distribution_targets DROP CONSTRAINT distribution_target_type_check");
        DB::statement("ALTER TABLE distribution_targets ADD CONSTRAINT distribution_target_type_check CHECK ((target_type = 'organizational_unit' AND organizational_unit_id IS NOT NULL AND role_id IS NULL AND user_id IS NULL) OR (target_type = 'role' AND organizational_unit_id IS NULL AND role_id IS NOT NULL AND user_id IS NULL) OR (target_type = 'user' AND organizational_unit_id IS NULL AND role_id IS NULL AND user_id IS NOT NULL))");
    }
};
