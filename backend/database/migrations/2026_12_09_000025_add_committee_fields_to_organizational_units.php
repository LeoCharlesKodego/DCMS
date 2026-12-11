<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizational_units', function (Blueprint $table) {
            $table->boolean('is_committee')->default(true)->after('unit_type');
            $table->boolean('direct_to_mcc')->default(false)->after('is_committee');
        });
    }

    public function down(): void
    {
        Schema::table('organizational_units', function (Blueprint $table) {
            $table->dropColumn(['is_committee', 'direct_to_mcc']);
        });
    }
};
