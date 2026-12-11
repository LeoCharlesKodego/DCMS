<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\AdministratorAccountGuard;
use Database\Seeders\DefaultAdministratorSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DefaultAdministratorTest extends TestCase
{
    use RefreshDatabase;

    private const INITIAL = '1234';

    private function seedDefaultAdmin(): User
    {
        $this->seed(DefaultAdministratorSeeder::class);

        return User::query()->where('is_default_admin', true)->firstOrFail();
    }

    private function secondAdministrator(): User
    {
        return User::factory()->create([
            'name' => 'Second IT Administrator',
            'email' => 'second.admin@example.test',
            'is_system_admin' => true,
            'is_active' => true,
        ]);
    }

    public function test_seeder_creates_one_administrator_and_never_resets_it(): void
    {
        $admin = $this->seedDefaultAdmin();

        $this->assertSame(DefaultAdministratorSeeder::DEFAULT_USERNAME, $admin->username);
        $this->assertTrue($admin->is_system_admin);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('1234', $admin->password));
        $this->assertSame(1, User::query()->count());

        // Change both the password and the username, then run the seeder again.
        $admin->forceFill(['password' => 'ChangedPass!2026', 'username' => 'renamed.admin'])->save();
        $this->seed(DefaultAdministratorSeeder::class);

        $this->assertSame(1, User::query()->count());
        $fresh = $admin->fresh();
        $this->assertSame('renamed.admin', $fresh->username);
        $this->assertTrue(Hash::check('ChangedPass!2026', $fresh->password));
        $this->assertTrue($fresh->is_default_admin);
    }

    public function test_renaming_the_username_creates_no_second_default_administrator(): void
    {
        $admin = $this->seedDefaultAdmin();
        $admin->forceFill(['username' => 'it.operations'])->save();

        $this->seed(DefaultAdministratorSeeder::class);

        $this->assertSame(1, User::query()->where('is_default_admin', true)->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_first_sign_in_forces_a_change_and_the_initial_password_cannot_be_reused(): void
    {
        $this->seedDefaultAdmin();

        $this->postJson('/api/auth/login', [
            'login' => DefaultAdministratorSeeder::DEFAULT_USERNAME,
            'password' => self::INITIAL,
        ])->assertOk()->assertJsonPath('user.must_change_password', true);

        // Any other endpoint waits for the password change.
        $this->getJson('/api/dashboard')->assertStatus(409)->assertJsonPath('code', 'password_change_required');

        // Reusing the temporary password is refused.
        $this->postJson('/api/auth/password', [
            'current_password' => self::INITIAL,
            'password' => self::INITIAL,
            'password_confirmation' => self::INITIAL,
        ])->assertStatus(422);

        $this->postJson('/api/auth/password', [
            'current_password' => self::INITIAL,
            'password' => 'Replacement!2026',
            'password_confirmation' => 'Replacement!2026',
        ])->assertOk()->assertJsonPath('user.must_change_password', false);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/login', [
            'login' => DefaultAdministratorSeeder::DEFAULT_USERNAME,
            'password' => self::INITIAL,
        ])->assertStatus(422);
    }

    public function test_the_initial_password_can_be_overridden_for_an_installation(): void
    {
        $_ENV['DCMS_ADMIN_INITIAL_PASSWORD'] = 'Override!2026';
        $_SERVER['DCMS_ADMIN_INITIAL_PASSWORD'] = 'Override!2026';

        try {
            $this->seedDefaultAdmin();

            $this->postJson('/api/auth/login', [
                'login' => DefaultAdministratorSeeder::DEFAULT_USERNAME,
                'password' => 'Override!2026',
            ])->assertOk();
        } finally {
            unset($_ENV['DCMS_ADMIN_INITIAL_PASSWORD'], $_SERVER['DCMS_ADMIN_INITIAL_PASSWORD']);
        }
    }

    public function test_default_administrator_cannot_be_deleted_deactivated_demoted_or_given_a_workflow_role(): void
    {
        $admin = $this->seedDefaultAdmin();
        $other = $this->secondAdministrator();

        $this->actingAs($other)->patchJson('/api/admin/users/'.$admin->id, [
            'name' => 'Renamed', 'email' => $admin->email, 'is_active' => false,
        ])->assertStatus(422);

        $this->actingAs($other)->deleteJson('/api/admin/users/'.$admin->id)->assertStatus(422);

        $this->actingAs($other)->postJson('/api/admin/users/'.$admin->id.'/role-assignments', [
            'role_id' => 1, 'work_scope' => 'Anywhere',
            'valid_from' => now()->toDateString(),
        ])->assertStatus(422);

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_default_admin);
        $this->assertSame(0, $admin->roleAssignments()->count());
    }

    public function test_last_active_administrator_guard_refuses_removal(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true, 'is_active' => true]);

        $this->expectException(HttpException::class);
        app(AdministratorAccountGuard::class)->assertAnotherActiveAdministratorExists($admin);
    }

    public function test_password_change_requires_the_current_password_and_is_audited_without_secrets(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true, 'is_active' => true, 'password' => 'password']);

        $this->actingAs($admin)->postJson('/api/auth/password', [
            'current_password' => 'wrong-password',
            'password' => 'Replacement!2026',
            'password_confirmation' => 'Replacement!2026',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'Replacement!2026',
            'password_confirmation' => 'Replacement!2026',
        ])->assertOk();

        $event = DB::table('account_security_events')->where('event_type', 'account_password_changed')->first();
        $this->assertNotNull($event);
        $this->assertSame($admin->id, (int) $event->actor_user_id);
        $this->assertSame($admin->id, (int) $event->target_user_id);
        $this->assertStringNotContainsString('Replacement!2026', (string) $event->reason);
        $this->assertStringNotContainsString('password', (string) $event->reason);
    }

    public function test_system_administrator_has_no_document_workflow_or_download_powers(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = User::query()->where('is_default_admin', true)->firstOrFail();
        $admin->forceFill(['must_change_password' => false])->save();

        $this->actingAs($admin);

        $type = \App\Models\DocumentType::query()->create(['code' => 'POL', 'name' => 'Policy', 'is_active' => true]);
        $unit = \App\Models\OrganizationalUnit::query()->create(['name' => 'Sample Unit', 'unit_type' => 'service', 'is_active' => true]);

        $this->getJson('/api/documents')->assertForbidden();
        $this->postJson('/api/documents', [
            'title' => 'Admin attempt',
            'document_type_id' => $type->id,
            'owning_unit_id' => $unit->id,
        ])->assertForbidden();
        // A document owned by someone else: the administrator still has no edit,
        // review or download authority over it.
        $owner = User::factory()->create();
        $document = Document::query()->create([
            'document_type_id' => $type->id,
            'owner_user_id' => $owner->id,
            'created_by_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'title' => 'Sample procedure',
            'current_revision_label' => '1.0',
            'status' => 'draft',
        ]);
        $version = DocumentVersion::query()->create([
            'document_id' => $document->id,
            'sequence_no' => 1,
            'revision_label' => '1.0',
            'status' => 'submitted',
            'workflow_step' => \App\Services\DocumentWorkflowService::STEP_DIVISION_HEAD,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $owner->id,
        ]);
        $file = \App\Models\DocumentFile::query()->create([
            'document_version_id' => $version->id,
            'original_filename' => 'sample.pdf',
            'storage_key' => 'documents/sample.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 10,
            'sha256' => str_repeat('a', 64),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
            'is_original' => true,
        ]);

        $this->postJson('/api/documents/'.$document->id.'/versions', [])->assertForbidden();
        $this->postJson('/api/documents/'.$document->id.'/versions/'.$version->id.'/files', [])->assertForbidden();
        $this->postJson('/api/documents/'.$document->id.'/versions/'.$version->id.'/actions', [
            'action' => 'register',
        ])->assertForbidden();
        $this->postJson('/api/documents/'.$document->id.'/versions/'.$version->id.'/workflow-decisions', [
            'decision_type' => 'reviewed',
        ])->assertForbidden();
        $this->postJson('/api/documents/'.$document->id.'/assign-code', [])->assertForbidden();
        $this->getJson('/api/document-files/'.$file->id.'/download')->assertForbidden();
        $this->assertSame(1, Document::query()->count());
    }

    public function test_reset_command_creates_a_new_temporary_password_and_audits_it(): void
    {
        $admin = $this->seedDefaultAdmin();
        $before = $admin->fresh()->password;

        $this->artisan('dcms:reset-admin-password')->assertExitCode(0);

        $after = $admin->fresh();
        $this->assertNotSame($before, $after->password);
        $this->assertTrue($after->must_change_password);
        $this->assertTrue(Hash::check(self::INITIAL, $after->password) === false);
        $this->assertDatabaseHas('account_security_events', [
            'event_type' => 'default_admin_password_reset',
            'target_user_id' => $admin->id,
        ]);

        // The initial password no longer signs in.
        $this->postJson('/api/auth/login', [
            'login' => DefaultAdministratorSeeder::DEFAULT_USERNAME,
            'password' => self::INITIAL,
        ])->assertStatus(422);
    }

    public function test_reset_command_fails_without_a_default_administrator(): void
    {
        $this->artisan('dcms:reset-admin-password')->assertExitCode(1);
    }

    public function test_fresh_reference_seeding_produces_one_user_and_no_documents(): void
    {
        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, Document::query()->count());
        $this->assertSame(0, DocumentVersion::query()->count());
        $this->assertSame(0, DB::table('organizational_units')->count());
        $this->assertGreaterThan(0, DB::table('roles')->count());
        $this->assertGreaterThan(0, DB::table('permissions')->count());
    }
}
