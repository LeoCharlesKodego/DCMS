<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Prior Institution setup builds submitted is_committee=false because
        // their form read a checkbox that was not rendered. That screen only
        // creates committees, so repair those existing rows during upgrade.
        DB::table('organizational_units')
            ->where('is_committee', false)
            ->update(['is_committee' => true]);
    }

    public function down(): void
    {
        // Deliberately no-op: the old false value cannot be distinguished from
        // intentionally non-committee rows after the repair has run.
    }
};
