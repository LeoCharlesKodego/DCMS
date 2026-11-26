<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migration DDL rebuilds SQLite tables, which cannot run inside the transaction
 * RefreshDatabase uses, so these tests migrate an uncommitted test database.
 */
class RegistrationMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_the_migration_refuses_to_run_when_duplicate_revision_labels_exist(): void
    {
        $migration = $this->migration();
        // Rewind to the pre-migration schema, where one document could hold two
        // drafts with the same revision label.
        $migration->down();

        $document = $this->document();
        $first = $document->versions()->create(['sequence_no' => 1, 'revision_label' => '1.0', 'status' => 'draft', 'created_by_user_id' => $document->owner_user_id]);
        $second = $document->versions()->create(['sequence_no' => 2, 'revision_label' => '1.0', 'status' => 'draft', 'created_by_user_id' => $document->owner_user_id]);

        try {
            $migration->up();
            $this->fail('The migration must refuse duplicate revision labels before altering the schema.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('aborted before changing anything', $exception->getMessage());
            $this->assertStringContainsString(sprintf('document %d has 2 versions labelled "1.0"', $document->id), $exception->getMessage());
        }

        // Nothing was altered: both versions still exist and no new column landed.
        $this->assertTrue(DocumentVersion::query()->whereKey($first->id)->exists());
        $this->assertTrue(DocumentVersion::query()->whereKey($second->id)->exists());
        $this->assertFalse(Schema::hasColumn('document_versions', 'revision_kind'));

        // Restore the migration for this test's teardown rollback.
        DocumentVersion::query()->where('document_id', $document->id)->delete();
        $migration->up();
    }

    public function test_rollback_drops_the_unique_revision_label_index_before_filling_null_labels(): void
    {
        $document = $this->document();
        // Two pending versions of one document may both be NULL: SQL treats NULLs
        // as distinct under the unique index. Filling both with 1.0 would collide
        // if the index had not been dropped first.
        $first = $document->versions()->create(['sequence_no' => 1, 'status' => 'draft', 'created_by_user_id' => $document->owner_user_id]);
        $second = $document->versions()->create(['sequence_no' => 2, 'status' => 'draft', 'created_by_user_id' => $document->owner_user_id]);

        $migration = $this->migration();
        $migration->down();

        $this->assertSame('1.0', $first->fresh()->revision_label);
        $this->assertSame('1.0', $second->fresh()->revision_label);
        $this->assertFalse(Schema::hasColumn('document_versions', 'revision_kind'));

        // Restore the migration for this test's teardown rollback.
        DocumentVersion::query()->where('document_id', $document->id)->delete();
        $migration->up();
    }

    public function test_the_dedupe_key_migration_leaves_existing_notifications_untouched(): void
    {
        $owner = User::query()->create(['name' => 'Legacy Notification Owner', 'email' => 'legacy-notify@example.test', 'password' => 'password', 'is_active' => true]);
        \Illuminate\Support\Facades\DB::table('user_notifications')->insert([
            'user_id' => $owner->id,
            'event_type' => 'distribution.issued',
            'title' => 'Existing notification',
            'body' => 'Created before the dedupe key existed.',
            'target_type' => 'distribution',
            'target_id' => 99,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_11_26_000019_add_dedupe_key_to_user_notifications.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('user_notifications', 'dedupe_key'));
        $migration->up();

        $notification = \App\Models\UserNotification::query()->where('title', 'Existing notification')->firstOrFail();
        $this->assertSame('distribution.issued', $notification->event_type);
        $this->assertSame('Created before the dedupe key existed.', $notification->body);
        $this->assertNull($notification->dedupe_key);

        // The earlier extended-control migration refuses to roll back while
        // operational evidence exists, so remove this fixture before teardown.
        \App\Models\UserNotification::query()->delete();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_11_26_000018_move_registration_to_step_five.php');
    }

    private function document(): Document
    {
        $owner = User::query()->create(['name' => 'Migration Owner', 'email' => 'migration-owner@example.test', 'password' => 'password', 'is_active' => true]);
        $unit = OrganizationalUnit::query()->create(['name' => 'Migration Unit', 'unit_type' => 'division', 'is_active' => true]);
        $type = DocumentType::query()->create(['code' => 'PROC', 'name' => 'Procedure', 'is_active' => true]);

        return Document::query()->create([
            'document_type_id' => $type->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Migration regression document',
            'current_revision_label' => '1.0',
            'status' => 'pending_code',
        ]);
    }
}
