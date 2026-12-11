<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A1: only the system administrator may see or call institution setup.
 * A2: setup completion is computed from stored data and recorded once.
 * A3: only the system administrator may sign in before setup is complete.
 */
class InstitutionSetupAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    private function administrator(): User
    {
        return User::forceCreate([
            'name' => 'Setup Administrator',
            'username' => 'setup-admin',
            'email' => 'setup-admin@example.test',
            'password' => 'password',
            'is_active' => true,
            'is_system_admin' => true,
            'must_change_password' => false,
        ]);
    }

    /** A regular account whose only authority is the given source role. */
    private function roleUser(string $roleCode, ?int $committeeId = null): User
    {
        $user = User::forceCreate([
            'name' => 'Role '.$roleCode,
            'username' => strtolower(str_replace('_', '-', $roleCode)),
            'email' => strtolower(str_replace('_', '-', $roleCode)).'@example.test',
            'password' => 'password',
            'is_active' => true,
            'is_system_admin' => false,
            'must_change_password' => false,
        ]);

        $role = Role::query()->create([
            'code' => $roleCode,
            'name' => $roleCode,
            'is_active' => true,
        ]);

        UserRoleAssignment::query()->create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'organizational_unit_id' => $committeeId,
            'work_scope' => 'Institution-wide',
            'valid_from' => now()->subDay()->toDateString(),
            'valid_until' => null,
        ]);

        return $user;
    }

    private function committee(string $name = 'Records Committee'): OrganizationalUnit
    {
        return OrganizationalUnit::query()->create([
            'parent_id' => null,
            'name' => $name,
            'unit_type' => 'Committee',
            'is_committee' => true,
            'direct_to_mcc' => false,
            'is_active' => true,
        ]);
    }

    private function completeEverythingExcept(string $skip): void
    {
        if ($skip !== 'institution_name') {
            Institution::query()->whereKey(1)->update(['name' => 'Ospital ng Palawan']);
        } else {
            Institution::query()->whereKey(1)->update(['name' => '']);
        }

        if ($skip !== 'committee' && ! OrganizationalUnit::query()->exists()) {
            $this->committee();
        }

        if ($skip !== 'user' && ! User::query()->where('is_system_admin', false)->exists()) {
            $this->roleUser('PROCESS_OWNER');
        }

        if ($skip !== 'host_network') {
            Institution::query()->whereKey(1)->update(['host_network_configured_at' => now()]);
        }
    }

    public function test_only_the_system_administrator_can_open_the_setup_screens(): void
    {
        $this->markSetupIncomplete();
        $committee = $this->committee();

        $roles = [
            'Process Owner' => $this->roleUser('PROCESS_OWNER', $committee->id),
            'Reviewer' => $this->roleUser('DIVISION_HEAD', $committee->id),
            'KMT' => $this->roleUser('KMT'),
            'MCC' => $this->roleUser('MCC'),
            'Committee member' => $this->roleUser('SUPERVISOR_UNIT_SECTION_HEAD', $committee->id),
        ];

        $admin = $this->administrator();
        $this->actingAs($admin)->getJson('/api/admin/setup-status')->assertOk();
        $this->actingAs($admin)->getJson('/api/admin/institution')->assertOk();
        $this->actingAs($admin)->getJson('/api/admin/organizational-units')->assertOk();

        foreach ($roles as $label => $user) {
            $this->actingAs($user)->getJson('/api/admin/setup-status')
                ->assertForbidden();
            $this->actingAs($user)->getJson('/api/admin/institution')
                ->assertForbidden();
            $this->actingAs($user)->putJson('/api/admin/institution', ['name' => 'Changed'])
                ->assertForbidden();
            $this->actingAs($user)->getJson('/api/admin/organizational-units')
                ->assertForbidden();
            $this->actingAs($user)->postJson('/api/admin/organizational-units', ['name' => 'Changed', 'unit_type' => 'Committee'])
                ->assertForbidden();
            $this->actingAs($user)->patchJson('/api/admin/organizational-units/'.$committee->id, ['name' => 'Changed', 'unit_type' => 'Committee', 'is_active' => true])
                ->assertForbidden();
            $this->actingAs($user)->getJson('/api/admin/host-network/choices')
                ->assertForbidden();
            $this->actingAs($user)->postJson('/api/admin/host-network/check', ['address' => '127.0.0.1', 'port' => 8800])
                ->assertForbidden();

            $this->assertSame('Records Committee', $committee->fresh()->name, $label.' must not change setup data.');
        }
    }

    /** @return array<string, array{string}> */
    public static function missingItems(): array
    {
        return [
            'institution name' => ['institution_name'],
            'committee' => ['committee'],
            'non-administrator user' => ['user'],
            'host network' => ['host_network'],
        ];
    }

    #[DataProvider('missingItems')]
    public function test_each_missing_setup_item_is_reported(string $missing): void
    {
        $this->markSetupIncomplete();
        $this->completeEverythingExcept($missing);

        $response = $this->actingAs($this->administrator())
            ->getJson('/api/admin/setup-status')
            ->assertOk();

        $response->assertJsonPath('data.completed', false);
        $response->assertJsonPath('data.completed_at', null);

        $items = collect($response->json('data.items'))->keyBy('key');
        $this->assertFalse($items[$missing]['done'], $missing.' must be reported as not done.');
        foreach (array_diff(['institution_name', 'committee', 'user', 'host_network'], [$missing]) as $other) {
            $this->assertTrue($items[$other]['done'], $other.' must be reported as done.');
        }
    }

    public function test_setup_is_completed_once_and_never_reverts(): void
    {
        $this->markSetupIncomplete();
        $this->completeEverythingExcept('nothing');
        $admin = $this->administrator();

        $first = $this->actingAs($admin)
            ->getJson('/api/admin/setup-status')
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $completedAt = $first->json('data.completed_at');
        $this->assertNotNull($completedAt);
        $this->assertNotNull(Institution::query()->find(1)->setup_completed_at);

        // Changing data afterwards keeps the system complete and the timestamp.
        OrganizationalUnit::query()->update(['is_active' => false]);

        $second = $this->actingAs($admin)
            ->getJson('/api/admin/setup-status')
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.completed_at', $completedAt);

        foreach ($second->json('data.items') as $item) {
            $this->assertTrue($item['done'], 'A completed checklist stays ticked.');
        }
    }

    public function test_a_non_administrator_cannot_sign_in_before_setup_is_complete(): void
    {
        $this->markSetupIncomplete();
        $processOwner = $this->roleUser('PROCESS_OWNER');
        $administrator = $this->administrator();

        $this->postJson('/api/auth/login', ['login' => $processOwner->username, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('message', 'System is not ready yet. Please contact IT.');
        $this->assertGuest();

        $this->postJson('/api/auth/login', ['login' => $administrator->username, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.is_system_admin', true);
    }

    public function test_the_whole_system_is_gated_before_setup_and_open_afterwards(): void
    {
        $this->markSetupIncomplete();
        $processOwner = $this->roleUser('PROCESS_OWNER');

        $this->actingAs($processOwner)->getJson('/api/auth/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'System is not ready yet. Please contact IT.');
        $this->actingAs($this->administrator())->getJson('/api/auth/user')->assertOk();

        // Once setup is recorded, normal sign-in and session access open up.
        $this->completeEverythingExcept('nothing');
        app(\App\Services\SetupStatus::class)->report();

        $this->postJson('/api/auth/login', ['login' => $processOwner->username, 'password' => 'password'])
            ->assertOk();
        $this->actingAs($processOwner)->getJson('/api/auth/user')->assertOk();
    }
}
