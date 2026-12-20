<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('event', 100)->nullable()->after('action')->index();
            $table->json('actor_role_snapshot')->nullable()->after('new_values');
            $table->json('actor_scope_snapshot')->nullable()->after('actor_role_snapshot');
            $table->string('target_type', 150)->nullable()->after('actor_scope_snapshot');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            $table->json('metadata')->nullable()->after('target_id');
            $table->string('severity', 20)->nullable()->after('metadata');
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['event']);
            $table->dropIndex(['target_type', 'target_id']);
            $table->dropColumn([
                'event',
                'actor_role_snapshot',
                'actor_scope_snapshot',
                'target_type',
                'target_id',
                'metadata',
                'severity',
            ]);
        });
    }
};
