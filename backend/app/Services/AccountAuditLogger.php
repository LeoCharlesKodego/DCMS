<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Writes account and access changes to account_security_events.
 *
 * Callers pass only a short reason. Passwords, temporary passwords and password
 * hashes must never be handed to this class or stored in the reason column.
 */
class AccountAuditLogger
{
    public function record(?User $actor, User $target, string $eventType, ?string $reason = null, ?int $targetUserId = null): void
    {
        DB::table('account_security_events')->insert([
            'actor_user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Server console',
            'second_authorized_person' => null,
            'target_user_id' => $targetUserId ?? ($target->exists ? $target->id : null),
            'target_name' => $target->name,
            'target_email' => $target->email,
            'event_type' => $eventType,
            'reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
