<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Retiring the configurable workflow engine also retired the same-KMT
 * verify/release setting. The Phase 4B title-size setting and its change
 * history are unrelated and must survive the migration untouched.
 */
class WorkflowEngineMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_retiring_the_workflow_engine_keeps_the_title_size_setting_and_its_history(): void
    {
        $actor = User::query()->create([
            'name' => 'Migration Actor',
            'email' => 'migration-actor@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        $migration = require database_path('migrations/2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php');

        // Recreate the state immediately before the migration ran: both settings
        // and both histories existed.
        $migration->down();
        DB::table('phase4b_settings')->insert([
            ['key' => 'title_size_pt', 'value' => '16', 'changed_by_user_id' => $actor->id, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'same_kmt_verify_release', 'value' => '1', 'changed_by_user_id' => $actor->id, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('phase4b_setting_history')->insert([
            ['key' => 'title_size_pt', 'old_value' => '14', 'new_value' => '16', 'changed_by_user_id' => $actor->id, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'same_kmt_verify_release', 'old_value' => '0', 'new_value' => '1', 'changed_by_user_id' => $actor->id, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $migration->up();

        $this->assertDatabaseHas('phase4b_settings', ['key' => 'title_size_pt', 'value' => '16', 'changed_by_user_id' => $actor->id]);
        $this->assertDatabaseHas('phase4b_setting_history', [
            'key' => 'title_size_pt',
            'old_value' => '14',
            'new_value' => '16',
            'changed_by_user_id' => $actor->id,
        ]);
        $this->assertDatabaseMissing('phase4b_settings', ['key' => 'same_kmt_verify_release']);
        $this->assertDatabaseMissing('phase4b_setting_history', ['key' => 'same_kmt_verify_release']);
        $this->assertSame(1, DB::table('phase4b_settings')->count());
        $this->assertSame(1, DB::table('phase4b_setting_history')->count());
    }
}
