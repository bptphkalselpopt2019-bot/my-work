<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brigade_assets', function (Blueprint $table) {
            $table->id();
            $table->string('inventory_code', 80)->unique();
            $table->string('name', 180);
            $table->string('asset_type', 100);
            $table->text('specifications')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('damaged_quantity')->default(0);
            $table->string('condition', 30)->default('baik');
            $table->string('location', 180);
            $table->unsignedSmallInteger('acquired_year')->nullable();
            $table->string('usage_status', 30)->default('tersedia');
            $table->text('notes')->nullable();
            $table->json('attachments')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['asset_type', 'condition']);
            $table->index(['location', 'usage_status']);
        });

        Schema::create('brigade_asset_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brigade_asset_id')->constrained('brigade_assets')->restrictOnDelete();
            $table->string('borrower_name', 180);
            $table->string('borrower_contact', 100)->nullable();
            $table->string('purpose', 500);
            $table->string('location', 180)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('returned_quantity')->default(0);
            $table->date('borrowed_on');
            $table->date('due_on')->nullable();
            $table->string('status', 30)->default('dipinjam');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_on']);
        });

        Schema::create('brigade_asset_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brigade_asset_id')->constrained('brigade_assets')->restrictOnDelete();
            $table->foreignId('brigade_asset_loan_id')->nullable()->constrained('brigade_asset_loans')->nullOnDelete();
            $table->string('event_type', 40);
            $table->unsignedInteger('quantity')->default(0);
            $table->date('performed_on');
            $table->date('completed_on')->nullable();
            $table->string('person_name', 180)->nullable();
            $table->string('location', 180)->nullable();
            $table->string('condition', 30)->nullable();
            $table->string('status', 30)->nullable();
            $table->boolean('repairs_damage')->default(false);
            $table->string('service_provider', 180)->nullable();
            $table->decimal('cost', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->json('attachments')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['brigade_asset_id', 'performed_on']);
            $table->index(['event_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brigade_asset_events');
        Schema::dropIfExists('brigade_asset_loans');
        Schema::dropIfExists('brigade_assets');
    }
};
