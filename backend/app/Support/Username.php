<?php

namespace App\Support;

use App\Models\User;
use Closure;

/**
 * One definition of a DCMS username (D-079).
 *
 * Stored and looked up lowercase so MySQL (case-insensitive collation) and
 * SQLite (case-sensitive) reject and find the same values. "admin" is reserved
 * for the permanent default administrator.
 */
final class Username
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 100;

    /** Lowercase only, because normalize() runs before validation. */
    public const PATTERN = '/^[a-z0-9._-]+$/';

    public const RESERVED = ['admin'];

    public static function normalize(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    public static function isReserved(string $value): bool
    {
        return in_array(self::normalize($value), self::RESERVED, true);
    }

    /**
     * Validation rules for an administrator-entered username.
     *
     * Normalize the input with normalize() before validating, so the unique
     * check and the reserved-name check compare the stored form.
     *
     * @return array<int, mixed>
     */
    public static function rules(?int $ignoreUserId = null, bool $allowReserved = false): array
    {
        return [
            'required',
            'string',
            'min:'.self::MIN_LENGTH,
            'max:'.self::MAX_LENGTH,
            'regex:'.self::PATTERN,
            function (string $attribute, mixed $value, Closure $fail) use ($allowReserved): void {
                if (! $allowReserved && self::isReserved((string) $value)) {
                    $fail('The username "admin" is reserved for the default administrator.');
                }
            },
            'unique:users,username'.($ignoreUserId ? ','.$ignoreUserId : ''),
        ];
    }

    /**
     * A deterministic username for a user created without one, derived from the
     * email local part and made unique against the stored rows.
     */
    public static function fromEmail(string $email, ?int $ignoreUserId = null): string
    {
        $local = strstr($email, '@', true) ?: $email;
        $base = preg_replace('/[^a-z0-9._-]/', '', mb_strtolower($local)) ?? '';
        $base = trim($base, '._-');

        if ($base === '' || self::isReserved($base)) {
            $base = 'user'.($ignoreUserId ?? '');
        }

        if (mb_strlen($base) < self::MIN_LENGTH) {
            $base = 'user'.($ignoreUserId ?? $base);
        }

        return self::unique($base, $ignoreUserId);
    }

    /** Appends a numeric suffix until no other account holds the candidate. */
    public static function unique(string $candidate, ?int $ignoreUserId = null): string
    {
        $base = mb_substr($candidate, 0, self::MAX_LENGTH);
        $try = $base;
        $suffix = 1;

        while (User::query()
            ->where('username', $try)
            ->when($ignoreUserId, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->exists()) {
            $suffix++;
            $tail = '.'.$suffix;
            $try = mb_substr($base, 0, self::MAX_LENGTH - mb_strlen($tail)).$tail;
        }

        return $try;
    }
}
