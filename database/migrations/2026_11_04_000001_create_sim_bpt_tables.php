<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('pesticide_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('commodities', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('pesticides', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('trade_name');
            $table->string('active_ingredient');
            $table->string('concentration')->nullable();
            $table->foreignId('category_id')->constrained('pesticide_categories')->restrictOnDelete();
            $table->string('type')->nullable();
            $table->string('formulation')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('unit')->default('Liter');
            $table->decimal('min_stock', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('opt_targets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('scientific_name')->nullable();
            $table->string('type'); // hama, penyakit, gulma
            $table->string('commodities')->nullable();
            $table->text('description')->nullable();
            $table->text('symptoms')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('opt_target_pesticide', function (Blueprint $table) {
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();
            $table->foreignId('opt_target_id')->constrained('opt_targets')->cascadeOnDelete();
            $table->primary(['pesticide_id', 'opt_target_id']);
        });

        Schema::create('pesticide_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesticide_id')->constrained('pesticides')->cascadeOnDelete();
            $table->string('batch_number');
            $table->date('production_date')->nullable();
            $table->date('expiry_date');
            $table->decimal('quantity', 14, 2)->default(0);
            $table->decimal('reserved_quantity', 14, 2)->default(0);
            $table->string('unit')->default('Liter');
            $table->decimal('price', 14, 2)->nullable();
            $table->timestamps();
            $table->unique(['pesticide_id', 'batch_number']);
        });

        Schema::create('procurements', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->string('source')->nullable();
            $table->string('supplier')->nullable();
            $table->string('document_number')->nullable();
            $table->string('received_by')->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('draft'); // draft, received, cancelled
            $table->decimal('total_value', 14, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('procurement_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained('procurements')->cascadeOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('pesticide_batches')->nullOnDelete();
            $table->string('batch_number');
            $table->date('production_date')->nullable();
            $table->date('expiry_date');
            $table->decimal('quantity', 14, 2);
            $table->string('unit');
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('subtotal', 14, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type'); // in, out, adjustment, reversal
            $table->date('date');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_quantity', 14, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_transaction_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transaction_id')->constrained('stock_transactions')->cascadeOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('pesticide_batches')->nullOnDelete();
            $table->string('batch_number')->nullable();
            $table->decimal('quantity', 14, 2);
            $table->string('unit');
            $table->string('direction'); // in, out
            $table->timestamps();
        });

        Schema::create('pesticide_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('commodity_id')->nullable()->constrained('commodities')->nullOnDelete();
            $table->foreignId('opt_target_id')->nullable()->constrained('opt_targets')->nullOnDelete();
            $table->decimal('attack_area', 12, 2)->nullable();
            $table->decimal('control_area', 12, 2)->nullable();
            $table->text('reason')->nullable();
            $table->string('method')->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status')->default('draft');
            $table->text('admin_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pesticide_request_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesticide_request_id')->constrained('pesticide_requests')->cascadeOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->decimal('quantity_requested', 14, 2);
            $table->decimal('quantity_approved', 14, 2)->default(0);
            $table->string('unit');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('pesticide_request_id')->constrained('pesticide_requests')->restrictOnDelete();
            $table->date('date');
            $table->string('issued_by')->nullable();
            $table->string('received_by')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('issued');
            $table->decimal('total_quantity', 14, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('distribution_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')->constrained('distributions')->cascadeOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->foreignId('pesticide_batch_id')->nullable()->constrained('pesticide_batches')->nullOnDelete();
            $table->string('batch_number')->nullable();
            $table->decimal('quantity', 14, 2);
            $table->string('unit');
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });

        Schema::create('bast_documents', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('distribution_id')->unique()->constrained('distributions')->cascadeOnDelete();
            $table->foreignId('pesticide_request_id')->constrained('pesticide_requests')->restrictOnDelete();
            $table->date('date');
            $table->string('first_party_name')->nullable();
            $table->string('first_party_position')->nullable();
            $table->string('second_party_name')->nullable();
            $table->string('second_party_position')->nullable();
            $table->string('institution')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('menunggu_upload');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bast_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_document_id')->constrained('bast_documents')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('menunggu_verifikasi');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bast_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_document_id')->constrained('bast_documents')->cascadeOnDelete();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date');
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->decimal('available_stock', 14, 2)->default(0);
            $table->decimal('previous_usage', 14, 2)->default(0);
            $table->decimal('unmet_requests', 14, 2)->default(0);
            $table->decimal('needed_quantity', 14, 2)->default(0);
            $table->decimal('proposed_quantity', 14, 2)->default(0);
            $table->text('reason')->nullable();
            $table->string('priority')->default('sedang');
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type')->default('info');
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->timestamps();
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role'); // user, assistant
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('stock_requests');
        Schema::dropIfExists('bast_histories');
        Schema::dropIfExists('bast_uploads');
        Schema::dropIfExists('bast_documents');
        Schema::dropIfExists('distribution_details');
        Schema::dropIfExists('distributions');
        Schema::dropIfExists('pesticide_request_details');
        Schema::dropIfExists('pesticide_requests');
        Schema::dropIfExists('stock_transaction_details');
        Schema::dropIfExists('stock_transactions');
        Schema::dropIfExists('procurement_details');
        Schema::dropIfExists('procurements');
        Schema::dropIfExists('pesticide_batches');
        Schema::dropIfExists('opt_target_pesticide');
        Schema::dropIfExists('opt_targets');
        Schema::dropIfExists('pesticides');
        Schema::dropIfExists('commodities');
        Schema::dropIfExists('pesticide_categories');
        Schema::dropIfExists('roles');
    }
};
