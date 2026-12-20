<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 32)->index();
            $table->string('code', 80);
            $table->string('title');
            $table->string('clause', 80)->nullable();
            $table->string('revision', 20);
            $table->date('effective_date')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->char('sha256', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['code', 'revision']);
            $table->index(['document_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_documents');
    }
};
