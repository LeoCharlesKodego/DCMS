<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * First-time institution setup status, computed from stored data.
 *
 * The four items replace the old hard-coded "Setup required" label. When all
 * four are met the completion time is written once; it is never removed, so a
 * later change (for example deactivating a committee) cannot make the system
 * look uninstalled again.
 */
class SetupStatus
{
    /**
     * @return array{
     *     completed: bool,
     *     completed_at: ?string,
     *     items: array<int, array{key: string, label: string, done: bool}>
     * }
     */
    public function report(): array
    {
        $institution = Institution::query()->find(1);

        $items = [
            [
                'key' => 'institution_name',
                'label' => 'The institution name is saved',
                'done' => trim((string) $institution?->name) !== '',
            ],
            [
                'key' => 'committee',
                'label' => 'At least one committee is added',
                'done' => OrganizationalUnit::query()
                    ->where('is_committee', true)
                    ->where('is_active', true)
                    ->exists(),
            ],
            [
                'key' => 'user',
                'label' => 'At least one non-administrator account exists',
                'done' => User::query()
                    ->where('is_system_admin', false)
                    ->where('is_active', true)
                    ->exists(),
            ],
            [
                'key' => 'host_network',
                'label' => 'The network for other PCs is checked and recorded',
                'done' => $institution?->host_network_configured_at !== null,
            ],
        ];

        $completedAt = $institution?->setup_completed_at;

        if ($completedAt === null && $this->allDone($items)) {
            $completedAt = $this->markCompleted();
        }

        if ($completedAt !== null) {
            // A completed system shows a completed checklist even if data is
            // changed later; the completion record is permanent.
            $items = array_map(fn (array $item) => ['done' => true] + $item, $items);
        }

        return [
            'completed' => $completedAt !== null,
            'completed_at' => $completedAt?->toIso8601String(),
            'items' => array_values($items),
        ];
    }

    /**
     * Cheap check for the request gate: once the completion time exists, no
     * per-request counting is needed.
     */
    public function isComplete(): bool
    {
        $completedAt = Institution::query()->whereKey(1)->value('setup_completed_at');

        return $completedAt !== null || $this->report()['completed'];
    }

    /**
     * Record the completion time once. The conditional update makes two
     * simultaneous requests harmless.
     */
    private function markCompleted(): ?\Illuminate\Support\Carbon
    {
        DB::table('institutions')
            ->where('id', 1)
            ->whereNull('setup_completed_at')
            ->update([
                'setup_completed_at' => now(),
                'updated_at' => now(),
            ]);

        return Institution::query()->find(1)?->setup_completed_at;
    }

    /** @param array<int, array{key: string, label: string, done: bool}> $items */
    private function allDone(array $items): bool
    {
        foreach ($items as $item) {
            if (! $item['done']) {
                return false;
            }
        }

        return true;
    }
}
