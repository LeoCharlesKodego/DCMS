<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates the one permanent IT administrator account.
 *
 * The row is found by is_default_admin, never by username or email, so renaming
 * the account cannot produce a second default administrator. An existing default
 * administrator is never updated: its password, name, username and email are left
 * exactly as they are.
 */
class DefaultAdministratorSeeder extends Seeder
{
    public const DEFAULT_USERNAME = 'dcms.admin';
    public const DEFAULT_NAME = 'DCMS Default Administrator';
    public const DEFAULT_EMAIL = 'admin@dcms.local';

    public function run(): void
    {
        if (User::query()->where('is_default_admin', true)->exists()) {
            $this->command?->getOutput()->writeln('<info>Default administrator already exists; nothing was changed.</info>');

            return;
        }

        $username = $this->setting('DCMS_ADMIN_USERNAME', self::DEFAULT_USERNAME);
        $name = $this->setting('DCMS_ADMIN_NAME', self::DEFAULT_NAME);
        $email = mb_strtolower($this->setting('DCMS_ADMIN_EMAIL', self::DEFAULT_EMAIL));

        // An account already using the configured address is adopted rather than
        // duplicated, and nothing about it is reset.
        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            $existing->forceFill([
                'is_default_admin' => true,
                'is_system_admin' => true,
                'is_active' => true,
            ])->save();
            $this->command?->getOutput()->writeln('<info>Existing account marked as the default administrator; its credentials were not changed.</info>');

            return;
        }

        if (User::query()->where('username', $username)->exists()) {
            throw new RuntimeException('The username '.$username.' is already used by another account. Set DCMS_ADMIN_USERNAME to a free name.');
        }

        $initialPassword = (string) env('DCMS_ADMIN_INITIAL_PASSWORD', '');
        $generated = $initialPassword === '';
        $password = $generated ? Str::password(24) : $initialPassword;

        User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'is_system_admin' => true,
            'is_default_admin' => true,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        if ($generated) {
            $output = $this->command?->getOutput();
            $output?->writeln('');
            $output?->writeln('<comment>Default administrator: '.$username.' / '.$email.'</comment>');
            $output?->writeln('<comment>Temporary password (shown once, stored only as a hash): '.$password.'</comment>');
            $output?->writeln('<comment>It must be replaced at first sign-in.</comment>');
            $output?->writeln('');
        } else {
            $this->command?->getOutput()->writeln('<info>Default administrator created with the password from DCMS_ADMIN_INITIAL_PASSWORD.</info>');
        }
    }

    private function setting(string $key, string $default): string
    {
        $value = trim((string) env($key, ''));

        return $value !== '' ? $value : $default;
    }
}
