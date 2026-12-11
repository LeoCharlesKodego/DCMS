<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Most feature tests describe a system that has already finished
        // first-time setup. The setup-gating tests call markSetupIncomplete()
        // to test the not-ready path explicitly.
        $this->markSetupComplete();
    }

    /** Simulates a finished first-time setup for the current test database. */
    protected function markSetupComplete(): void
    {
        if (! Schema::hasTable('institutions')) {
            return;
        }

        DB::table('institutions')->where('id', 1)->update([
            'setup_completed_at' => now(),
            'host_network_configured_at' => now(),
        ]);
    }

    /** Simulates a freshly installed, unfinished system. */
    protected function markSetupIncomplete(): void
    {
        DB::table('institutions')->where('id', 1)->update([
            'setup_completed_at' => null,
            'host_network_configured_at' => null,
        ]);
    }
}
