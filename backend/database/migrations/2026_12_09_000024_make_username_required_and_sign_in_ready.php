<?php

use App\Support\Username;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Usernames are a sign-in identifier from D-079 on, not a display label, so
 * every account needs one before the column can become NOT NULL.
 *
 * The backfill derives a name from the email local part, keeps it inside the
 * allowed characters, never produces the reserved "admin", keeps at least three
 * characters (falling back to user<id>), and resolves collisions with a numeric
 * suffix. Existing values are lowercased first, and values that differ only by
 * case are made distinct, so MySQL and SQLite hold the same usernames.
 *
 * down() can only make the column nullable again; the nulls it replaced are gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $taken = $this->normalizeExistingUsernames();
        $this->backfillMissingUsernames($taken);

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', Username::MAX_LENGTH)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', Username::MAX_LENGTH)->nullable()->change();
        });
    }

    /**
     * @return array<int, string> the usernames already in use after normalizing
     */
    private function normalizeExistingUsernames(): array
    {
        $rows = DB::table('users')->select('id', 'username')->whereNotNull('username')->orderBy('id')->get();
        $taken = [];

        foreach ($rows as $row) {
            $value = $this->allowed($row->username) ? Username::normalize($row->username) : '';
            $value = $this->usable($value, (int) $row->id, $taken);

            if ($value !== $row->username) {
                DB::table('users')->where('id', $row->id)->update(['username' => $value]);
            }

            $taken[] = $value;
        }

        return $taken;
    }

    /**
     * @param  array<int, string>  $taken
     */
    private function backfillMissingUsernames(array $taken): void
    {
        $rows = DB::table('users')->select('id', 'email')->whereNull('username')->orderBy('id')->get();

        foreach ($rows as $row) {
            $email = (string) $row->email;
            $local = strstr($email, '@', true) ?: $email;
            $base = preg_replace('/[^a-z0-9._-]/', '', mb_strtolower($local)) ?? '';
            $base = trim($base, '._-');

            $value = $this->usable($base, (int) $row->id, $taken);
            DB::table('users')->where('id', $row->id)->update(['username' => $value]);
            $taken[] = $value;
        }
    }

    /**
     * A candidate that satisfies the rules, is not reserved, and does not clash
     * with a username already assigned in this migration.
     *
     * @param  array<int, string>  $taken
     */
    private function usable(string $candidate, int $id, array $taken): string
    {
        $base = mb_substr($candidate, 0, Username::MAX_LENGTH);

        if ($base === '' || mb_strlen($base) < Username::MIN_LENGTH || Username::isReserved($base)) {
            $base = 'user'.$id;
        }

        $try = $base;
        $suffix = 1;

        while (in_array($try, $taken, true)) {
            $suffix++;
            $tail = '.'.$suffix;
            $try = mb_substr($base, 0, Username::MAX_LENGTH - mb_strlen($tail)).$tail;
        }

        return $try;
    }

    private function allowed(string $value): bool
    {
        return preg_match(Username::PATTERN, Username::normalize($value)) === 1;
    }
};
