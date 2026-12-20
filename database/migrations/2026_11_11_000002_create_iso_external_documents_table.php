<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_external_documents', function (Blueprint $table) {
            $table->id();
            $table->string('classification', 32)->index();
            $table->string('title');
            $table->string('document_number')->nullable()->index();
            $table->string('publisher')->nullable();
            $table->string('edition')->nullable();
            $table->date('published_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('acquired_on')->index();
            $table->string('acquisition_method', 32);
            $table->string('source_name')->nullable();
            $table->text('source_url')->nullable();
            $table->date('review_due_date')->nullable();
            $table->string('status', 24)->default('berlaku')->index();
            $table->text('notes')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->char('sha256', 64)->nullable();
            $table->foreignId('acquired_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['classification', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_external_documents');
    }
};
