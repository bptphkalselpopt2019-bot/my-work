<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $province = Region::updateOrCreate(
            [
                'parent_id' => null,
                'level' => Region::LEVEL_PROVINSI,
                'name' => 'Kalimantan Selatan',
            ],
            [
                'code' => '63',
                'is_active' => true,
            ],
        );

        $regencies = [
            ['6301', 'Kabupaten Tanah Laut'],
            ['6302', 'Kabupaten Kotabaru'],
            ['6303', 'Kabupaten Banjar'],
            ['6304', 'Kabupaten Barito Kuala'],
            ['6305', 'Kabupaten Tapin'],
            ['6306', 'Kabupaten Hulu Sungai Selatan'],
            ['6307', 'Kabupaten Hulu Sungai Tengah'],
            ['6308', 'Kabupaten Hulu Sungai Utara'],
            ['6309', 'Kabupaten Tabalong'],
            ['6310', 'Kabupaten Tanah Bumbu'],
            ['6311', 'Kabupaten Balangan'],
            ['6371', 'Kota Banjarmasin'],
            ['6372', 'Kota Banjarbaru'],
        ];

        foreach ($regencies as [$code, $name]) {
            Region::updateOrCreate(
                [
                    'parent_id' => $province->id,
                    'level' => Region::LEVEL_KABUPATEN,
                    'name' => $name,
                ],
                [
                    'code' => $code,
                    'is_active' => true,
                ],
            );
        }
    }
}
