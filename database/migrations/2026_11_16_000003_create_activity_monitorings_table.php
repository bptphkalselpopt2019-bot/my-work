<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_documentation_id')
                ->constrained('activity_documentations')
                ->cascadeOnDelete();
            $table->foreignId('monitored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('monitoring_date');
            $table->text('result');
            $table->boolean('follow_up_required')->default(false);
            $table->text('follow_up')->nullable();
            $table->json('attachments');
            $table->timestamps();

            $table->index(['activity_documentation_id', 'monitoring_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_monitorings');
    }
};
