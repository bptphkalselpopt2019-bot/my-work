<?php

use App\Support\DocumentNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iso_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_test_request_id')->constrained()->cascadeOnDelete();
            $table->string('sample_code', 80)->unique();
            $table->string('sample_name');
            $table->string('sample_type', 80)->nullable();
            $table->string('sample_condition', 80)->nullable();
            $table->unsignedInteger('sample_count')->default(1);
            $table->foreignId('commodity_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sampling_region_id')->nullable()->constrained('regions')->restrictOnDelete();
            $table->string('sampling_location_detail')->nullable();
            $table->timestamps();

            $table->index(['commodity_id', 'sampling_region_id']);
        });

        $sequences = [];

        DB::table('iso_test_requests')->orderBy('id')->chunkById(500, function ($requests) use (&$sequences) {
            foreach ($requests as $request) {
                $receivedOn = Carbon::parse($request->received_on);
                $period = $receivedOn->format('Y').'/'.DocumentNumber::romanMonth((int) $receivedOn->month);
                $sequences[$period] = ($sequences[$period] ?? 0) + 1;

                DB::table('iso_samples')->insert([
                    'iso_test_request_id' => $request->id,
                    'sample_code' => sprintf('SMP/%s/%04d', $period, $sequences[$period]),
                    'sample_name' => $request->sample_name,
                    'sample_type' => $request->sample_type,
                    'sample_condition' => $request->sample_condition,
                    'sample_count' => $request->sample_count,
                    'created_at' => $request->created_at,
                    'updated_at' => $request->updated_at,
                ]);
            }
        });

        Schema::table('iso_test_requests', function (Blueprint $table) {
            $table->dropColumn(['sample_name', 'sample_type', 'sample_condition', 'sample_count']);
        });
    }

    public function down(): void
    {
        $hasMultipleSamples = DB::table('iso_samples')
            ->select('iso_test_request_id')
            ->groupBy('iso_test_request_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMultipleSamples) {
            throw new RuntimeException('Cannot roll back ISO samples while a test request has multiple samples; the legacy schema cannot represent them without data loss.');
        }

        Schema::table('iso_test_requests', function (Blueprint $table) {
            $table->string('sample_name')->nullable();
            $table->string('sample_type', 80)->nullable();
            $table->string('sample_condition', 80)->nullable();
            $table->unsignedInteger('sample_count')->default(1);
        });

        DB::table('iso_samples')
            ->orderBy('id')
            ->get()
            ->each(function ($sample) {
                $hasSample = DB::table('iso_test_requests')
                    ->where('id', $sample->iso_test_request_id)
                    ->whereNull('sample_name')
                    ->exists();

                if ($hasSample) {
                    DB::table('iso_test_requests')
                        ->where('id', $sample->iso_test_request_id)
                        ->update([
                            'sample_name' => $sample->sample_name,
                            'sample_type' => $sample->sample_type,
                            'sample_condition' => $sample->sample_condition,
                            'sample_count' => $sample->sample_count,
                        ]);
                }
            });

        Schema::dropIfExists('iso_samples');
    }
};
