<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->after('workflow_step');
            $table->index('reviewer_id', 'document_versions_reviewer_idx');
        });
    }

    public function down(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            // MySQL attaches the foreign key to the explicit reviewer index, so the
            // constraint must go before the index. SQLite rebuilds the table for the
            // same sequence, so one order works on both drivers.
            $table->dropForeign(['reviewer_id']);
            $table->dropIndex('document_versions_reviewer_idx');
            $table->dropColumn('reviewer_id');
        });
    }
};
