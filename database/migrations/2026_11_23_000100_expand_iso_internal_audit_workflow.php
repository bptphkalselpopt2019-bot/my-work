<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso_internal_audit_programs', function (Blueprint $table) {
            $table->string('audit_type', 60)->nullable()->after('year');
            $table->text('criteria')->nullable()->after('objectives');
            $table->string('frequency', 60)->nullable()->after('criteria');
            $table->date('planned_on')->nullable()->after('frequency');
            $table->text('method')->nullable()->after('planned_on');
            $table->foreignId('lead_auditor_personnel_id')->nullable()->after('method')->constrained('iso_personnel')->nullOnDelete();
            $table->text('audit_team')->nullable()->after('lead_auditor_personnel_id');
            $table->text('responsibility')->nullable()->after('audit_team');
            $table->text('planning_requirements')->nullable()->after('responsibility');
            $table->text('reporting')->nullable()->after('planning_requirements');
        });

        Schema::table('iso_internal_audits', function (Blueprint $table) {
            $table->date('date_to')->nullable()->after('scheduled_on');
            $table->string('audit_type', 60)->nullable()->after('date_to');
            $table->text('criteria')->nullable()->after('audit_type');
            $table->string('lab_name')->nullable()->after('criteria');
            $table->string('standard', 120)->nullable()->after('lab_name');
            $table->json('audit_objectives')->nullable()->after('standard');
            $table->unsignedInteger('observation_count')->nullable()->after('audit_objectives');
            $table->text('observation_notes')->nullable()->after('observation_count');
            $table->date('nc_category1_due_on')->nullable()->after('observation_notes');
            $table->date('nc_category2_due_on')->nullable()->after('nc_category1_due_on');
            $table->string('auditee_representative')->nullable()->after('nc_category2_due_on');
            $table->string('auditee_paraf')->nullable()->after('auditee_representative');
            $table->string('auditor_paraf')->nullable()->after('auditee_paraf');
            $table->date('report_signed_on')->nullable()->after('auditor_paraf');
        });

        Schema::table('iso_internal_audit_checklist_items', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('iso_internal_audit_checklist_items')->cascadeOnDelete();
            $table->string('kind', 30)->default('item')->after('parent_id')->index();
            $table->text('considerations')->nullable()->after('requirement');
            $table->unsignedInteger('sort_order')->default(0)->after('considerations');
        });

        Schema::create('iso_audit_assignment_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_internal_audit_id')->constrained('iso_internal_audits')->cascadeOnDelete();
            $table->string('letter_number', 80)->nullable()->unique();
            $table->date('issued_on');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('iso_internal_audit_id');
        });

        Schema::create('iso_audit_assignment_letter_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_audit_assignment_letter_id')->constrained('iso_audit_assignment_letters')->cascadeOnDelete();
            $table->foreignId('iso_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->string('name');
            $table->string('employee_number', 60)->nullable();
            $table->string('position', 120)->nullable();
            $table->string('team', 120)->nullable();
            $table->boolean('is_lead')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['iso_audit_assignment_letter_id', 'sort_order']);
        });

        Schema::create('iso_audit_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_internal_audit_id')->constrained('iso_internal_audits')->cascadeOnDelete();
            $table->date('day_date');
            $table->string('time_start', 20)->nullable();
            $table->string('time_end', 20)->nullable();
            $table->text('area');
            $table->text('activity');
            $table->string('auditee_pic')->nullable();
            $table->string('auditor')->nullable();
            $table->string('auditor_origin_function')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['iso_internal_audit_id', 'sort_order']);
        });

        Schema::table('iso_nonconformities', function (Blueprint $table) {
            $table->date('ncr_date')->nullable()->after('number');
            $table->string('auditor_observer_name')->nullable()->after('ncr_date');
            $table->string('auditor_function')->nullable()->after('auditor_observer_name');
            $table->string('auditi_pic_name')->nullable()->after('auditor_function');
            $table->string('auditi_function')->nullable()->after('auditi_pic_name');
            $table->text('source_of_finding')->nullable()->after('auditi_function');
            $table->text('criteria_violated')->nullable()->after('source_of_finding');
            $table->string('category', 60)->nullable()->after('criteria_violated');
            $table->string('clause', 80)->nullable()->after('category');
            $table->string('document_item', 120)->nullable()->after('clause');
            $table->string('root_cause_investigated_by')->nullable()->after('root_cause');
            $table->string('correction_by')->nullable()->after('correction');
            $table->string('corrective_action_by')->nullable()->after('corrective_action');
            $table->text('conclusion')->nullable()->after('corrective_action_by');
            $table->boolean('update_risk_register')->default(false)->after('conclusion');
            $table->string('correction_evidence_path')->nullable()->after('update_risk_register');
            $table->string('correction_evidence_original_name')->nullable()->after('correction_evidence_path');
            $table->string('corrective_evidence_path')->nullable()->after('correction_evidence_original_name');
            $table->string('corrective_evidence_original_name')->nullable()->after('corrective_evidence_path');
        });
    }

    public function down(): void
    {
        Schema::table('iso_nonconformities', function (Blueprint $table) {
            $table->dropColumn([
                'ncr_date', 'auditor_observer_name', 'auditor_function',
                'auditi_pic_name', 'auditi_function', 'source_of_finding',
                'criteria_violated', 'category', 'clause', 'document_item',
                'root_cause_investigated_by', 'correction_by', 'corrective_action_by',
                'conclusion', 'update_risk_register', 'correction_evidence_path',
                'correction_evidence_original_name', 'corrective_evidence_path',
                'corrective_evidence_original_name',
            ]);
        });

        Schema::dropIfExists('iso_audit_plan_items');
        Schema::dropIfExists('iso_audit_assignment_letter_items');
        Schema::dropIfExists('iso_audit_assignment_letters');

        Schema::table('iso_internal_audit_checklist_items', function (Blueprint $table) {
            $table->dropColumn(['parent_id', 'kind', 'considerations', 'sort_order']);
        });

        Schema::table('iso_internal_audits', function (Blueprint $table) {
            $table->dropColumn([
                'date_to', 'audit_type', 'criteria', 'lab_name', 'standard',
                'audit_objectives', 'observation_count', 'observation_notes',
                'nc_category1_due_on', 'nc_category2_due_on',
                'auditee_representative', 'auditee_paraf', 'auditor_paraf',
                'report_signed_on',
            ]);
        });

        Schema::table('iso_internal_audit_programs', function (Blueprint $table) {
            $table->dropColumn([
                'audit_type', 'criteria', 'frequency', 'planned_on', 'method',
                'lead_auditor_personnel_id', 'audit_team', 'responsibility',
                'planning_requirements', 'reporting',
            ]);
        });
    }
};
