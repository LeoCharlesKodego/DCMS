<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSeedSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seed_creates_no_disposable_account_with_a_known_password(): void
    {
        // The suite runs as "testing"; make the seeder see production.
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame('production', app()->environment());
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseMissing('users', ['username' => 'test.user']);

        foreach (User::query()->get() as $user) {
            $this->assertFalse(
                Hash::check('password', (string) $user->password),
                'Seeding production created an account with the factory default password.',
            );
        }
    }

    public function test_default_seed_creates_only_neutral_reference_data(): void
    {
        // The shared TestCase marks setup complete; a fresh install is not.
        $this->markSetupIncomplete();

        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_default_admin', true)->sole();
        $this->assertTrue($admin->must_change_password);
        $this->assertSame('admin', $admin->username);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(13, Role::query()->count());

        // No institution identity, organization, document types, or records.
        $institution = DB::table('institutions')->where('id', 1)->first();
        $this->assertNotNull($institution);
        $this->assertSame('', (string) $institution->name);
        $this->assertNull($institution->setup_completed_at);
        $this->assertSame(0, DB::table('organizational_units')->count());
        $this->assertSame(0, DB::table('document_types')->count());
        $this->assertSame(0, DB::table('document_code_components')->count());
        $this->assertSame(0, DB::table('documents')->count());
    }
}
