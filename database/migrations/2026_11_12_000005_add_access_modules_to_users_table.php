<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('access_modules')->nullable();
        });

        DB::table('users')
            ->where('role', User::ROLE_PETUGAS)
            ->update(['access_modules' => json_encode(['brigade', 'reporting'])]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('access_modules');
        });
    }
};
