<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the configurable workflow engine with the single fixed workflow:
 * Process Owner submits, owning Division Head reviews, KMT verifies, MCC approves,
 * and KMT confirms the effective date and releases. The same chain now applies to
 * every document type, so the per-type route profile is no longer stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table): void {
            $table->string('workflow_step', 40)->nullable()->after('status');
            $table->unsignedInteger('workflow_pass_no')->default(0)->after('workflow_step');
            $table->index('workflow_step');
        });

        Schema::create('document_workflow_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_version_id')->constrained('document_versions')->restrictOnDelete();
            $table->string('step_key', 40);
            $table->unsignedInteger('pass_no');
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision_type', 32);
            $table->text('comment')->nullable();
            $table->timestamp('decided_at');
            $table->index(['document_version_id', 'pass_no']);
            $table->index(['actor_user_id', 'decided_at']);
        });

        // Demo data only: a version that was still moving through the retired workflow
        // goes back to its Process Owner so it can be submitted again on the fixed flow.
        $midFlowVersionIds = Schema::hasTable('workflow_instances')
            ? DB::table('workflow_instances')
                ->whereIn('status', ['in_progress', 'returned'])
                ->pluck('document_version_id')
                ->all()
            : [];

        if ($midFlowVersionIds !== []) {
            DB::table('document_versions')
                ->whereIn('id', $midFlowVersionIds)
                ->whereIn('status', ['submitted', 'in_review', 'ready_for_approval'])
                ->update([
                    'status' => 'returned_for_revision',
                    'workflow_step' => null,
                    'workflow_pass_no' => 0,
                    'updated_at' => now(),
                ]);
        }

        Schema::dropIfExists('workflow_decisions');
        Schema::dropIfExists('workflow_tasks');
        Schema::dropIfExists('workflow_stage_instances');
        Schema::dropIfExists('workflow_instances');
        Schema::dropIfExists('workflow_stage_eligible_roles');
        Schema::dropIfExists('workflow_template_stages');
        Schema::dropIfExists('workflow_template_versions');
        Schema::dropIfExists('workflow_templates');

        Schema::table('document_types', function (Blueprint $table): void {
            $table->dropColumn('approval_flow_profile');
        });

        // The same KMT account may verify and release, so the setting is retired.
        if (Schema::hasTable('phase4b_setting_history')) {
            DB::table('phase4b_setting_history')->where('key', 'same_kmt_verify_release')->delete();
        }
        if (Schema::hasTable('phase4b_settings')) {
            DB::table('phase4b_settings')->where('key', 'same_kmt_verify_release')->delete();
        }
    }

    public function down(): void
    {
        Schema::table('document_types', function (Blueprint $table): void {
            $table->string('approval_flow_profile', 40)->default('source_defined');
        });

        Schema::create('workflow_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key', 64)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'name']);
        });

        Schema::create('workflow_template_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_template_id')->constrained('workflow_templates')->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('document_categories')->restrictOnDelete();
            $table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')->restrictOnDelete();
            $table->string('trigger_event', 64)->default('version.submitted');
            $table->string('status', 24)->default('draft');
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['workflow_template_id', 'version_no'], 'workflow_template_version_no_unique');
        });

        Schema::create('workflow_template_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_template_version_id')->constrained('workflow_template_versions')->restrictOnDelete();
            $table->string('stage_key', 64);
            $table->string('name', 180);
            $table->text('purpose')->nullable();
            $table->unsignedSmallInteger('stage_order');
            $table->unsignedSmallInteger('parallel_group')->nullable();
            $table->string('action_type', 32);
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedSmallInteger('required_decisions')->default(1);
            $table->timestamps();
            $table->unique(['workflow_template_version_id', 'stage_key'], 'workflow_template_stage_key_unique');
        });

        Schema::create('workflow_stage_eligible_roles', function (Blueprint $table): void {
            $table->foreignId('workflow_template_stage_id')->constrained('workflow_template_stages')->restrictOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->string('scope_type', 32);
            $table->primary(['workflow_template_stage_id', 'role_id']);
        });

        Schema::create('workflow_instances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_version_id')->unique()->constrained('document_versions')->restrictOnDelete();
            $table->foreignId('workflow_template_version_id')->constrained('workflow_template_versions')->restrictOnDelete();
            $table->string('status', 24)->default('in_progress');
            $table->foreignId('started_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_stage_instances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_instance_id')->constrained('workflow_instances')->restrictOnDelete();
            $table->foreignId('workflow_template_stage_id')->constrained('workflow_template_stages')->restrictOnDelete();
            $table->unsignedInteger('pass_no')->default(1);
            $table->string('status', 24)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['workflow_instance_id', 'workflow_template_stage_id', 'pass_no'], 'workflow_stage_instance_pass_unique');
        });

        Schema::create('workflow_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_stage_instance_id')->constrained('workflow_stage_instances')->restrictOnDelete();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('organizational_unit_id')->nullable()->constrained('organizational_units')->restrictOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('pending');
            $table->timestamp('assigned_at');
            $table->timestamp('due_at')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_task_id')->unique()->constrained('workflow_tasks')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->string('decision_type', 32);
            $table->text('comment')->nullable();
            $table->timestamp('decided_at');
        });

        Schema::dropIfExists('document_workflow_decisions');

        Schema::table('document_versions', function (Blueprint $table): void {
            $table->dropIndex(['workflow_step']);
            $table->dropColumn(['workflow_step', 'workflow_pass_no']);
        });
    }
};
