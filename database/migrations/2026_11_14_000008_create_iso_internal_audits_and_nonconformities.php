<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_internal_audit_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('year')->index();
            $table->text('objectives')->nullable();
            $table->string('status', 30)->default('aktif')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['name', 'year']);
        });

        Schema::create('iso_internal_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_internal_audit_program_id')->constrained('iso_internal_audit_programs')->restrictOnDelete();
            $table->string('audit_code', 40)->nullable()->unique();
            $table->date('scheduled_on')->index();
            $table->date('completed_on')->nullable();
            $table->foreignId('auditor_personnel_id')->constrained('iso_personnel')->restrictOnDelete();
            $table->text('scope');
            $table->string('status', 30)->default('terjadwal')->index();
            $table->string('report_number', 80)->nullable()->unique();
            $table->text('report_summary')->nullable();
            $table->text('report_conclusion')->nullable();
            $table->string('report_path')->nullable();
            $table->string('report_original_name')->nullable();
            $table->timestamp('last_schedule_notification_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_internal_audit_program_id', 'scheduled_on']);
        });

        Schema::create('iso_internal_audit_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_internal_audit_id')->constrained('iso_internal_audits')->cascadeOnDelete();
            $table->string('clause', 80)->nullable();
            $table->text('requirement');
            $table->string('status', 30)->default('belum_diperiksa')->index();
            $table->text('notes')->nullable();
            $table->text('evidence')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('evidence_original_name')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('iso_internal_audit_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_internal_audit_id')->constrained('iso_internal_audits')->cascadeOnDelete();
            $table->foreignId('iso_internal_audit_checklist_item_id')->nullable()->constrained('iso_internal_audit_checklist_items')->nullOnDelete();
            $table->string('classification', 30)->index();
            $table->string('clause', 80)->nullable();
            $table->string('title');
            $table->text('description');
            $table->text('evidence')->nullable();
            $table->text('recommendation')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('iso_nonconformities', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->nullable()->unique();
            $table->foreignId('iso_internal_audit_finding_id')->nullable()->unique()->constrained('iso_internal_audit_findings')->nullOnDelete();
            $table->string('title');
            $table->text('problem_description');
            $table->text('correction')->nullable();
            $table->text('root_cause')->nullable();
            $table->text('corrective_action')->nullable();
            $table->string('action_evidence_path')->nullable();
            $table->string('action_evidence_original_name')->nullable();
            $table->foreignId('responsible_personnel_id')->constrained('iso_personnel')->restrictOnDelete();
            $table->date('due_on')->index();
            $table->string('status', 40)->default('terbuka')->index();
            $table->string('verification_result', 30)->nullable();
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('effectiveness_result', 30)->nullable();
            $table->text('effectiveness_notes')->nullable();
            $table->foreignId('effectiveness_evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('effectiveness_evaluated_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_deadline_notification_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_on']);
        });

        Schema::create('iso_nonconformity_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_nonconformity_id')->constrained('iso_nonconformities')->cascadeOnDelete();
            $table->string('action', 50);
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_nonconformity_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_nonconformity_events');
        Schema::dropIfExists('iso_nonconformities');
        Schema::dropIfExists('iso_internal_audit_findings');
        Schema::dropIfExists('iso_internal_audit_checklist_items');
        Schema::dropIfExists('iso_internal_audits');
        Schema::dropIfExists('iso_internal_audit_programs');
    }
};
