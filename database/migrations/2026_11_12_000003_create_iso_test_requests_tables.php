<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_test_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 80)->unique();
            $table->string('customer_name');
            $table->string('customer_contact', 80)->nullable();
            $table->text('customer_address')->nullable();
            $table->string('sample_name');
            $table->string('sample_type', 80)->nullable();
            $table->string('sample_condition', 80)->nullable();
            $table->unsignedInteger('sample_count')->default(1);
            $table->date('received_on')->index();
            $table->date('target_completion_on')->nullable();
            $table->string('test_method');
            $table->text('test_parameters')->nullable();
            $table->string('status', 40)->default('menunggu_kaji_ulang')->index();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();

            $table->foreignId('reviewer_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            $table->foreignId('analyst_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->date('test_started_on')->nullable();
            $table->date('test_completed_on')->nullable();
            $table->text('test_result')->nullable();

            $table->string('lhu_number', 80)->nullable()->unique();
            $table->date('lhu_issued_on')->nullable();
            $table->text('lhu_conclusion')->nullable();
            $table->text('lhu_notes')->nullable();
            $table->string('lhu_file_path')->nullable();
            $table->string('lhu_original_name')->nullable();
            $table->foreignId('lhu_prepared_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();

            $table->date('handover_on')->nullable();
            $table->string('handover_recipient')->nullable();
            $table->text('handover_notes')->nullable();
            $table->foreignId('handover_by_personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'received_on']);
        });

        Schema::create('iso_test_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_request_id')->constrained('iso_test_requests')->cascadeOnDelete();
            $table->string('stage', 40);
            $table->string('action', 80);
            $table->text('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('iso_personnel')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_test_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_test_request_events');
        Schema::dropIfExists('iso_test_requests');
    }
};
