<?php

namespace Database\Seeders;

use App\Models\MeasurementUnit;
use Illuminate\Database\Seeder;

class MeasurementUnitSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'L', 'name' => 'Liter', 'symbol' => 'L', 'dimension' => MeasurementUnit::DIMENSION_VOLUME],
            ['code' => 'ML', 'name' => 'Mililiter', 'symbol' => 'mL', 'dimension' => MeasurementUnit::DIMENSION_VOLUME],
            ['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'dimension' => MeasurementUnit::DIMENSION_MASSA],
            ['code' => 'G', 'name' => 'Gram', 'symbol' => 'g', 'dimension' => MeasurementUnit::DIMENSION_MASSA],
            ['code' => 'M', 'name' => 'Meter', 'symbol' => 'm', 'dimension' => MeasurementUnit::DIMENSION_PANJANG],
            ['code' => 'HA', 'name' => 'Hektar', 'symbol' => 'ha', 'dimension' => MeasurementUnit::DIMENSION_LUAS],
            ['code' => 'M2', 'name' => 'Meter persegi', 'symbol' => 'm²', 'dimension' => MeasurementUnit::DIMENSION_LUAS],
            ['code' => 'PCS', 'name' => 'Pcs', 'symbol' => 'pcs', 'dimension' => MeasurementUnit::DIMENSION_JUMLAH],
            ['code' => 'BTL', 'name' => 'Botol', 'symbol' => 'botol', 'dimension' => MeasurementUnit::DIMENSION_JUMLAH],
            ['code' => 'SAK', 'name' => 'Sak', 'symbol' => 'sak', 'dimension' => MeasurementUnit::DIMENSION_JUMLAH],
        ];

        foreach ($rows as $row) {
            MeasurementUnit::query()->updateOrCreate(
                ['code' => $row['code']],
                $row + ['is_active' => true],
            );
        }
    }
}
