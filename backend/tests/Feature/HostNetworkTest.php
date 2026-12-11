<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Tests\TestCase;

class HostNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    private function systemAdministrator(): User
    {
        return User::forceCreate([
            'name' => 'Host Admin',
            'email' => 'host-admin@example.test',
            'password' => 'password',
            'is_active' => true,
            'is_system_admin' => true,
            'must_change_password' => false,
        ]);
    }

    private function regularUser(): User
    {
        return User::forceCreate([
            'name' => 'Regular User',
            'email' => 'regular@example.test',
            'password' => 'password',
            'is_active' => true,
            'is_system_admin' => false,
            'must_change_password' => false,
        ]);
    }

    public function test_system_administrator_can_list_host_network_choices(): void
    {
        $this->actingAs($this->systemAdministrator())
            ->getJson('/api/admin/host-network/choices')
            ->assertOk()
            ->assertJsonFragment(['IPAddress' => '127.0.0.1'])
            ->assertJsonStructure(['data' => ['choices' => [['Name', 'IPAddress', 'IsWireless', 'IsDynamic']]]]);
    }

    public function test_non_administrator_cannot_use_host_network_endpoints(): void
    {
        $user = $this->regularUser();

        $this->actingAs($user)->getJson('/api/admin/host-network/choices')->assertForbidden();
        $this->actingAs($user)->postJson('/api/admin/host-network/check', [
            'address' => '127.0.0.1',
            'port' => 8898,
        ])->assertForbidden();
    }

    public function test_admin_check_reports_loopback_assessment(): void
    {
        $this->actingAs($this->systemAdministrator())
            ->postJson('/api/admin/host-network/check', [
                'address' => '127.0.0.1',
                'port' => 8898,
            ])
            ->assertOk()
            ->assertJsonPath('data.Address', '127.0.0.1')
            ->assertJsonPath('data.BelongsToHost', true)
            ->assertJsonPath('data.IsLoopback', true);
    }

    public function test_check_rejects_an_invalid_address(): void
    {
        $this->actingAs($this->systemAdministrator())
            ->postJson('/api/admin/host-network/check', [
                'address' => 'not-an-ip-address',
                'port' => 8800,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('address');
    }
}
