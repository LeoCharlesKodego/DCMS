<?php

namespace App\Services;

use App\Models\User;

/**
 * Server-side protection for the permanent default administrator account.
 *
 * The account is found by the is_default_admin flag, so renaming the username or
 * changing the email never weakens these rules.
 */
class AdministratorAccountGuard
{
    /** Workflow roles the default administrator must never receive. */
    public const WORKFLOW_ROLE_CODES = ['PROCESS_OWNER', 'DIVISION_HEAD', 'KMT', 'MCC'];

    public function assertCanChange(User $target, string $action): void
    {
        abort_if(
            $target->is_default_admin,
            422,
            'The default administrator account cannot be '.$action.'.',
        );
    }

    public function assertCanDeactivate(User $target): void
    {
        $this->assertCanChange($target, 'deactivated');
    }

    public function assertCanDelete(User $target): void
    {
        $this->assertCanChange($target, 'deleted');
    }

    public function assertCanRemoveAdministrator(User $target): void
    {
        $this->assertCanChange($target, 'stripped of administrator access');
    }

    public function assertWorkflowRoleAllowed(User $target): void
    {
        abort_if(
            $target->is_default_admin || $target->is_system_admin,
            422,
            'Administrator accounts do not receive document workflow roles.',
        );
    }

    /** Keeps at least one active system administrator after a change. */
    public function assertAnotherActiveAdministratorExists(User $target): void
    {
        $remaining = User::query()
            ->where('is_system_admin', true)
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->exists();

        abort_unless($remaining, 422, 'At least one active system administrator must remain.');
    }
}
