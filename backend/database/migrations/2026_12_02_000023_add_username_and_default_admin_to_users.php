<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Optional sign-in name. Login remains email-based; the name is for
            // administrator records and for the "change my username" screen.
            $table->string('username', 100)->nullable()->after('name');
            // Stable marker for the one permanent IT account. The seeder and the
            // guards find it by this flag, never by a username or email that may
            // change later.
            $table->boolean('is_default_admin')->default(false)->after('is_system_admin');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'is_default_admin']);
        });
    }
};
