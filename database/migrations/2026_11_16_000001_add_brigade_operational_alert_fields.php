<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesticide_requests', function (Blueprint $table) {
            $table->timestamp('last_processing_notification_at')->nullable();
        });

        Schema::table('brigade_asset_loans', function (Blueprint $table) {
            $table->timestamp('last_overdue_notification_at')->nullable();
        });

        Schema::table('brigade_asset_events', function (Blueprint $table) {
            $table->date('next_due_on')->nullable();
            $table->timestamp('last_maintenance_notification_at')->nullable();
            $table->index(['event_type', 'status', 'next_due_on'], 'brigade_event_maintenance_due_index');
        });
    }

    public function down(): void
    {
        Schema::table('brigade_asset_events', function (Blueprint $table) {
            $table->dropIndex('brigade_event_maintenance_due_index');
            $table->dropColumn(['next_due_on', 'last_maintenance_notification_at']);
        });

        Schema::table('brigade_asset_loans', function (Blueprint $table) {
            $table->dropColumn('last_overdue_notification_at');
        });

        Schema::table('pesticide_requests', function (Blueprint $table) {
            $table->dropColumn('last_processing_notification_at');
        });
    }
};
