<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_reports_the_dcms_version_for_the_client_compatibility_check(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'application' => config('app.name'),
                'version' => config('app.version'),
                'api_version' => config('app.api_version'),
            ]);
    }
}
