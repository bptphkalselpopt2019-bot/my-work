<?php

namespace Database\Seeders;

use App\Models\IsoEquipment;
use App\Models\IsoPersonnel;
use App\Models\User;
use Database\Seeders\Concerns\GeneratesSecureDemoUsers;
use Illuminate\Database\Seeder;

class IsoDemoSeeder extends Seeder
{
    use GeneratesSecureDemoUsers;

    public function run(): void
    {
        $definitions = [
            [
                'email' => 'iso-pelayanan-konsumen@admin.com',
                'name' => 'Pelayanan Konsumen Demo',
                'nip' => '199101012020011001',
                'position' => 'pelayanan_konsumen',
                'responsibilities' => 'Menerima sampel, memeriksa kelengkapan permohonan, dan menyerahkan LHU kepada pelanggan.',
            ],
            [
                'email' => 'iso-koordinator-teknis@admin.com',
                'name' => 'Koordinator Teknis Demo',
                'nip' => '199102022020011002',
                'position' => 'koordinator_teknis',
                'responsibilities' => 'Melakukan kaji ulang permohonan, menetapkan metode uji, dan menyetujui hasil pengujian.',
            ],
            [
                'email' => 'iso-analis@admin.com',
                'name' => 'Analis Demo',
                'nip' => '199103032020011003',
                'position' => 'analis',
                'responsibilities' => 'Melaksanakan pengujian, mencatat hasil, dan menjaga keabsahan rekaman teknis.',
            ],
            [
                'email' => 'iso-koordinator-administrasi@admin.com',
                'name' => 'Koordinator Administrasi Demo',
                'nip' => '199104042020011004',
                'position' => 'koordinator_administrasi',
                'responsibilities' => 'Menyiapkan dan menerbitkan Laporan Hasil Uji setelah hasil disetujui.',
            ],
            [
                'email' => 'iso-penanggung-jawab-mutu@admin.com',
                'name' => 'Penanggung Jawab Mutu Demo',
                'nip' => '199105052020011005',
                'position' => 'penanggung_jawab_mutu',
                'responsibilities' => 'Mengawasi penerapan sistem manajemen mutu dan tindak lanjut ketidaksesuaian.',
            ],
        ];

        $personnelByPosition = [];

        foreach ($definitions as $definition) {
            $user = $this->firstOrCreateDemoUser($definition['email'], [
                'name' => $definition['name'],
                'role' => User::ROLE_PETUGAS,
                'nip' => $definition['nip'],
                'phone' => '081200000'.substr($definition['nip'], -3),
                'access_modules' => ['iso'],
            ]);

            $personnel = IsoPersonnel::updateOrCreate(['user_id' => $user->id], [
                'name' => $user->name,
                'employee_number' => $definition['nip'],
                'email' => $user->email,
                'phone' => $user->phone,
                'position' => $definition['position'],
                'responsibilities' => $definition['responsibilities'],
                'joined_on' => '2026-01-02',
                'is_active' => true,
                'notes' => 'Data demonstrasi untuk alur kerja ISO/IEC 17025.',
            ]);

            $personnelByPosition[$definition['position']] = $personnel;
        }

        $equipment = [
            [
                'code' => 'EQ-INK-001',
                'name' => 'Inkubator',
                'brand' => 'Memmert',
                'model' => 'IN55',
                'serial_number' => 'DEMO-INK-001',
                'location' => 'Ruang Pengujian Mikrobiologi',
                'status' => 'aktif',
                'suitability_status' => 'layak',
                'next_calibration_on' => '2027-01-15',
            ],
            [
                'code' => 'EQ-TIM-001',
                'name' => 'Timbangan Analitik',
                'brand' => 'Ohaus',
                'model' => 'PA214C',
                'serial_number' => 'DEMO-TIM-001',
                'location' => 'Ruang Penimbangan',
                'status' => 'aktif',
                'suitability_status' => 'layak',
                'next_calibration_on' => '2027-02-10',
            ],
            [
                'code' => 'EQ-LAF-001',
                'name' => 'Laminar Air Flow',
                'brand' => 'ESCO',
                'model' => 'Airstream',
                'serial_number' => 'DEMO-LAF-001',
                'location' => 'Ruang Pengujian Mikrobiologi',
                'status' => 'aktif',
                'suitability_status' => 'layak',
                'next_calibration_on' => '2027-03-05',
            ],
        ];

        foreach ($equipment as $item) {
            IsoEquipment::updateOrCreate(['code' => $item['code']], $item + [
                'responsible_personnel_id' => $personnelByPosition['analis']->id,
                'acquired_on' => '2026-01-02',
            ]);
        }
    }
}
