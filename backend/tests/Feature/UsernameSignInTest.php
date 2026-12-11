<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Username;
use Database\Seeders\DefaultAdministratorSeeder;
use Database\Seeders\OnpRolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsernameSignInTest extends TestCase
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
            'must_change_password' => false,
        ]);
    }

    private function account(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Sample User',
            'username' => 'sample.user',
            'email' => 'sample.user@example.test',
            'password' => 'password',
            'is_active' => true,
            'must_change_password' => false,
        ], $attributes));
    }

    public function test_a_user_can_sign_in_with_their_username(): void
    {
        $this->account();

        $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.username', 'sample.user');
    }

    public function test_a_user_can_still_sign_in_with_their_email(): void
    {
        $this->account();

        $this->postJson('/api/auth/login', ['login' => 'sample.user@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.email', 'sample.user@example.test');
    }

    public function test_the_legacy_email_field_is_still_accepted(): void
    {
        $this->account();

        $this->postJson('/api/auth/login', ['email' => 'sample.user@example.test', 'password' => 'password'])
            ->assertOk();
    }

    public function test_username_lookup_is_case_insensitive(): void
    {
        $this->account(['username' => 'sample.user']);

        $this->postJson('/api/auth/login', ['login' => 'SAMPLE.User', 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/login', ['login' => 'sample.USER', 'password' => 'password'])->assertOk();
    }

    public function test_an_input_with_at_is_looked_up_by_email_not_username(): void
    {
        $this->account(['username' => 'sample.user', 'email' => 'other@example.test']);

        // The email exists, the username does not: only the email branch can work.
        $this->postJson('/api/auth/login', ['login' => 'other@example.test', 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/login', ['login' => 'sample.user@example.test', 'password' => 'password'])
            ->assertStatus(422);
    }

    public function test_unknown_account_and_wrong_password_share_one_generic_failure(): void
    {
        $this->account();

        $unknown = $this->postJson('/api/auth/login', ['login' => 'nobody.here', 'password' => 'password']);
        $wrong = $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'wrong-password']);

        $unknown->assertStatus(422);
        $wrong->assertStatus(422);
        $this->assertSame('The username, email or password is incorrect.', $unknown->json('message'));
        $this->assertSame($unknown->json('message'), $wrong->json('message'));
    }

    public function test_usernames_are_stored_lowercase_and_must_follow_the_rules(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Mixed Case', 'username' => ' Mixed.Case ', 'email' => 'mixed@example.test',
            'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
        ])->assertCreated()->assertJsonPath('user.username', 'mixed.case');

        foreach (['ab', 'has space', 'at@name', 'slash/name'] as $invalid) {
            $this->actingAs($admin)->postJson('/api/admin/users', [
                'name' => 'Invalid User', 'username' => $invalid, 'email' => 'invalid-'.md5($invalid).'@example.test',
                'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
            ])->assertStatus(422)->assertJsonValidationErrors('username');
        }

        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'No Username', 'email' => 'no-username@example.test',
            'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_a_username_must_be_unique_ignoring_case(): void
    {
        $admin = $this->administrator();
        $this->account(['username' => 'taken']);

        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Duplicate', 'username' => 'Taken', 'email' => 'duplicate@example.test',
            'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
        ])->assertStatus(422)->assertJsonValidationErrors('username');

        $this->assertSame(1, User::query()->where('username', 'taken')->count());
    }

    public function test_the_username_admin_is_reserved_for_the_default_administrator(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Fake Admin', 'username' => 'admin', 'email' => 'fake-admin@example.test',
            'password' => 'Temporary!2026', 'password_confirmation' => 'Temporary!2026',
        ])->assertStatus(422)->assertJsonValidationErrors('username');

        $this->actingAs($admin)->patchJson('/api/auth/account', [
            'name' => $admin->name, 'username' => 'Admin', 'email' => $admin->email,
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_the_default_administrator_may_keep_its_reserved_name(): void
    {
        $this->seed(DefaultAdministratorSeeder::class);
        $default = User::query()->where('is_default_admin', true)->firstOrFail();
        $default->forceFill(['must_change_password' => false])->save();

        $this->actingAs($default)->patchJson('/api/auth/account', [
            'name' => $default->name, 'username' => 'admin', 'email' => $default->email,
        ])->assertOk()->assertJsonPath('user.username', 'admin');
    }

    public function test_username_sign_in_still_obeys_the_forced_password_change(): void
    {
        $this->account(['username' => 'temp.user', 'password' => '1234', 'must_change_password' => true]);

        $this->postJson('/api/auth/login', ['login' => 'temp.user', 'password' => '1234'])
            ->assertOk()
            ->assertJsonPath('user.must_change_password', true);

        $this->getJson('/api/documents')->assertStatus(409)->assertJsonPath('code', 'password_change_required');
    }

    public function test_failed_sign_ins_are_limited_per_identifier_and_per_address(): void
    {
        $this->account();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'wrong-password'])
                ->assertStatus(422);
        }

        $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'password'])->assertStatus(429);

        // A different identifier still has its own budget, but the address limit
        // counts every failure: 20 in total, including the five above.
        $limited = 0;
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $response = $this->postJson('/api/auth/login', [
                'login' => 'other'.$attempt, 'password' => 'wrong-password',
            ]);
            if ($response->status() === 429) {
                $limited++;
            }
        }

        $this->assertGreaterThan(0, $limited, 'the per-address limit did not engage');
    }

    public function test_a_successful_sign_in_clears_the_identifier_limit(): void
    {
        $this->account();

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'wrong-password'])
                ->assertStatus(422);
        }

        $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();

        // The five-attempt budget starts again after a successful sign-in.
        $this->postJson('/api/auth/login', ['login' => 'sample.user', 'password' => 'password'])->assertOk();
    }

    public function test_the_users_table_requires_and_uniquely_indexes_usernames(): void
    {
        $this->account(['username' => 'unique.name']);

        try {
            DB::table('users')->insert([
                'name' => 'Missing Username',
                'email' => 'missing-username@example.test',
                'password' => bcrypt('password'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('a user row without a username was accepted');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        try {
            DB::table('users')->insert([
                'name' => 'Duplicate Username',
                'username' => 'unique.name',
                'email' => 'duplicate-username@example.test',
                'password' => bcrypt('password'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('a duplicate username was accepted by the database');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_a_missing_username_is_derived_from_the_email_and_never_reserved(): void
    {
        $derived = User::factory()->create(['email' => 'derived.name@example.test']);

        $this->assertSame('derived.name', $derived->username);

        $reservedLooking = User::factory()->create(['email' => 'admin@example.test']);

        $this->assertNotSame('admin', $reservedLooking->username);
        $this->assertSame('user', $reservedLooking->username);
    }

    public function test_normalizing_and_reserving_use_one_definition(): void
    {
        $this->assertSame('sample.user', Username::normalize('  Sample.User '));
        $this->assertTrue(Username::isReserved('ADMIN'));
        $this->assertFalse(Username::isReserved('administrator'));
    }
}
