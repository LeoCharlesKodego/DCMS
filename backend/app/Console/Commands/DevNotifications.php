<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DevNotifications extends Command
{
    protected $signature = 'dcms:dev-notifications {--email=kmt@example.test : Existing demo account}';

    protected $description = 'Reset the sample read/unread notification pair for an existing demo account';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refused: fictional sample notifications are not available in production.');

            return self::FAILURE;
        }

        $email = mb_strtolower(trim((string) $this->option('email')));
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $this->error('No account exists for '.$email.'. Load the demo data first: bash backend/scripts/dev-local.sh --e2e-prepare');

            return self::FAILURE;
        }

        DB::table('user_notifications')->where('user_id', $user->id)->delete();
        DB::table('user_notifications')->insert([
            [
                'user_id' => $user->id,
                'event_type' => 'local.dev_sample',
                'title' => 'Sample unread notification',
                'body' => 'Local development data only.',
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $user->id,
                'event_type' => 'local.dev_sample',
                'title' => 'Sample read notification',
                'body' => 'Local development data only.',
                'read_at' => now(),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ],
        ]);

        $this->info('Sample notifications reset for '.$email.'.');

        return self::SUCCESS;
    }
}
