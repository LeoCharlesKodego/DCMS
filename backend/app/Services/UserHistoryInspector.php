<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Answers whether an account is referenced by any document, workflow or audit
 * record. Such accounts can only be deactivated, never deleted, so the audit
 * trail stays intact.
 */
class UserHistoryInspector
{
    public function hasHistory(User $user): bool
    {
        $id = $user->getKey();

        $documents = DB::table('documents')
            ->where(function ($query) use ($id): void {
                $query->where('owner_user_id', $id)
                    ->orWhere('created_by_user_id', $id)
                    ->orWhere('updated_by_user_id', $id)
                    ->orWhere('code_assigned_by_user_id', $id)
                    ->orWhere('registered_by_user_id', $id);
            })
            ->exists();

        return $documents
            || DB::table('document_versions')->where('created_by_user_id', $id)->exists()
            || DB::table('document_workflow_decisions')->where('actor_user_id', $id)->exists()
            || DB::table('audit_events')->where('actor_user_id', $id)->exists()
            || DB::table('distribution_recipients')->where('user_id', $id)->exists()
            || DB::table('account_security_events')
                ->where(function ($query) use ($id): void {
                    $query->where('actor_user_id', $id)->orWhere('target_user_id', $id);
                })
                ->exists();
    }
}
