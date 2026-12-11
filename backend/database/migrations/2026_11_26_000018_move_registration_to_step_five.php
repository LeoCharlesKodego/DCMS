<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-042: moves registration identity to step 5.
 *
 * - Code assignment no longer calls itself "registered": the document status
 *   becomes `code_assigned` and the old timestamps are renamed to
 *   `code_assigned_at` / `code_assigned_by_user_id`.
 * - Step 5 gets its own `registered_at` / `registered_by_user_id`.
 * - `revision_label` may be null before registration; the label is assigned in
 *   the registration transaction. Stored labels are never cleared, so imported
 *   source labels and legacy in-flight labels are preserved.
 * - The retired `scheduled` status and the pre-release effective-date handshake
 *   are replaced by registration, which records the effective date, retention,
 *   next review date, and supersession data.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('document_versions')
            ->select('document_id', 'revision_label', DB::raw('count(*) as copies'))
            ->whereNotNull('revision_label')
            ->groupBy('document_id', 'revision_label')
            ->havingRaw('count(*) > 1')
            ->orderBy('document_id')
            ->orderBy('revision_label')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $pairs = $duplicates
                ->map(fn ($row) => sprintf('document %d has %d versions labelled "%s"', (int) $row->document_id, (int) $row->copies, $row->revision_label))
                ->implode('; ');

            throw new \RuntimeException(
                'Registration migration aborted before changing anything: the unique revision label constraint cannot be added because duplicate (document_id, revision_label) pairs exist. '.$pairs
                .'. Rename or remove the duplicate labels, then run the migration again. No schema or data was modified.'
            );
        }

        // MySQL keeps a foreign key's name when its column is renamed, so the
        // old `documents_registered_by_user_id_foreign` would still exist and
        // block re-adding `registered_by_user_id` below. SQLite keeps foreign
        // keys inline and cannot drop them, so this step is MySQL-only.
        if ($this->isMySql()) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->dropForeign(['registered_by_user_id']);
            });
        }

        Schema::table('documents', function (Blueprint $table): void {
            $table->renameColumn('registered_at', 'code_assigned_at');
            $table->renameColumn('registered_by_user_id', 'code_assigned_by_user_id');
        });

        if ($this->isMySql()) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->foreign('code_assigned_by_user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('current_revision_label', 16)->nullable()->change();
            $table->timestamp('registered_at')->nullable()->after('code_assigned_at');
            $table->foreignId('registered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('next_review_date')->nullable()->after('effective_date');
        });

        Schema::table('document_versions', function (Blueprint $table): void {
            $table->string('revision_label', 16)->nullable()->change();
            $table->string('revision_kind', 8)->nullable()->after('revision_label');
            $table->date('next_review_date')->nullable()->after('effective_date');
            $table->timestamp('superseded_at')->nullable()->after('status');
            $table->string('supersession_remark', 16)->nullable()->after('superseded_at');
            $table->date('supersession_remark_date')->nullable()->after('supersession_remark');
            $table->unique(['document_id', 'revision_label']);
        });

        $importedDocumentIds = $this->importedDocumentIds();

        // The retired code-assignment status.
        $movedStatuses = DB::table('documents')->where('status', 'registered')->update(['status' => 'code_assigned']);

        // The retired scheduled state returns to waiting on step 5. Its stored
        // effective date is kept as the registration form's suggested date.
        $movedScheduled = DB::table('document_versions')->where('status', 'scheduled')->update(['status' => 'approved']);

        // Derive the revision kind for legacy in-flight versions so a later
        // registration can recompute a label if one is ever missing. This reads
        // the already-stored label; it does not change any label.
        $this->backfillRevisionKinds();

        // current_revision_label is a display cache written at registration. A
        // document with no released version has no Rev to show. Imported
        // documents keep the source label as preserved evidence.
        $clearedLabels = DB::table('documents')
            ->whereNotIn('id', $importedDocumentIds)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('document_versions')
                ->whereColumn('document_versions.document_id', 'documents.id')
                ->where('document_versions.status', 'released'))
            ->whereNotNull('current_revision_label')
            ->update(['current_revision_label' => null]);

        $registrationReport = $this->backfillRegistrationFromAudit();

        $summary = sprintf(
            'D-042 backfill: %d document status row(s) moved to code_assigned, %d scheduled version(s) moved to approved, %d current revision label(s) cleared, %d document(s) stamped as registered, %d document(s) left without a release audit event, %d legacy revision kind(s) derived.',
            $movedStatuses,
            $movedScheduled,
            $clearedLabels,
            $registrationReport['filled'],
            $registrationReport['unfilled'],
            $registrationReport['kinds'],
        );
        echo $summary."\n";
        \Illuminate\Support\Facades\Log::info($summary, $registrationReport);
    }

    public function down(): void
    {
        // Restore the retired scheduled state from its audit evidence.
        $scheduledVersionIds = DB::table('audit_events')
            ->where('event_type', 'version.scheduled')
            ->pluck('target_id')
            ->all();
        if ($scheduledVersionIds !== []) {
            DB::table('document_versions')
                ->whereIn('id', $scheduledVersionIds)
                ->where('status', 'approved')
                ->update(['status' => 'scheduled']);
        }

        // The unique revision label constraint must be gone before NULL labels
        // are filled with 1.0: two versions of one document may both be NULL
        // (the database treats NULLs as distinct), but not both be 1.0.
        Schema::table('document_versions', function (Blueprint $table): void {
            $table->dropUnique(['document_id', 'revision_label']);
        });

        // The display cache and the not-null revisions are restored from the
        // latest released version, or a neutral 1.0 when the document has none.
        DB::table('documents')->orderBy('id')->each(function ($document): void {
            if ($document->current_revision_label !== null) {
                return;
            }
            $label = DB::table('document_versions')
                ->where('document_id', $document->id)
                ->where('status', 'released')
                ->orderByDesc('sequence_no')
                ->value('revision_label');
            DB::table('documents')->where('id', $document->id)->update([
                'current_revision_label' => $label ?? '1.0',
            ]);
        });
        DB::table('document_versions')->whereNull('revision_label')->update(['revision_label' => '1.0']);
        DB::table('documents')->where('status', 'code_assigned')->update(['status' => 'registered']);

        Schema::table('document_versions', function (Blueprint $table): void {
            $table->dropColumn(['revision_kind', 'next_review_date', 'superseded_at', 'supersession_remark', 'supersession_remark_date']);
        });

        Schema::table('document_versions', function (Blueprint $table): void {
            $table->string('revision_label', 16)->nullable(false)->change();
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropForeign(['registered_by_user_id']);
            $table->dropColumn(['registered_at', 'registered_by_user_id', 'next_review_date']);
        });

        if ($this->isMySql()) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->dropForeign(['code_assigned_by_user_id']);
            });
        }

        Schema::table('documents', function (Blueprint $table): void {
            $table->renameColumn('code_assigned_at', 'registered_at');
            $table->renameColumn('code_assigned_by_user_id', 'registered_by_user_id');
        });

        if ($this->isMySql()) {
            Schema::table('documents', function (Blueprint $table): void {
                $table->foreign('registered_by_user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('current_revision_label', 16)->nullable(false)->change();
        });
    }

    private function isMySql(): bool
    {
        return DB::getDriverName() === 'mysql';
    }

    /** @return list<int> */
    private function importedDocumentIds(): array
    {
        if (! Schema::hasTable('document_migration_items')) {
            return [];
        }

        return DB::table('document_migration_items')
            ->whereNotNull('registered_document_id')
            ->pluck('registered_document_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function backfillRevisionKinds(): void
    {
        $versions = DB::table('document_versions')
            ->whereNull('revision_kind')
            ->whereNotNull('revision_label')
            ->orderBy('document_id')
            ->orderBy('sequence_no')
            ->get(['id', 'document_id', 'sequence_no', 'revision_label']);

        foreach ($versions as $version) {
            if (! preg_match('/^(\d+)\.(\d+)$/', (string) $version->revision_label, $current)) {
                continue;
            }

            $previousLabel = DB::table('document_versions')
                ->where('document_id', $version->document_id)
                ->where('sequence_no', '<', $version->sequence_no)
                ->where('status', 'released')
                ->orderByDesc('sequence_no')
                ->value('revision_label');

            if ($previousLabel === null || ! preg_match('/^(\d+)\.(\d+)$/', (string) $previousLabel, $previous)) {
                continue;
            }

            $kind = (int) $current[1] > (int) $previous[1] ? 'major' : 'minor';
            DB::table('document_versions')->where('id', $version->id)->update(['revision_kind' => $kind]);
        }
    }

    /**
     * A released version is the registration event. Recover the registration
     * timestamp and registering KMT from that version's release audit event.
     *
     * @return array{filled: int, unfilled: int, unfilled_document_ids: list<int>, kinds: int}
     */
    private function backfillRegistrationFromAudit(): array
    {
        $filled = 0;
        $unfilled = [];
        $documentIds = DB::table('documents')
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('document_versions')
                ->whereColumn('document_versions.document_id', 'documents.id')
                ->where('document_versions.status', 'released'))
            ->pluck('id');

        foreach ($documentIds as $documentId) {
            $versionId = DB::table('document_versions')
                ->where('document_id', $documentId)
                ->where('status', 'released')
                ->orderByDesc('sequence_no')
                ->value('id');

            $event = DB::table('audit_events')
                ->where('target_type', 'document_version')
                ->where('target_id', $versionId)
                ->where('event_type', 'version.released')
                ->orderBy('occurred_at')
                ->first(['occurred_at', 'actor_user_id']);

            if ($event === null) {
                $unfilled[] = (int) $documentId;
                continue;
            }

            DB::table('documents')->where('id', $documentId)->update([
                'registered_at' => $event->occurred_at,
                'registered_by_user_id' => $event->actor_user_id,
            ]);
            $filled++;
        }

        return [
            'filled' => $filled,
            'unfilled' => count($unfilled),
            'unfilled_document_ids' => $unfilled,
            'kinds' => DB::table('document_versions')->whereNotNull('revision_kind')->count(),
        ];
    }
};
