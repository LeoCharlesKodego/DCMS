<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            // Set once, when the four first-time setup items are completed.
            // Never cleared afterwards, so it cannot flip back to "required".
            $table->timestamp('setup_completed_at')->nullable()->after('logo_path');
            // Records that this Host's network choice was checked and accepted.
            $table->timestamp('host_network_configured_at')->nullable()->after('setup_completed_at');
            $table->string('host_network_address', 45)->nullable()->after('host_network_configured_at');
            $table->unsignedSmallInteger('host_network_port')->nullable()->after('host_network_address');
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn([
                'setup_completed_at',
                'host_network_configured_at',
                'host_network_address',
                'host_network_port',
            ]);
        });
    }
};
