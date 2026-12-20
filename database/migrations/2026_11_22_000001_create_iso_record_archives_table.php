<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_record_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_request_id')->constrained('iso_test_requests')->cascadeOnDelete();
            $table->foreignId('iso_test_record_id')->nullable()->constrained('iso_test_records')->cascadeOnDelete();
            $table->string('record_type', 32)->index();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->char('sha256', 64)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['iso_test_request_id', 'record_type']);
            $table->index(['iso_test_record_id', 'record_type']);
        });

        DB::table('iso_test_requests')
            ->whereNotNull('lhu_file_path')
            ->orderBy('id')
            ->each(function (object $request) {
                DB::table('iso_record_archives')->insert([
                    'iso_test_request_id' => $request->id,
                    'record_type' => 'lhu',
                    'file_path' => $request->lhu_file_path,
                    'original_name' => $request->lhu_original_name ?: basename($request->lhu_file_path),
                    'mime_type' => 'application/pdf',
                    'file_size' => 0,
                    'sha256' => null,
                    'version' => 1,
                    'notes' => 'Arsip bawaan dari berkas LHU yang telah terdaftar.',
                    'uploaded_by' => $request->created_by,
                    'created_at' => $request->updated_at ?: now(),
                    'updated_at' => $request->updated_at ?: now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('iso_record_archives');
    }
};
