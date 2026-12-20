<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iso_test_requests', function (Blueprint $table) {
            $table->string('review_decision', 40)->nullable()->after('review_notes');
            $table->json('decision_history')->nullable()->after('review_decision');
            $table->foreignId('signed_form_by_personnel_id')->nullable()->after('notes')->constrained('iso_personnel')->nullOnDelete();
            $table->string('signed_form_path')->nullable()->after('signed_form_by_personnel_id');
            $table->string('signed_form_original_name')->nullable()->after('signed_form_path');
            $table->timestamp('signed_form_uploaded_at')->nullable()->after('signed_form_original_name');
            $table->foreignId('lhu_approved_by_personnel_id')->nullable()->after('lhu_prepared_by_personnel_id')->constrained('iso_personnel')->nullOnDelete();
            $table->timestamp('lhu_approved_at')->nullable()->after('lhu_approved_by_personnel_id');
            $table->text('lhu_approval_notes')->nullable()->after('lhu_approved_at');
            $table->unsignedInteger('lhu_revision')->default(1)->after('lhu_original_name');
            $table->string('lhu_amendment_reason')->nullable()->after('lhu_revision');
            $table->string('handover_method', 40)->nullable()->after('handover_recipient');
            $table->string('handover_receipt_path')->nullable()->after('handover_method');
            $table->string('handover_receipt_original_name')->nullable()->after('handover_receipt_path');
            $table->timestamp('completed_at')->nullable()->after('handover_by_personnel_id');
        });

        Schema::table('iso_test_request_events', function (Blueprint $table) {
            $table->string('decision', 40)->nullable()->after('action');
            $table->json('old_values')->nullable()->after('decision');
            $table->json('new_values')->nullable()->after('old_values');
        });

        Schema::create('iso_lhu_amendments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_request_id')->constrained('iso_test_requests')->cascadeOnDelete();
            $table->unsignedInteger('amendment_number');
            $table->string('previous_lhu_number', 80)->nullable();
            $table->string('lhu_number', 80);
            $table->string('reason');
            $table->string('file_path');
            $table->string('original_name');
            $table->char('sha256', 64)->nullable();
            $table->foreignId('approved_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['iso_test_request_id', 'amendment_number'], 'iso_lhu_amendment_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_lhu_amendments');
        Schema::table('iso_test_request_events', function (Blueprint $table) {
            $table->dropColumn(['decision', 'old_values', 'new_values']);
        });
        Schema::table('iso_test_requests', function (Blueprint $table) {
            $table->dropColumn([
                'review_decision',
                'decision_history',
                'signed_form_by_personnel_id',
                'signed_form_path',
                'signed_form_original_name',
                'signed_form_uploaded_at',
                'lhu_approved_by_personnel_id',
                'lhu_approved_at',
                'lhu_approval_notes',
                'lhu_revision',
                'lhu_amendment_reason',
                'handover_method',
                'handover_receipt_path',
                'handover_receipt_original_name',
                'completed_at',
            ]);
        });
    }
};
