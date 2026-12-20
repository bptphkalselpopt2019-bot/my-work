<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->text('requirement')->nullable()->after('source');
            $table->decimal('budget_amount', 14, 2)->nullable()->after('total_value');
        });

        Schema::table('procurement_details', function (Blueprint $table) {
            $table->string('batch_number')->nullable()->change();
            $table->date('expiry_date')->nullable()->change();
        });

        Schema::create('procurement_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_id')->constrained('procurements')->restrictOnDelete();
            $table->string('number')->unique();
            $table->date('received_on');
            $table->string('delivery_document_number')->nullable();
            $table->string('received_by')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending_verification');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('procurement_receipt_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_receipt_id')->constrained('procurement_receipts')->cascadeOnDelete();
            $table->foreignId('procurement_detail_id')->constrained('procurement_details')->restrictOnDelete();
            $table->foreignId('pesticide_id')->constrained('pesticides')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('pesticide_batches')->nullOnDelete();
            $table->string('batch_number');
            $table->string('storage_location', 150)->nullable();
            $table->date('production_date')->nullable();
            $table->date('expiry_date');
            $table->decimal('quantity', 14, 2);
            $table->string('unit');
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_receipt_details');
        Schema::dropIfExists('procurement_receipts');

        Schema::table('procurements', function (Blueprint $table) {
            $table->dropColumn(['requirement', 'budget_amount']);
        });
    }
};
