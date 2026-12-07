<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountAuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetAdminPassword extends Command
{
    protected $signature = 'dcms:reset-admin-password';

    protected $description = 'Reset the permanent default administrator password to a new random temporary password';

    public function handle(AccountAuditLogger $audit): int
    {
        if (PHP_SAPI !== 'cli') {
            $this->error('This command is only available from the server console.');

            return self::FAILURE;
        }

        $admin = User::query()->where('is_default_admin', true)->first();
        if (! $admin) {
            $this->error('No default administrator exists. Run: php artisan db:seed --class=DefaultAdministratorSeeder');

            return self::FAILURE;
        }

        $password = Str::password(24);

        $admin->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();

        $audit->record(null, $admin, 'default_admin_password_reset', 'Reset from the server console.');

        $this->newLine();
        $this->line('Default administrator: '.$admin->email);
        $this->line('New temporary password (shown once, stored only as a hash): '.$password);
        $this->line('It must be replaced at first sign-in.');
        $this->newLine();

        return self::SUCCESS;
    }
}
