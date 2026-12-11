<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\OnpRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function administrator(): User
    {
        $this->seed(OnpRolePermissionSeeder::class);

        return User::factory()->create([
            'name' => 'IT Administrator',
            'email' => 'it.admin@example.test',
            'is_system_admin' => true,
            'is_active' => true,
        ]);
    }

    private function unit(string $name = 'Sample Operations Unit'): OrganizationalUnit
    {
        return OrganizationalUnit::query()->create([
            'name' => $name, 'unit_type' => 'section_unit', 'is_active' => true,
        ]);
    }

    public function test_admin_creates_an_account_that_must_change_its_temporary_password(): void
    {
        $admin = $this->administrator();

        $response = $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Sample Process Owner',
            'username' => 'sample.owner',
            'email' => 'owner@example.test',
            'password' => 'Temporary!2026',
            'password_confirmation' => 'Temporary!2026',
        ])->assertCreated();

        $response->assertJsonPath('user.must_change_password', true)
            ->assertJsonPath('user.username', 'sample.owner')
            ->assertJsonMissingPath('user.password');

        $created = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($created->must_change_password);
        $this->assertSame('sample.owner', $created->username);
        $this->assertDatabaseHas('account_security_events', [
            'event_type' => 'user_created',
            'target_user_id' => $created->id,
            'actor_user_id' => $admin->id,
        ]);

        $this->postJson('/api/auth/login', ['login' => 'owner@example.test', 'password' => 'Temporary!2026'])->assertOk()
            ->assertJsonPath('user.must_change_password', true);
        $this->getJson('/api/documents')->assertStatus(409);
    }

    public function test_admin_assigns_and_ends_a_unit_scoped_role(): void
    {
        $admin = $this->administrator();
        $unit = $this->unit();
        $owner = Role::query()->where('code', 'PROCESS_OWNER')->firstOrFail();
        $user = User::factory()->create(['must_change_password' => false]);

        // A unit-scoped role needs its unit.
        $this->actingAs($admin)->postJson('/api/admin/users/'.$user->id.'/role-assignments', [
            'role_id' => $owner->id,
            'work_scope' => 'Sample Operations Unit',
            'valid_from' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors('organizational_unit_id');

        $assignmentId = $this->actingAs($admin)->postJson('/api/admin/users/'.$user->id.'/role-assignments', [
            'role_id' => $owner->id,
            'organizational_unit_id' => $unit->id,
            'work_scope' => 'Sample Operations Unit',
            'valid_from' => now()->toDateString(),
        ])->assertCreated()->json('assignment.id');

        $this->assertDatabaseHas('user_role_assignments', [
            'id' => $assignmentId,
            'user_id' => $user->id,
            'organizational_unit_id' => $unit->id,
        ]);
        $this->assertDatabaseHas('account_security_events', ['event_type' => 'role_assigned', 'target_user_id' => $user->id]);

        $this->actingAs($admin)->patchJson('/api/admin/role-assignments/'.$assignmentId, [
            'valid_until' => now()->toDateString(),
        ])->assertOk();

        $this->assertNotNull($user->roleAssignments()->find($assignmentId)->valid_until);
        $this->assertDatabaseHas('account_security_events', ['event_type' => 'role_assignment_ended', 'target_user_id' => $user->id]);
    }

    public function test_deactivating_an_account_blocks_sign_in(): void
    {
        $admin = $this->administrator();
        $user = User::factory()->create([
            'email' => 'deactivated@example.test',
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/login', ['login' => 'deactivated@example.test', 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();

        $this->actingAs($admin)->patchJson('/api/admin/users/'.$user->id, [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'is_active' => false,
        ])->assertOk()->assertJsonPath('user.is_active', false);

        $this->postJson('/api/auth/login', ['login' => 'deactivated@example.test', 'password' => 'password'])
            ->assertStatus(422);
        $this->assertDatabaseHas('account_security_events', ['event_type' => 'user_deactivated', 'target_user_id' => $user->id]);
    }

    public function test_account_with_history_cannot_be_deleted(): void
    {
        $admin = $this->administrator();
        $user = User::factory()->create(['must_change_password' => false]);

        // Any audit entry counts as history, including the creation entry.
        DB::table('account_security_events')->insert([
            'actor_user_id' => $admin->id, 'actor_name' => $admin->name,
            'target_user_id' => $user->id, 'target_name' => $user->name, 'target_email' => $user->email,
            'event_type' => 'user_created', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($admin)->deleteJson('/api/admin/users/'.$user->id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'This account has document, workflow or audit history and can only be deactivated.');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_account_without_history_can_be_deleted(): void
    {
        $admin = $this->administrator();
        $user = User::factory()->create(['must_change_password' => false]);

        $this->actingAs($admin)->deleteJson('/api/admin/users/'.$user->id)->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('account_security_events', ['event_type' => 'user_deleted', 'target_email' => $user->email]);
    }

    public function test_default_administrator_is_refused_a_workflow_role(): void
    {
        $admin = $this->administrator();
        $owner = Role::query()->where('code', 'PROCESS_OWNER')->firstOrFail();
        $unit = $this->unit();
        $default = User::factory()->create([
            'name' => 'Default Administrator',
            'is_system_admin' => true,
            'is_default_admin' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)->postJson('/api/admin/users/'.$default->id.'/role-assignments', [
            'role_id' => $owner->id,
            'organizational_unit_id' => $unit->id,
            'work_scope' => 'Anywhere',
            'valid_from' => now()->toDateString(),
        ])->assertStatus(422);

        $this->assertSame(0, $default->roleAssignments()->count());
    }

    public function test_admin_can_create_and_edit_an_organizational_unit(): void
    {
        $admin = $this->administrator();

        $unitId = $this->actingAs($admin)->postJson('/api/admin/organizational-units', [
            'name' => 'Sample Unit', 'unit_type' => 'service',
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->patchJson('/api/admin/organizational-units/'.$unitId, [
            'name' => 'Renamed Sample Unit', 'unit_type' => 'service', 'is_active' => true,
        ])->assertOk()->assertJsonPath('data.name', 'Renamed Sample Unit');

        $this->assertDatabaseHas('audit_events', [
            'target_type' => 'organizational_unit',
            'target_id' => $unitId,
            'actor_user_id' => $admin->id,
            'event_type' => 'unit.created',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'target_type' => 'organizational_unit',
            'target_id' => $unitId,
            'event_type' => 'unit.updated',
        ]);
    }

    public function test_every_admin_account_action_is_audited_without_passwords(): void
    {
        $admin = $this->administrator();

        $userId = $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Audited User', 'username' => 'audited', 'email' => 'audited@example.test',
            'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
        ])->assertCreated()->json('user.id');

        $this->actingAs($admin)->patchJson('/api/admin/users/'.$userId, [
            'name' => 'Audited User Updated', 'username' => 'audited.user',
            'email' => 'audited@example.test', 'is_active' => true,
        ])->assertOk();

        $events = DB::table('account_security_events')->where('target_user_id', $userId)->get();
        $this->assertTrue($events->contains('event_type', 'user_created'));
        $this->assertTrue($events->contains('event_type', 'user_updated'));
        foreach ($events as $event) {
            $this->assertSame($admin->id, (int) $event->actor_user_id);
            $this->assertStringNotContainsString('Temporary!2026', (string) $event->reason);
            $this->assertStringNotContainsString('$2y$', (string) $event->reason);
        }
    }
}
