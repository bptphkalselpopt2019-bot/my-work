<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('iso_personnel')->where('position', 'penerima_sampel')->update(['position' => 'pelayanan_konsumen']);
        DB::table('iso_personnel')->where('position', 'manajer_mutu')->update(['position' => 'penanggung_jawab_mutu']);
        DB::table('iso_personnel')->where('position', 'teknisi')->update(['position' => 'pelaksana_sarpras_logistik']);
        DB::table('iso_personnel')->where('position', 'lainnya')->update(['position' => 'tata_usaha_pengembangan_sdm']);
    }

    public function down(): void
    {
        DB::table('iso_personnel')->where('position', 'pelayanan_konsumen')->update(['position' => 'penerima_sampel']);
        DB::table('iso_personnel')->where('position', 'penanggung_jawab_mutu')->update(['position' => 'manajer_mutu']);
        DB::table('iso_personnel')->where('position', 'pelaksana_sarpras_logistik')->update(['position' => 'teknisi']);
        DB::table('iso_personnel')->where('position', 'tata_usaha_pengembangan_sdm')->update(['position' => 'lainnya']);
    }
};
