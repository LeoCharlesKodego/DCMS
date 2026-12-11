<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Username;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates the one permanent IT administrator account (D-078).
 *
 * The row is found by is_default_admin, never by username or email, so renaming
 * the account cannot produce a second default administrator. An existing default
 * administrator is never updated: its password, name, username and email are left
 * exactly as they are, including an older dcms.admin name after an upgrade.
 *
 * The username "admin" is reserved for this account (D-079); the seeder refuses
 * to run when another account already holds it.
 */
class DefaultAdministratorSeeder extends Seeder
{
    public const DEFAULT_USERNAME = 'admin';
    public const DEFAULT_NAME = 'DCMS Default Administrator';
    public const DEFAULT_EMAIL = 'admin@dcms.local';
    public const DEFAULT_INITIAL_PASSWORD = '1234';

    public function run(): void
    {
        if (User::query()->where('is_default_admin', true)->exists()) {
            $this->command?->getOutput()->writeln('<info>Default administrator already exists; nothing was changed.</info>');

            return;
        }

        $username = Username::normalize(self::DEFAULT_USERNAME);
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
            throw new RuntimeException(
                'The reserved username "'.$username.'" is already used by another account. '
                .'Rename that account (or remove it) before seeding the default administrator.'
            );
        }

        $initialPassword = trim((string) env('DCMS_ADMIN_INITIAL_PASSWORD', ''));
        $password = $initialPassword !== '' ? $initialPassword : self::DEFAULT_INITIAL_PASSWORD;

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

        $this->command?->getOutput()->writeln('<info>Default administrator created with username "'.$username.'". It must be replaced at first sign-in.</info>');
    }

    private function setting(string $key, string $default): string
    {
        $value = trim((string) env($key, ''));

        return $value !== '' ? $value : $default;
    }
}
