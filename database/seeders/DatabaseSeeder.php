<?php

namespace Database\Seeders;

use App\Models\BastDocument;
use App\Models\BastHistory;
use App\Models\BastUpload;
use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\PesticideRequest;
use App\Models\Procurement;
use App\Models\Role;
use App\Models\StockRequest;
use App\Models\User;
use App\Services\StockService;
use App\Support\DocumentNumber;
use Database\Seeders\Concerns\GeneratesSecureDemoUsers;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use GeneratesSecureDemoUsers;

    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => 'admin', 'description' => 'Akses penuh seluruh modul SIM-BPT.'],
            ['name' => 'Petugas POPT', 'slug' => 'petugas', 'description' => 'Mengajukan permohonan dan mengelola dokumen BAST.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }

        $this->call(AuthorizationSeeder::class);

        $this->call(RegionSeeder::class);
        $this->call(MeasurementUnitSeeder::class);

        $admin = $this->firstOrCreateDemoUser('admin@admin.com', [
            'name' => 'Administrator Brigade',
            'role' => User::ROLE_ADMIN,
            'nip' => '198501012010011001',
            'phone' => '081234567890',
            'kabupaten' => 'Kabupaten Bogor',
            'kecamatan' => 'Cibinong',
            'desa' => 'Cibinong',
        ]);

        $petugas = $this->firstOrCreateDemoUser('petugas@admin.com', [
            'name' => 'Budi Santoso',
            'role' => User::ROLE_PETUGAS,
            'nip' => '199002022015031002',
            'phone' => '081298765432',
            'kabupaten' => 'Kabupaten Bogor',
            'kecamatan' => 'Ciawi',
            'desa' => 'Ciawi',
            'kelompok_tani' => 'Tani Makmur',
        ]);

        $petugas2 = $this->firstOrCreateDemoUser('siti@admin.com', [
            'name' => 'Siti Rahmawati',
            'role' => User::ROLE_PETUGAS,
            'nip' => '199203032017042003',
            'phone' => '081377788899',
            'kabupaten' => 'Kabupaten Sukabumi',
            'kecamatan' => 'Cisaat',
            'desa' => 'Sukamanah',
            'kelompok_tani' => 'Subur Jaya',
        ]);

        $this->call(IsoDemoSeeder::class);

        $categories = collect([
            ['code' => 'INS', 'name' => 'Insektisida', 'description' => 'Mengendalikan serangga hama.'],
            ['code' => 'FUN', 'name' => 'Fungisida', 'description' => 'Mengendalikan penyakit jamur.'],
            ['code' => 'HER', 'name' => 'Herbisida', 'description' => 'Mengendalikan gulma.'],
            ['code' => 'BAK', 'name' => 'Bakterisida', 'description' => 'Mengendalikan penyakit bakteri.'],
            ['code' => 'ROD', 'name' => 'Rodentisida', 'description' => 'Mengendalikan hama tikus.'],
            ['code' => 'AKA', 'name' => 'Akarisida', 'description' => 'Mengendalikan tungau.'],
            ['code' => 'MOL', 'name' => 'Moluskisida', 'description' => 'Mengendalikan siput dan bekicot.'],
            ['code' => 'NEM', 'name' => 'Nematisida', 'description' => 'Mengendalikan nematoda.'],
            ['code' => 'BIO', 'name' => 'Pestisida Alami', 'description' => 'Pestisida berbasis mikroorganisme atau bahan alami.'],
            ['code' => 'LAI', 'name' => 'Lainnya', 'description' => 'Golongan pestisida lainnya.'],
        ])->mapWithKeys(function (array $category) {
            $model = PesticideCategory::updateOrCreate(['code' => $category['code']], $category + ['is_active' => true]);

            return [$category['code'] => $model];
        });

        $commodityDetails = [
            'Padi' => ['scientific_name' => 'Oryza sativa', 'group_name' => 'Pangan', 'population_per_ha' => 250000, 'description' => 'Tanaman pangan utama dengan kebutuhan air dan pemupukan yang tinggi.'],
            'Jagung' => ['scientific_name' => 'Zea mays', 'group_name' => 'Pangan', 'population_per_ha' => 66000, 'description' => 'Komoditas serealia lahan kering untuk pangan dan pakan.'],
            'Kedelai' => ['scientific_name' => 'Glycine max', 'group_name' => 'Pangan', 'population_per_ha' => 400000, 'description' => 'Tanaman kacang-kacangan sumber protein nabati.'],
            'Cabai' => ['scientific_name' => 'Capsicum annuum', 'group_name' => 'Hortikultura', 'population_per_ha' => 25000, 'description' => 'Sayuran buah bernilai ekonomi tinggi, rentan terhadap antraknosa dan trips.'],
            'Tomat' => ['scientific_name' => 'Solanum lycopersicum', 'group_name' => 'Hortikultura', 'population_per_ha' => 20000, 'description' => 'Sayuran buah dengan kebutuhan pengendalian hama dan penyakit intensif.'],
            'Bawang Merah' => ['scientific_name' => 'Allium cepa', 'group_name' => 'Hortikultura', 'population_per_ha' => 200000, 'description' => 'Tanaman umbi semusim dengan rotasi penanaman yang cepat.'],
        ];

        $commodities = collect(array_keys($commodityDetails))
            ->mapWithKeys(function (string $name) use ($commodityDetails) {
                $detail = $commodityDetails[$name];

                $model = Commodity::updateOrCreate(['name' => $name], [
                    'code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 4)),
                    ...$detail,
                    'is_active' => true,
                ]);

                $model->update([
                    'image_path' => $this->seedCommodityImage($name) ?? $model->image_path,
                ]);

                return [$name => $model];
            });

        $targets = collect([
            ['name' => 'Wereng Batang Cokelat', 'scientific_name' => 'Nilaparvata lugens', 'type' => 'Hama', 'commodities' => 'Padi', 'plant_parts' => 'Batang, malai', 'symptoms' => 'Daun menguning, tanaman mengering seperti terbakar (hopperburn).'],
            ['name' => 'Penggerek Batang Padi', 'scientific_name' => 'Scirpophaga incertulas', 'type' => 'Hama', 'commodities' => 'Padi', 'plant_parts' => 'Anak daun, batang, malai', 'symptoms' => 'Anak daun mati (deadheart) dan malai putih (whitehead).'],
            ['name' => 'Ulat Grayak', 'scientific_name' => 'Spodoptera litura', 'type' => 'Hama', 'commodities' => 'Cabai, Jagung, Kedelai', 'plant_parts' => 'Daun', 'symptoms' => 'Daun berlubang dan tulang daun tersisa.'],
            ['name' => 'Trips', 'scientific_name' => 'Thrips parvispinus', 'type' => 'Hama', 'commodities' => 'Cabai, Bawang Merah', 'plant_parts' => 'Daun muda, bunga, buah muda', 'symptoms' => 'Daun mengeriting, permukaan daun berwarna keperakan.'],
            ['name' => 'Kutu Daun', 'scientific_name' => 'Aphis gossypii', 'type' => 'Hama', 'commodities' => 'Cabai, Tomat', 'plant_parts' => 'Pucuk, daun muda', 'symptoms' => 'Pucuk menggulung, terdapat koloni kutu dan embun madu.'],
            ['name' => 'Blast', 'scientific_name' => 'Magnaporthe oryzae', 'type' => 'Penyakit', 'commodities' => 'Padi', 'plant_parts' => 'Daun, leher malai', 'symptoms' => 'Bercak belah ketupat pada daun dan leher malai patah.'],
            ['name' => 'Hawar Daun Bakteri', 'scientific_name' => 'Xanthomonas oryzae', 'type' => 'Penyakit', 'commodities' => 'Padi', 'plant_parts' => 'Daun', 'symptoms' => 'Daun menguning lalu mengering dari tepi.'],
            ['name' => 'Antraknosa', 'scientific_name' => 'Colletotrichum gloeosporioides', 'type' => 'Penyakit', 'commodities' => 'Cabai, Tomat', 'plant_parts' => 'Buah, batang', 'symptoms' => 'Bercak cokelat kehitaman pada buah dan batang.'],
            ['name' => 'Busuk Buah', 'scientific_name' => 'Phytophthora capsici', 'type' => 'Penyakit', 'commodities' => 'Cabai, Tomat', 'plant_parts' => 'Buah, akar', 'symptoms' => 'Buah membusuk, berair, dan diselimuti jamur putih.'],
            ['name' => 'Echinochloa crus-galli', 'scientific_name' => 'Echinochloa crus-galli', 'type' => 'Gulma', 'commodities' => 'Padi', 'plant_parts' => 'Seluruh tanaman saingan', 'symptoms' => 'Gulma rumput bersaing dengan tanaman padi.'],
            ['name' => 'Cyperus iria', 'scientific_name' => 'Cyperus iria', 'type' => 'Gulma', 'commodities' => 'Padi', 'plant_parts' => 'Seluruh tanaman saingan', 'symptoms' => 'Tekanan gulma pada petakan sawah.'],
            ['name' => 'Monochoria vaginalis', 'scientific_name' => 'Monochoria vaginalis', 'type' => 'Gulma', 'commodities' => 'Padi', 'plant_parts' => 'Seluruh tanaman saingan', 'symptoms' => 'Gulma berdaun lebar di perairan sawah.'],
        ])->mapWithKeys(fn (array $target) => [
            $target['name'] => OptTarget::updateOrCreate(['name' => $target['name']], $target + ['is_active' => true]),
        ]);

        $pesticides = [
            [
                'code' => 'PST-001', 'trade_name' => 'Decis 25 EC',
                'ingredients' => [['name' => 'Deltamethrin', 'concentration' => '25 g/l']],
                'commodities' => ['Padi', 'Jagung', 'Cabai', 'Tomat', 'Kedelai'],
                'category' => 'INS', 'type' => 'Insektisida Kontak', 'formulation' => 'EC', 'manufacturer' => 'Bayer CropScience', 'registration_number' => 'RI.1234/2019', 'unit' => 'Liter', 'min_stock' => 10, 'description' => 'Insektisida kontak untuk mengendalikan ulat dan trips.',
            ],
            [
                'code' => 'PST-002', 'trade_name' => 'Furadan 3GR',
                'ingredients' => [['name' => 'Karbofuran', 'concentration' => '3%']],
                'commodities' => ['Padi'],
                'category' => 'INS', 'type' => 'Insektisida Sistemik', 'formulation' => 'GR', 'manufacturer' => 'FMC Corporation', 'registration_number' => 'RI.2345/2018', 'unit' => 'Kg', 'min_stock' => 20, 'description' => 'Insektisida butiran untuk penggerek batang dan wereng.',
            ],
            [
                'code' => 'PST-003', 'trade_name' => 'Antracol 70 WP',
                'ingredients' => [['name' => 'Propineb', 'concentration' => '70%']],
                'commodities' => ['Padi', 'Cabai', 'Tomat', 'Bawang Merah'],
                'category' => 'FUN', 'type' => 'Fungisida Protektan', 'formulation' => 'WP', 'manufacturer' => 'Bayer CropScience', 'registration_number' => 'RI.3456/2020', 'unit' => 'Kg', 'min_stock' => 15, 'description' => 'Fungisida protektan untuk penyakit daun dan buah.',
            ],
            [
                'code' => 'PST-004', 'trade_name' => 'Dithane M-45',
                'ingredients' => [['name' => 'Mankozeb', 'concentration' => '80%']],
                'commodities' => ['Padi', 'Tomat'],
                'category' => 'FUN', 'type' => 'Fungisida Protektan', 'formulation' => 'WP', 'manufacturer' => 'Dow AgroSciences', 'registration_number' => 'RI.4567/2017', 'unit' => 'Kg', 'min_stock' => 15, 'description' => 'Fungisida spektrum luas untuk blast dan hawar.',
            ],
            [
                'code' => 'PST-005', 'trade_name' => 'Amistar Top',
                'ingredients' => [
                    ['name' => 'Azoksistrobin', 'concentration' => '200 g/l'],
                    ['name' => 'Difenokonazol', 'concentration' => '125 g/l'],
                ],
                'commodities' => ['Padi', 'Cabai', 'Tomat'],
                'category' => 'FUN', 'type' => 'Fungisida Sistemik', 'formulation' => 'SC', 'manufacturer' => 'Syngenta', 'registration_number' => 'RI.5678/2021', 'unit' => 'Liter', 'min_stock' => 8, 'description' => 'Fungisida sistemik untuk antraknosa dan busuk buah.',
            ],
            [
                'code' => 'PST-006', 'trade_name' => 'Regent 50 SC',
                'ingredients' => [['name' => 'Fipronil', 'concentration' => '50 g/l']],
                'commodities' => ['Padi'],
                'category' => 'INS', 'type' => 'Insektisida Sistemik', 'formulation' => 'SC', 'manufacturer' => 'BASF', 'registration_number' => 'RI.6789/2020', 'unit' => 'Liter', 'min_stock' => 8, 'description' => 'Insektisida sistemik untuk wereng dan penggerek batang.',
            ],
            [
                'code' => 'PST-007', 'trade_name' => 'Roundup 486 SL',
                'ingredients' => [['name' => 'Glifosat', 'concentration' => '486 g/l']],
                'commodities' => ['Padi'],
                'category' => 'HER', 'type' => 'Herbisida Sistemik', 'formulation' => 'SL', 'manufacturer' => 'Bayer CropScience', 'registration_number' => 'RI.7890/2019', 'unit' => 'Liter', 'min_stock' => 12, 'description' => 'Herbisida sistemik pascatanam untuk gulma berdaun lebar.',
            ],
            [
                'code' => 'PST-008', 'trade_name' => 'Bio-Shield Plus',
                'ingredients' => [
                    ['name' => 'Trichoderma harzianum', 'concentration' => '1 x 10^8 CFU/g'],
                    ['name' => 'Bacillus subtilis', 'concentration' => '1 x 10^8 CFU/g'],
                    ['name' => 'Beauveria bassiana', 'concentration' => '1 x 10^7 CFU/g'],
                ],
                'commodities' => ['Padi', 'Cabai', 'Tomat', 'Bawang Merah'],
                'category' => 'BIO', 'type' => 'Pestisida Hayati', 'formulation' => 'WP', 'manufacturer' => 'PT Bio Tani Nusantara', 'registration_number' => 'RI.8901/2022', 'unit' => 'Kg', 'min_stock' => 5, 'description' => 'Pestisida alami berbasis konsorsium mikroorganisme untuk penyakit tular tanah dan hama daun.',
            ],
            [
                'code' => 'PST-009', 'trade_name' => 'Neem Guard',
                'ingredients' => [
                    ['name' => 'Azadirachtin', 'concentration' => '0,5%'],
                    ['name' => 'Ekstrak Serai Wangi', 'concentration' => '5%'],
                ],
                'commodities' => ['Cabai', 'Tomat', 'Bawang Merah'],
                'category' => 'BIO', 'type' => 'Pestisida Nabati', 'formulation' => 'EC', 'manufacturer' => 'Koperasi Bio Sejahtera', 'registration_number' => 'RI.9012/2023', 'unit' => 'Liter', 'min_stock' => 6, 'description' => 'Pestisida nabati multi-bahan aktif untuk mengendalikan hama penghisap dan ulat pada sayuran.',
            ],
        ];

        $pesticideModels = [];

        foreach ($pesticides as $data) {
            $categoryCode = $data['category'];
            $ingredients = $data['ingredients'];
            $commodityNames = $data['commodities'];
            unset($data['category'], $data['ingredients'], $data['commodities']);

            $model = Pesticide::updateOrCreate(['code' => $data['code']], [
                ...$data,
                ...Pesticide::summarizeIngredients($ingredients),
                'category_id' => $categories[$categoryCode]->id,
                'is_active' => true,
            ]);

            $model->syncIngredients($ingredients);
            $model->commodities()->sync(
                collect($commodityNames)
                    ->map(fn (string $name) => $commodities->get($name)?->id)
                    ->filter()
                    ->values()
                    ->all(),
            );

            $pesticideModels[$data['code']] = $model;
        }

        $pesticideModels['PST-001']->optTargets()->sync([
            $targets['Ulat Grayak']->id, $targets['Trips']->id, $targets['Kutu Daun']->id,
        ]);
        $pesticideModels['PST-002']->optTargets()->sync([
            $targets['Penggerek Batang Padi']->id, $targets['Wereng Batang Cokelat']->id,
        ]);
        $pesticideModels['PST-003']->optTargets()->sync([
            $targets['Blast']->id, $targets['Antraknosa']->id, $targets['Busuk Buah']->id,
        ]);
        $pesticideModels['PST-004']->optTargets()->sync([
            $targets['Blast']->id, $targets['Hawar Daun Bakteri']->id,
        ]);
        $pesticideModels['PST-005']->optTargets()->sync([
            $targets['Antraknosa']->id, $targets['Busuk Buah']->id, $targets['Blast']->id,
        ]);
        $pesticideModels['PST-006']->optTargets()->sync([
            $targets['Wereng Batang Cokelat']->id, $targets['Penggerek Batang Padi']->id,
        ]);
        $pesticideModels['PST-007']->optTargets()->sync([
            $targets['Echinochloa crus-galli']->id, $targets['Cyperus iria']->id, $targets['Monochoria vaginalis']->id,
        ]);
        $pesticideModels['PST-008']->optTargets()->sync([
            $targets['Blast']->id, $targets['Hawar Daun Bakteri']->id, $targets['Antraknosa']->id,
            $targets['Busuk Buah']->id, $targets['Ulat Grayak']->id,
        ]);
        $pesticideModels['PST-009']->optTargets()->sync([
            $targets['Ulat Grayak']->id, $targets['Trips']->id, $targets['Kutu Daun']->id,
        ]);

        $this->verifyDemoRelations($admin);

        if (! Procurement::exists()) {
            $this->seedTransactions($admin, $petugas, $petugas2, $categories, $commodities, $targets, $pesticideModels);
        }
    }

    /**
     * Menandai beberapa relasi label sebagai terverifikasi supaya halaman
     * Referensi Pengendalian OPT memiliki data demonstrasi.
     */
    private function verifyDemoRelations(User $admin): void
    {
        $demo = [
            ['PST-006', 'Padi', 'Wereng Batang Cokelat', '0,75', 'l/ha', 'Disemprot merata ke batang padi saat populasi wereng mencapai ambang kendali.', 'Label Regent 50 SC'],
            ['PST-002', 'Padi', 'Penggerek Batang Padi', '12', 'kg/ha', 'Ditebar merata pada petakan sawah dengan lapisan air 3-5 cm.', 'Label Furadan 3GR'],
            ['PST-005', 'Cabai', 'Antraknosa', '2', 'ml/l', 'Disemprot pada buah dan daun muda tiap 7-10 hari saat mulai muncul gejala.', 'Label Amistar Top'],
            ['PST-005', 'Tomat', 'Busuk Buah', '2', 'ml/l', 'Disemprot untuk melindungi buah muda dari infeksi Phytophthora.', 'Label Amistar Top'],
            ['PST-001', 'Cabai', 'Ulat Grayak', '1', 'ml/l', 'Disemprot sore hari ketika larva aktif memakan daun.', 'Label Decis 25 EC'],
            ['PST-009', 'Bawang Merah', 'Trips', '3', 'ml/l', 'Aplikasi nabati dengan interval 5-7 hari sesuai label.', 'Label Neem Guard'],
        ];

        $commodityIds = DB::table('commodities')->pluck('id', 'name');
        $optIds = DB::table('opt_targets')->pluck('id', 'name');
        $pesticideIds = DB::table('pesticides')->pluck('id', 'code');

        foreach ($demo as [$code, $commodity, $opt, $dose, $unit, $notes, $source]) {
            $pesticideId = $pesticideIds[$code] ?? null;
            $commodityId = $commodityIds[$commodity] ?? null;
            $optId = $optIds[$opt] ?? null;

            if (! $pesticideId || ! $commodityId || ! $optId) {
                continue;
            }

            DB::table('pestisida_opt')
                ->where('pesticide_id', $pesticideId)
                ->where('commodity_id', $commodityId)
                ->where('opt_target_id', $optId)
                ->update([
                    'dose' => $dose,
                    'dose_unit' => $unit,
                    'application_method' => $notes,
                    'usage_notes' => null,
                    'reference_source' => $source,
                    'verification_status' => 'terverifikasi',
                    'verified_at' => now(),
                    'verified_by' => $admin->id,
                ]);
        }
    }

    private function seedTransactions(User $admin, User $petugas, User $petugas2, $categories, $commodities, $targets, array $pesticides): void
    {
        $stockService = app(StockService::class);

        $procurements = [
            [
                'date' => now()->subMonths(3)->toDateString(),
                'source' => 'APBD Provinsi',
                'supplier' => 'CV Sarana Tani Nusantara',
                'document_number' => 'SP/2026/001',
                'received_by' => 'Administrator Brigade',
                'items' => [
                    ['pesticide_id' => $pesticides['PST-001']->id, 'batch_number' => 'DCS-2601A', 'quantity' => 60, 'unit' => 'Liter', 'unit_price' => 185000, 'expiry_date' => now()->addMonths(14)->toDateString()],
                    ['pesticide_id' => $pesticides['PST-003']->id, 'batch_number' => 'ANT-2602A', 'quantity' => 80, 'unit' => 'Kg', 'unit_price' => 145000, 'expiry_date' => now()->addMonths(18)->toDateString()],
                    ['pesticide_id' => $pesticides['PST-004']->id, 'batch_number' => 'DTH-2603A', 'quantity' => 70, 'unit' => 'Kg', 'unit_price' => 120000, 'expiry_date' => now()->addMonths(2)->toDateString()],
                ],
            ],
            [
                'date' => now()->subMonth()->toDateString(),
                'source' => 'APBN',
                'supplier' => 'PT Agro Makmur Sentosa',
                'document_number' => 'SP/2026/014',
                'received_by' => 'Administrator Brigade',
                'items' => [
                    ['pesticide_id' => $pesticides['PST-006']->id, 'batch_number' => 'RGT-2604B', 'quantity' => 45, 'unit' => 'Liter', 'unit_price' => 265000, 'expiry_date' => now()->addMonths(12)->toDateString()],
                    ['pesticide_id' => $pesticides['PST-005']->id, 'batch_number' => 'AMS-2605B', 'quantity' => 35, 'unit' => 'Liter', 'unit_price' => 385000, 'expiry_date' => now()->addMonths(16)->toDateString()],
                    ['pesticide_id' => $pesticides['PST-002']->id, 'batch_number' => 'FRD-2606B', 'quantity' => 120, 'unit' => 'Kg', 'unit_price' => 95000, 'expiry_date' => now()->addMonths(20)->toDateString()],
                ],
            ],
            [
                'date' => now()->subDays(5)->toDateString(),
                'source' => 'APBD Kabupaten',
                'supplier' => 'Koperasi Tani Sejahtera',
                'document_number' => 'SP/2026/027',
                'received_by' => 'Administrator Brigade',
                'items' => [
                    ['pesticide_id' => $pesticides['PST-007']->id, 'batch_number' => 'RND-2607C', 'quantity' => 40, 'unit' => 'Liter', 'unit_price' => 135000, 'expiry_date' => now()->addMonths(10)->toDateString()],
                ],
            ],
        ];

        foreach ($procurements as $index => $data) {
            $procurement = Procurement::create([
                'number' => 'PGD/2026/'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'date' => $data['date'],
                'source' => $data['source'],
                'supplier' => $data['supplier'],
                'document_number' => $data['document_number'],
                'received_by' => $data['received_by'],
                'status' => 'draft',
                'created_by' => $admin->id,
            ]);

            $total = 0;

            foreach ($data['items'] as $item) {
                $subtotal = $item['quantity'] * $item['unit_price'];
                $total += $subtotal;
                $procurement->details()->create([
                    ...$item,
                    'production_date' => now()->subMonths(4)->toDateString(),
                    'subtotal' => $subtotal,
                ]);
            }

            $procurement->update(['total_value' => $total]);
            $stockService->receive($procurement, $admin);
        }

        [$requestA, $requestB, $requestC, $requestD, $requestE] = [
            $this->makeRequest($petugas, $commodities['Padi'], $targets['Wereng Batang Cokelat'], [
                ['pesticide_id' => $pesticides['PST-001']->id, 'quantity' => 6, 'unit' => 'Liter', 'approved' => 5],
                ['pesticide_id' => $pesticides['PST-003']->id, 'quantity' => 12, 'unit' => 'Kg', 'approved' => 10],
            ], PesticideRequest::STATUS_APPROVED, now()->subDays(12), $admin, ['kecamatan' => 'Ciawi']),
            $this->makeRequest($petugas2, $commodities['Cabai'], $targets['Antraknosa'], [
                ['pesticide_id' => $pesticides['PST-006']->id, 'quantity' => 8, 'unit' => 'Liter', 'approved' => 8],
                ['pesticide_id' => $pesticides['PST-005']->id, 'quantity' => 6, 'unit' => 'Liter', 'approved' => 5],
            ], PesticideRequest::STATUS_APPROVED, now()->subDays(6), $admin, ['kecamatan' => 'Cisaat']),
            $this->makeRequest($petugas, $commodities['Padi'], $targets['Blast'], [
                ['pesticide_id' => $pesticides['PST-004']->id, 'quantity' => 8, 'unit' => 'Kg', 'approved' => 0],
                ['pesticide_id' => $pesticides['PST-001']->id, 'quantity' => 4, 'unit' => 'Liter', 'approved' => 0],
            ], PesticideRequest::STATUS_SUBMITTED, now()->subDays(2), null, ['kecamatan' => 'Ciawi']),
            $this->makeRequest($petugas, $commodities['Jagung'], $targets['Ulat Grayak'], [
                ['pesticide_id' => $pesticides['PST-001']->id, 'quantity' => 3, 'unit' => 'Liter', 'approved' => 0],
            ], PesticideRequest::STATUS_DRAFT, now(), null, ['kecamatan' => 'Ciawi']),
            $this->makeRequest($petugas2, $commodities['Tomat'], $targets['Busuk Buah'], [
                ['pesticide_id' => $pesticides['PST-005']->id, 'quantity' => 10, 'unit' => 'Liter', 'approved' => 0],
            ], PesticideRequest::STATUS_REJECTED, now()->subDays(20), $admin, ['kecamatan' => 'Cisaat'], 'Stok pada periode tersebut dialihkan untuk kegiatan darurat di kecamatan lain.'),
        ];

        $requestA->update(['submitted_at' => now()->subDays(12), 'approved_at' => now()->subDays(10), 'approved_by' => $admin->id]);
        $requestB->update(['submitted_at' => now()->subDays(6), 'approved_at' => now()->subDays(4), 'approved_by' => $admin->id]);
        $requestC->update(['submitted_at' => now()->subDays(2)]);

        $distribution = $stockService->issue($requestA, [
            'date' => now()->subDays(9)->toDateString(),
            'issued_by' => $admin->name,
            'received_by' => $petugas->name,
            'notes' => 'Diserahkan langsung di gudang Brigade Perlindungan Tanaman.',
        ], $admin);

        $bast = $distribution->bast;
        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R>>endobj\n4 0 obj<</Length 44>>stream\nBT /F1 12 Tf 72 720 Td (BAST SIM-BPT Demo) Tj ET\nendstream endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
        Storage::disk('local')->put('bast/demo-bast.pdf', $pdf);

        BastUpload::create([
            'bast_document_id' => $bast->id,
            'file_path' => 'bast/demo-bast.pdf',
            'original_name' => 'BAST-'.str_replace('/', '-', $bast->number).'.pdf',
            'mime_type' => 'application/pdf',
            'size' => strlen($pdf),
            'uploaded_by' => $petugas->id,
            'status' => 'terverifikasi',
        ]);

        $bast->update([
            'status' => BastDocument::STATUS_VERIFIED,
            'verified_at' => now()->subDays(7),
            'verified_by' => $admin->id,
            'admin_notes' => 'Dokumen lengkap dan sesuai dengan barang yang dikeluarkan.',
        ]);
        $requestA->update(['status' => PesticideRequest::STATUS_COMPLETED]);

        foreach ([
            [BastDocument::STATUS_UPLOADED, 'Petugas mengunggah dokumen BAST bertanda tangan.', 8],
            [BastDocument::STATUS_VERIFIED, 'Dokumen BAST diverifikasi oleh admin.', 7],
        ] as [$status, $note, $daysAgo]) {
            BastHistory::create([
                'bast_document_id' => $bast->id,
                'status' => $status,
                'notes' => $note,
                'user_id' => $status === BastDocument::STATUS_UPLOADED ? $petugas->id : $admin->id,
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
        }

        StockRequest::create([
            'number' => 'PSB/2026/0001',
            'date' => now()->toDateString(),
            'pesticide_id' => $pesticides['PST-007']->id,
            'available_stock' => $pesticides['PST-007']->totalStock(),
            'previous_usage' => 12,
            'unmet_requests' => 4,
            'needed_quantity' => 30,
            'proposed_quantity' => 24,
            'reason' => 'Kebutuhan pengendalian gulma pada areal pengembangan padi sawah.',
            'priority' => 'sedang',
            'status' => 'diajukan',
            'notes' => 'Diusulkan pengadaan pada triwulan berikutnya.',
            'created_by' => $admin->id,
        ]);

        StockRequest::create([
            'number' => 'PSB/2026/0002',
            'date' => now()->subDays(3)->toDateString(),
            'pesticide_id' => $pesticides['PST-004']->id,
            'available_stock' => $pesticides['PST-004']->totalStock(),
            'previous_usage' => 25,
            'unmet_requests' => 8,
            'needed_quantity' => 40,
            'proposed_quantity' => 36,
            'reason' => 'Stok menipis dan mendekati kedaluwarsa, perlu penambahan batch baru.',
            'priority' => 'tinggi',
            'status' => 'dalam_proses',
            'notes' => 'Menunggu proses pengadaan.',
            'created_by' => $admin->id,
        ]);
    }

    private function seedCommodityImage(string $name): ?string
    {
        $slug = Str::slug($name);
        $path = 'commodities/'.$slug.'.svg';

        if (Storage::disk('local')->exists($path)) {
            return $path;
        }

        $label = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $initial = htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 1)), ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480" role="img" aria-label="{$label}">
    <defs>
        <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#064e3b" />
            <stop offset="100%" stop-color="#0ea5e9" />
        </linearGradient>
    </defs>
    <rect width="640" height="480" fill="url(#bg)" />
    <circle cx="510" cy="90" r="140" fill="#ffffff" fill-opacity="0.08" />
    <circle cx="120" cy="400" r="180" fill="#ffffff" fill-opacity="0.06" />
    <text x="320" y="250" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="150" font-weight="700" fill="#ffffff" fill-opacity="0.92">{$initial}</text>
    <text x="320" y="320" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="30" font-weight="600" fill="#ffffff" fill-opacity="0.85">{$label}</text>
    <text x="320" y="356" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="16" fill="#ffffff" fill-opacity="0.6">SIM-BPT Master Komoditas</text>
</svg>
SVG;

        if (! Storage::disk('local')->put($path, $svg)) {
            throw new RuntimeException('Gagal menyimpan gambar komoditas default.');
        }

        return $path;
    }

    private function makeRequest(User $user, Commodity $commodity, OptTarget $target, array $items, string $status, $date, ?User $admin = null, array $profile = [], ?string $notes = null): PesticideRequest
    {
        $request = PesticideRequest::create([
            'number' => DocumentNumber::make('PRM', new PesticideRequest),
            'user_id' => $user->id,
            'date' => $date,
            'commodity_id' => $commodity->id,
            'opt_target_id' => $target->id,
            'attack_area' => 12.5,
            'control_area' => 10,
            'reason' => 'Serangan '.$target->name.' di lahan kelompok tani '.$user->kelompok_tani.'.',
            'method' => 'Aplikasi pestisida sesuai anjuran PHT',
            'notes' => 'Permohonan untuk kegiatan pengendalian '.$target->name.'.',
            'status' => $status,
            'admin_notes' => $notes,
        ]);

        foreach ($items as $item) {
            $request->details()->create([
                'pesticide_id' => $item['pesticide_id'],
                'quantity_requested' => $item['quantity'],
                'quantity_approved' => $item['approved'],
                'unit' => $item['unit'],
            ]);
        }

        if ($status === PesticideRequest::STATUS_REJECTED) {
            $request->update(['rejected_at' => now()->subDays(18)]);
        }

        return $request;
    }
}
