<?php

namespace App\Support;

use App\Models\Commodity;
use App\Models\OptAreaRecord;
use App\Models\OptTarget;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validasi dan penyimpanan pendataan luas OPT dari XLSX/CSV.
 *
 * Seluruh baris divalidasi lebih dulu menjadi pratinjau. Penyimpanan dilakukan
 * kemudian dalam satu transaksi, sehingga baris bermasalah tidak pernah masuk.
 *
 * @phpstan-type OptAreaLookups array{
 *     regionsById: array<int, Region>,
 *     regionsByName: array<string, Region>,
 *     regionsByCode: array<string, Region>,
 *     regionsAnyByName: array<string, Region>,
 *     regionsAnyByCode: array<string, Region>,
 *     commodities: array<string, Commodity>,
 *     optTargets: array<string, OptTarget>,
 *     existingByKey: array<string, int>
 * }
 * @phpstan-type OptAreaMasterDefinitions array{
 *     regions: array<int, array<string, mixed>>,
 *     commodities: array<int, array<string, mixed>>,
 *     opt_targets: array<int, array<string, mixed>>
 * }
 */
class OptAreaImporter
{
    private const MAX_ROWS = 5000;

    private const MAX_AREA = 9999999999.99;

    /** @var array<string, array<int, string>>|null */
    private ?array $validationRules = null;

    /** @var array<string, string>|null */
    private ?array $attributeNames = null;

    private const KEY_MAP = [
        'Provinsi' => 'provinsi_name',
        'Kab/Kota' => 'kabupaten_name',
        'Kode Kabupaten' => 'kode_kabupaten',
        'Kecamatan' => 'kecamatan_name',
        'Desa' => 'desa_name',
        'Bulan' => 'month',
        'Tahun' => 'year',
        'Periode' => 'period',
        'Kategori' => 'category',
        'Komoditas' => 'commodity_name',
        'Satuan' => 'area_unit',
        'Jenis OPT' => 'opt_name',
        'LSS Ringan' => 'lss_light',
        'LSS Sedang' => 'lss_medium',
        'LSS Berat' => 'lss_heavy',
        'LSS Puso' => 'lss_puso',
        'Terkendali' => 'controlled_area',
        'Panen' => 'harvested_area',
        'LTS Ringan' => 'lts_light',
        'LTS Sedang' => 'lts_medium',
        'LTS Berat' => 'lts_heavy',
        'LTS Puso' => 'lts_puso',
        'LP (Pemusnahan)' => 'lp_eradication',
        'LP (Pestisida Kimia)' => 'lp_chemical',
        'LP (Cara Lain)' => 'lp_other',
        'LP (Agens Hayati)' => 'lp_biological',
        'LKS Ringan' => 'lks_light',
        'LKS Sedang' => 'lks_medium',
        'LKS Berat' => 'lks_heavy',
        'LKS Puso' => 'lks_puso',
    ];

    /**
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function preview(UploadedFile $file): array
    {
        $rows = Spreadsheet::read($file);

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak berisi data pendataan OPT.']);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'Impor dibatasi maksimal 5.000 baris per berkas.',
            ]);
        }

        $headers = array_keys($rows[0]);
        $missing = array_values(array_diff(array_keys(self::KEY_MAP), $headers));
        $unknown = array_values(array_diff($headers, array_keys(self::KEY_MAP)));

        if ($missing !== [] || $unknown !== []) {
            $details = [];

            if ($missing !== []) {
                $details[] = 'Kolom belum ada: '.implode(', ', array_slice($missing, 0, 8));
            }

            if ($unknown !== []) {
                $details[] = 'Kolom tidak dikenal: '.implode(', ', array_slice($unknown, 0, 8));
            }

            throw ValidationException::withMessages([
                'file' => 'Struktur kolom tidak sesuai templat. '.implode('. ', $details).'.',
            ]);
        }

        $lookups = $this->buildLookups();
        $previewRows = [];
        $seenKeys = [];
        $summary = ['total' => 0, 'valid' => 0, 'error' => 0, 'duplicate' => 0];

        foreach ($rows as $index => $row) {
            $source = [];

            foreach (self::KEY_MAP as $header => $key) {
                $source[$key] = trim((string) ($row[$header] ?? ''));
            }

            [$attributes, $errors, $duplicate, $existingId, $duplicateRow, $newMasters] = $this->validateRow(
                $source,
                $seenKeys,
                $index + 2,
                $lookups,
            );

            $status = $errors !== []
                ? 'error'
                : ($duplicate ? 'duplicate' : 'valid');

            $previewRows[] = [
                'row' => $index + 2,
                'status' => $status,
                'errors' => array_values($errors),
                'values' => collect(OptAreaRecord::HEADERS)
                    ->mapWithKeys(fn (string $header) => [$header => (string) ($row[$header] ?? '')])
                    ->all(),
                'attributes' => $attributes,
                'existing_id' => $existingId,
                'duplicate_row' => $duplicateRow,
                'new_masters' => $newMasters,
            ];

            $summary['total']++;
            $summary[$status]++;
        }

        return ['rows' => $previewRows, 'summary' => $summary];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function validationRules(): array
    {
        return $this->validationRules ??= [
            'provinsi_name' => ['required', 'string', 'max:150'],
            'kabupaten_name' => ['required', 'string', 'max:150'],
            'kode_kabupaten' => ['nullable', 'string', 'max:50'],
            'kecamatan_name' => ['required', 'string', 'max:150'],
            'desa_name' => ['required', 'string', 'max:150'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'period' => ['required', 'in:I,II'],
            'category' => ['required', 'in:'.implode(',', Commodity::GROUPS)],
            'commodity_name' => ['required', 'string', 'max:150'],
            'area_unit' => ['required', 'in:Ha,m²'],
            'opt_name' => ['required', 'string', 'max:150'],
            ...collect(OptAreaRecord::NUMERIC_FIELDS)->mapWithKeys(fn (string $field) => [
                $field => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_AREA],
            ])->all(),
        ];
    }

    /**
     * ID sementara untuk master yang belum ada. Master dibuat secara nyata
     * hanya saat impor dijalankan, di dalam transaksi yang sama dengan data.
     */
    private function virtualId(string $key): int
    {
        return -1 - (int) hexdec(substr(sha1($key), 0, 15));
    }

    /**
     * @return OptAreaMasterDefinitions
     */
    private function emptyMasterDefinitions(): array
    {
        return ['regions' => [], 'commodities' => [], 'opt_targets' => []];
    }

    /**
     * @param  OptAreaMasterDefinitions  $definitions
     */
    private function rememberRegion(array &$definitions, Region $region): void
    {
        $definitions['regions'][(int) $region->id] = [
            'id' => (int) $region->id,
            'parent_id' => $region->parent_id === null ? null : (int) $region->parent_id,
            'level' => (string) $region->level,
            'name' => (string) $region->name,
            'code' => $region->code === null ? null : (string) $region->code,
            'is_active' => true,
        ];
    }

    /**
     * @param  OptAreaMasterDefinitions  $definitions
     */
    private function rememberCommodity(array &$definitions, Commodity $commodity): void
    {
        $definitions['commodities'][(int) $commodity->id] = [
            'id' => (int) $commodity->id,
            'name' => (string) $commodity->name,
            'group_name' => $commodity->group_name === null ? null : (string) $commodity->group_name,
            'is_active' => true,
        ];
    }

    /**
     * @param  OptAreaMasterDefinitions  $definitions
     */
    private function rememberOptTarget(array &$definitions, OptTarget $target): void
    {
        $definitions['opt_targets'][(int) $target->id] = [
            'id' => (int) $target->id,
            'name' => (string) $target->name,
            'type' => (string) $target->type,
            'is_active' => true,
        ];
    }

    private function virtualRegion(string $level, int $parentId, string $name, ?string $code = null): Region
    {
        $region = new Region([
            'parent_id' => $level === Region::LEVEL_PROVINSI ? null : $parentId,
            'level' => $level,
            'name' => $name,
            'code' => $code,
            'is_active' => true,
        ]);
        $region->setAttribute('id', $this->virtualId($level.'|'.$parentId.'|'.$name.'|'.($code ?? '')));

        return $region;
    }

    private function virtualCommodity(string $name, string $category): Commodity
    {
        $commodity = new Commodity([
            'name' => $name,
            'group_name' => $category,
            'is_active' => true,
        ]);
        $commodity->setAttribute('id', $this->virtualId('commodity|'.$name));

        return $commodity;
    }

    private function virtualOptTarget(string $name): OptTarget
    {
        $target = new OptTarget([
            'name' => $name,
            'type' => 'Lainnya',
            'is_active' => true,
        ]);
        $target->setAttribute('id', $this->virtualId('opt|'.$name));

        return $target;
    }

    /**
     * Pemeriksaan ringan untuk semua baris. Validator Laravel hanya dipanggil
     * saat sebuah nilai bermasalah agar pesan galatnya tetap spesifik.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, string>
     */
    private function validateValues(array $values): array
    {
        $rules = $this->validationRules();
        $errors = [];

        $strings = [
            'provinsi_name' => 150,
            'kabupaten_name' => 150,
            'kecamatan_name' => 150,
            'desa_name' => 150,
            'commodity_name' => 150,
            'opt_name' => 150,
        ];

        foreach ($strings as $field => $max) {
            $value = $values[$field];

            if ($value === null || $value === '' || (is_string($value) && trim($value) === '')) {
                $errors[] = $this->fieldMessage($field, $value, $rules);

                continue;
            }

            if (! is_string($value) || mb_strlen($value) > $max) {
                $errors[] = $this->fieldMessage($field, $value, $rules);
            }
        }

        $code = $values['kode_kabupaten'];

        if ($code !== null && $code !== '' && (! is_string($code) || mb_strlen($code) > 50)) {
            $errors[] = $this->fieldMessage('kode_kabupaten', $code, $rules);
        }

        foreach (['month' => [1, 12], 'year' => [2000, 2100]] as $field => [$min, $max]) {
            $value = $values[$field];

            if ($value === null || $value === '') {
                $errors[] = $this->fieldMessage($field, $value, $rules);

                continue;
            }

            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                $errors[] = $this->fieldMessage($field, $value, $rules);

                continue;
            }

            if ((int) $value < $min || (int) $value > $max) {
                $errors[] = $this->fieldMessage($field, $value, $rules);
            }
        }

        foreach (['period' => ['I', 'II'], 'area_unit' => ['Ha', 'm²']] as $field => $allowed) {
            $value = $values[$field];

            if ($value === null || $value === '' || ! in_array((string) $value, $allowed, true)) {
                $errors[] = $this->fieldMessage($field, $value, $rules);
            }
        }

        $category = $values['category'];

        if ($category === null || $category === '' || ! in_array((string) $category, Commodity::GROUPS, true)) {
            $errors[] = $this->fieldMessage('category', $category, $rules);
        }

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $value = $values[$field];

            if ($value === null || $value === '') {
                continue;
            }

            $invalid = ! is_numeric($value);

            if (! $invalid) {
                $matches = [];
                $invalid = preg_match('/^[+-]?\d*\.?(\d*)$/', (string) $value, $matches) !== 1
                    || strlen((string) end($matches)) > 2;
            }

            if (! $invalid && ((float) $value < 0 || (float) $value > self::MAX_AREA)) {
                $invalid = true;
            }

            if ($invalid) {
                $errors[] = $this->fieldMessage($field, $value, $rules);
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, array<int, string>>  $rules
     */
    private function fieldMessage(string $field, mixed $value, array $rules): string
    {
        $validator = Validator::make([$field => $value], [$field => $rules[$field]], [], $this->attributeNames());
        $validator->fails();
        $message = $validator->errors()->first($field);

        return $message !== ''
            ? $message
            : $this->attributeNames()[$field].' tidak valid.';
    }

    /**
     * @param  array<string, string>  $source
     * @param  array<string, int>  $seenKeys
     * @param  OptAreaLookups  $lookups
     * @return array{0: array<string, mixed>, 1: array<int, string>, 2: bool, 3: int|null, 4: int|null, 5: OptAreaMasterDefinitions}
     */
    private function validateRow(array $source, array &$seenKeys, int $excelRow, array &$lookups): array
    {
        $month = $this->normalizeMonth($source['month']);
        $period = $this->normalizePeriod($source['period']);
        $category = $this->normalizeCategory($source['category']);
        $areaUnit = $this->normalizeUnit($source['area_unit']);

        $values = [
            'provinsi_name' => $source['provinsi_name'],
            'kabupaten_name' => $source['kabupaten_name'],
            'kode_kabupaten' => $source['kode_kabupaten'],
            'kecamatan_name' => $source['kecamatan_name'],
            'desa_name' => $source['desa_name'],
            'month' => $month,
            'year' => $source['year'],
            'period' => $period,
            'category' => $category,
            'commodity_name' => $source['commodity_name'],
            'area_unit' => $areaUnit,
            'opt_name' => $source['opt_name'],
        ];

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $values[$field] = $this->normalizeArea($source[$field]);
        }

        $errors = $this->validateValues($values);
        $newMasters = $this->emptyMasterDefinitions();

        [$regionIds, $regionMasters] = $this->resolveRegions($values, $lookups);
        $newMasters['regions'] = $regionMasters;

        // Master nonaktif tidak boleh diaktifkan ulang oleh impor. Baris yang
        // merujuk master nonaktif ditolak dan masuk laporan kesalahan.
        foreach ([
            'provinsi_id' => 'Provinsi',
            'kabupaten_id' => 'Kab/Kota',
            'kecamatan_id' => 'Kecamatan',
            'desa_id' => 'Desa',
        ] as $field => $label) {
            $regionId = $regionIds[$field] ?? null;

            if ($regionId === null || (int) $regionId < 0) {
                continue;
            }

            $region = $lookups['regionsById'][(int) $regionId] ?? null;

            if ($region instanceof Region && ! $region->is_active) {
                $errors[] = $label.' "'.$region->name.'" tidak aktif; aktifkan melalui Master Data sebelum mengimpor.';
            }
        }

        $commodity = $lookups['commodities'][$values['commodity_name']] ?? null;

        if (! $commodity && $values['commodity_name'] !== '') {
            $commodity = $this->virtualCommodity(
                $values['commodity_name'],
                $values['category'] ?: Commodity::GROUPS[0],
            );
            $lookups['commodities'][$values['commodity_name']] = $commodity;
            $this->rememberCommodity($newMasters, $commodity);
        } elseif ($commodity && ! $commodity->is_active) {
            $errors[] = 'Komoditas "'.$values['commodity_name'].'" tidak aktif; aktifkan melalui Master Data sebelum mengimpor.';
        }

        $optTarget = $lookups['optTargets'][$values['opt_name']] ?? null;

        if (! $optTarget && $values['opt_name'] !== '') {
            $optTarget = $this->virtualOptTarget($values['opt_name']);
            $lookups['optTargets'][$values['opt_name']] = $optTarget;
            $this->rememberOptTarget($newMasters, $optTarget);
        } elseif ($optTarget && ! $optTarget->is_active) {
            $errors[] = 'Jenis OPT "'.$values['opt_name'].'" tidak aktif; aktifkan melalui Master Data sebelum mengimpor.';
        }

        $regionsComplete = ($regionIds['provinsi_id'] ?? null) !== null
            && ($regionIds['kabupaten_id'] ?? null) !== null
            && ($regionIds['kecamatan_id'] ?? null) !== null
            && ($regionIds['desa_id'] ?? null) !== null;

        if ($values['year'] === '' || $values['month'] === null || $values['period'] === null
            || $values['category'] === null || $values['area_unit'] === null
            || ! $commodity || ! $optTarget || ! $regionsComplete) {
            // Atribut belum lengkap; duplikat tidak dapat dinilai dengan aman.
            return [
                $this->buildAttributes($values, $regionIds, $commodity?->id, $optTarget?->id),
                $errors,
                false,
                null,
                null,
                $newMasters,
            ];
        }

        $attributes = $this->buildAttributes($values, $regionIds, (int) $commodity->id, (int) $optTarget->id);
        $key = $this->duplicateKey($attributes);
        $existingId = $lookups['existingByKey'][$key] ?? null;

        $duplicate = false;
        $duplicateRow = null;

        if (isset($seenKeys[$key])) {
            $duplicate = true;
            $duplicateRow = $seenKeys[$key];
        } elseif ($existingId !== null) {
            $duplicate = true;
        } else {
            $seenKeys[$key] = $excelRow;
        }

        return [$attributes, $errors, $duplicate, $existingId, $duplicateRow, $newMasters];
    }

    /**
     * Master yang belum ada (atau nonaktif) Dipakai apa adanya dari berkas.
     * Pembuatan/administrasi master dilakukan saat data benar-benar disimpan.
     *
     * @param  array<string, mixed>  $values
     * @param  OptAreaLookups  $lookups
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    private function resolveRegions(array $values, array &$lookups): array
    {
        $newMasters = $this->emptyMasterDefinitions();
        $ids = [
            'provinsi_id' => null,
            'kabupaten_id' => null,
            'kecamatan_id' => null,
            'desa_id' => null,
            'kode_kabupaten' => $values['kode_kabupaten'] ?: null,
        ];

        $remember = function (Region $region) use (&$lookups, &$newMasters): void {
            $parentId = (int) ($region->parent_id ?? 0);
            $key = $this->regionKey((string) $region->level, $parentId, (string) $region->name);
            $lookups['regionsByName'][$key] ??= $region;
            $lookups['regionsAnyByName'][$region->level.'|'.$region->name] ??= $region;

            if ($region->code) {
                $lookups['regionsByCode'][$this->regionKey((string) $region->level, $parentId, (string) $region->code)] ??= $region;
                $lookups['regionsAnyByCode'][$region->level.'|'.$region->code] ??= $region;
            }

            // Hanya master virtual yang akan dibuat saat impor. Master lama yang
            // sudah nonaktif tidak boleh diaktifkan ulang oleh berkas impor.
            if ((int) $region->id < 0) {
                $this->rememberRegion($newMasters, $region);
            }
        };

        $provinsi = $lookups['regionsByName'][$this->regionKey(Region::LEVEL_PROVINSI, 0, $values['provinsi_name'])]
            ?? $lookups['regionsAnyByName'][Region::LEVEL_PROVINSI.'|'.$values['provinsi_name']]
            ?? null;

        if (! $provinsi && $values['provinsi_name'] !== '') {
            $provinsi = $this->virtualRegion(Region::LEVEL_PROVINSI, 0, $values['provinsi_name']);
            $remember($provinsi);
        }

        $findKabupaten = function (bool $byCode, string $value) use (&$lookups, $provinsi): ?Region {
            if ($value === '') {
                return null;
            }

            $parentId = $provinsi instanceof Region ? (int) $provinsi->id : 0;
            $key = $this->regionKey(Region::LEVEL_KABUPATEN, $parentId, $value);
            $region = $byCode
                ? ($lookups['regionsByCode'][$key] ?? null)
                : ($lookups['regionsByName'][$key] ?? null);

            if (! $provinsi && ! $region) {
                $anyKey = Region::LEVEL_KABUPATEN.'|'.$value;
                $region = $byCode
                    ? ($lookups['regionsAnyByCode'][$anyKey] ?? null)
                    : ($lookups['regionsAnyByName'][$anyKey] ?? null);
            }

            return $region;
        };

        $kabupaten = null;

        if ($values['kabupaten_name'] !== '') {
            $kabupaten = $findKabupaten(false, $values['kabupaten_name']);

            if (! $kabupaten && $values['kode_kabupaten'] !== '') {
                $kabupaten = $findKabupaten(true, $values['kode_kabupaten']);
            }
        }

        if (! $kabupaten && $values['kode_kabupaten'] !== '') {
            $kabupaten = $findKabupaten(true, $values['kode_kabupaten']);
        }

        if (! $kabupaten && $values['kabupaten_name'] !== '') {
            $kabupaten = $this->virtualRegion(
                Region::LEVEL_KABUPATEN,
                $provinsi instanceof Region ? (int) $provinsi->id : 0,
                $values['kabupaten_name'],
                $values['kode_kabupaten'] ?: null,
            );
            $remember($kabupaten);
        }

        if ($kabupaten instanceof Region && ((int) $kabupaten->id < 0 || ! $kabupaten->is_active)) {
            $remember($kabupaten);
        }

        if (! $kabupaten) {
            $ids['kode_kabupaten'] = $values['kode_kabupaten'] ?: null;
            $ids['provinsi_id'] = $provinsi?->id;

            return [$ids, $newMasters['regions']];
        }

        $ids['kode_kabupaten'] = $values['kode_kabupaten'] ?: ($kabupaten->code ?? null);
        $ids['provinsi_id'] = $provinsi?->id;
        $ids['kabupaten_id'] = (int) $kabupaten->id;

        $kecamatan = $lookups['regionsByName'][$this->regionKey(
            Region::LEVEL_KECAMATAN,
            (int) $kabupaten->id,
            $values['kecamatan_name'],
        )] ?? null;

        if (! $kecamatan && $values['kecamatan_name'] !== '') {
            $kecamatan = $this->virtualRegion(
                Region::LEVEL_KECAMATAN,
                (int) $kabupaten->id,
                $values['kecamatan_name'],
            );
            $remember($kecamatan);
        }

        if ($kecamatan instanceof Region && ((int) $kecamatan->id < 0 || ! $kecamatan->is_active)) {
            $remember($kecamatan);
        }

        $ids['kecamatan_id'] = $kecamatan?->id;

        if (! $kecamatan) {
            return [$ids, $newMasters['regions']];
        }

        $desa = $lookups['regionsByName'][$this->regionKey(
            Region::LEVEL_DESA,
            (int) $kecamatan->id,
            $values['desa_name'],
        )] ?? null;

        if (! $desa && $values['desa_name'] !== '') {
            $desa = $this->virtualRegion(
                Region::LEVEL_DESA,
                (int) $kecamatan->id,
                $values['desa_name'],
            );
            $remember($desa);
        }

        if ($desa instanceof Region && ((int) $desa->id < 0 || ! $desa->is_active)) {
            $remember($desa);
        }

        $ids['desa_id'] = $desa?->id;

        return [$ids, $newMasters['regions']];
    }

    private function regionKey(string $level, int $parentId, string $value): string
    {
        return $level.'|'.$parentId.'|'.$value;
    }

    /**
     * @return OptAreaLookups
     */
    private function buildLookups(): array
    {
        $regionsById = [];
        $regionsByName = [];
        $regionsByCode = [];
        $regionsAnyByName = [];
        $regionsAnyByCode = [];

        Region::query()
            ->whereIn('level', [
                Region::LEVEL_PROVINSI,
                Region::LEVEL_KABUPATEN,
                Region::LEVEL_KECAMATAN,
                Region::LEVEL_DESA,
            ])
            ->orderByDesc('is_active')
            ->get(['id', 'parent_id', 'level', 'name', 'code', 'is_active'])
            ->each(function (Region $region) use (&$regionsById, &$regionsByName, &$regionsByCode, &$regionsAnyByName, &$regionsAnyByCode): void {
                $parentId = (int) ($region->parent_id ?? 0);
                $name = (string) $region->name;
                $code = (string) ($region->code ?? '');

                $regionsById[(int) $region->id] = $region;
                $regionsByName[$this->regionKey($region->level, $parentId, $name)] ??= $region;
                $regionsAnyByName[$region->level.'|'.$name] ??= $region;

                if ($code !== '') {
                    $regionsByCode[$this->regionKey($region->level, $parentId, $code)] ??= $region;
                    $regionsAnyByCode[$region->level.'|'.$code] ??= $region;
                }
            });

        $commodities = [];

        Commodity::query()
            ->orderByDesc('is_active')
            ->get(['id', 'name', 'group_name', 'is_active'])
            ->each(function (Commodity $commodity) use (&$commodities): void {
                $commodities[(string) $commodity->name] ??= $commodity;
            });

        $optTargets = [];

        OptTarget::query()
            ->orderByDesc('is_active')
            ->get(['id', 'name', 'is_active'])
            ->each(function (OptTarget $optTarget) use (&$optTargets): void {
                $optTargets[(string) $optTarget->name] ??= $optTarget;
            });

        $existingByKey = [];
        $duplicateFields = [
            'id', 'provinsi_id', 'kabupaten_id', 'kecamatan_id', 'desa_id',
            'year', 'month', 'period', 'category', 'commodity_id',
            'area_unit', 'opt_target_id',
        ];

        OptAreaRecord::query()
            ->select($duplicateFields)
            ->chunkById(1000, function (ModelCollection $records) use (&$existingByKey, $duplicateFields): void {
                foreach ($records as $record) {
                    $key = $this->duplicateKey($record->only($duplicateFields));
                    $existingByKey[$key] ??= (int) $record->id;
                }
            });

        return [
            'regionsById' => $regionsById,
            'regionsByName' => $regionsByName,
            'regionsByCode' => $regionsByCode,
            'regionsAnyByName' => $regionsAnyByName,
            'regionsAnyByCode' => $regionsAnyByCode,
            'commodities' => $commodities,
            'optTargets' => $optTargets,
            'existingByKey' => $existingByKey,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $regionIds
     * @return array<string, mixed>
     */
    private function buildAttributes(array $values, array $regionIds, ?int $commodityId, ?int $optTargetId): array
    {
        $attributes = [
            'provinsi_id' => $regionIds['provinsi_id'] ?? null,
            'kabupaten_id' => $regionIds['kabupaten_id'] ?? null,
            'kode_kabupaten' => $regionIds['kode_kabupaten'] ?? null,
            'kecamatan_id' => $regionIds['kecamatan_id'] ?? null,
            'desa_id' => $regionIds['desa_id'] ?? null,
            'year' => $values['year'] !== '' ? (int) $values['year'] : null,
            'month' => $values['month'] !== null ? (int) $values['month'] : null,
            'period' => $values['period'] ?: null,
            'category' => $values['category'] ?: null,
            'commodity_id' => $commodityId,
            'area_unit' => $values['area_unit'] ?: null,
            'opt_target_id' => $optTargetId,
        ];

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $attributes[$field] = $values[$field] !== '' && $values[$field] !== null
                ? (string) $values[$field]
                : null;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function duplicateKey(array $attributes): string
    {
        return implode('|', array_map(
            fn (string $field) => (string) ($attributes[$field] ?? ''),
            [
                'provinsi_id', 'kabupaten_id', 'kecamatan_id', 'desa_id',
                'year', 'month', 'period', 'category', 'commodity_id',
                'area_unit', 'opt_target_id',
            ],
        ));
    }

    /**
     * Master dari berkas dibuat/diaktifkan hanya untuk baris yang akan disimpan.
     * ID negatif dari pratinjau dipetakan ke ID master yang sebenarnya.
     *
     * @param  array<int, array<string, mixed>>  $previewRows
     */
    private function materializeMasters(array &$previewRows): void
    {
        $regionDefinitions = [];
        $commodityDefinitions = [];
        $optTargetDefinitions = [];

        foreach ($previewRows as $row) {
            if ($row['status'] === 'error') {
                continue;
            }

            $definitions = $row['new_masters'] ?? [];

            foreach ($definitions['regions'] ?? [] as $definition) {
                $regionDefinitions[(int) $definition['id']] = $definition;
            }

            foreach ($definitions['commodities'] ?? [] as $definition) {
                $commodityDefinitions[(int) $definition['id']] = $definition;
            }

            foreach ($definitions['opt_targets'] ?? [] as $definition) {
                $optTargetDefinitions[(int) $definition['id']] = $definition;
            }
        }

        $levelOrder = [
            Region::LEVEL_PROVINSI => 1,
            Region::LEVEL_KABUPATEN => 2,
            Region::LEVEL_KECAMATAN => 3,
            Region::LEVEL_DESA => 4,
        ];
        uasort($regionDefinitions, fn (array $left, array $right): int => ($levelOrder[$left['level']] ?? 99) <=> ($levelOrder[$right['level']] ?? 99));

        $regionIds = [];

        foreach ($regionDefinitions as $definition) {
            $virtualId = (int) $definition['id'];
            $parentId = $definition['parent_id'] === null ? null : (int) $definition['parent_id'];

            if ($parentId !== null && $parentId < 0 && isset($regionIds[$parentId])) {
                $parentId = $regionIds[$parentId];
            }

            $query = Region::query()
                ->where('level', $definition['level'])
                ->where('name', $definition['name']);

            $parentId === null
                ? $query->whereNull('parent_id')
                : $query->where('parent_id', $parentId);

            $existing = $query->first();

            if ($existing) {
                $regionIds[$virtualId] = (int) $existing->id;

                continue;
            }

            $code = $definition['code'] ?? null;

            if ($code && Region::query()->where('code', $code)->exists()) {
                $code = null;
            }

            $region = Region::query()->create([
                'id' => $virtualId,
                'parent_id' => $parentId,
                'level' => $definition['level'],
                'name' => $definition['name'],
                'code' => $code,
                'is_active' => true,
            ]);
            $regionIds[$virtualId] = (int) $region->id;
        }

        $commodityIds = [];
        $usedCodes = [];

        foreach ($commodityDefinitions as $definition) {
            $virtualId = (int) $definition['id'];
            $existing = Commodity::query()->where('name', $definition['name'])->first();

            if ($existing) {
                if (! $existing->group_name && $definition['group_name']) {
                    $existing->group_name = $definition['group_name'];
                    $existing->save();
                }

                $commodityIds[$virtualId] = (int) $existing->id;

                continue;
            }

            // New masters get a canonical, unique code. Legacy rows keep their
            // own code and are never merged into a different master.
            $code = $this->uniqueMasterCode(
                'commodities',
                $this->masterCodeBase((string) $definition['name']),
                $usedCodes,
            );
            $usedCodes[$code] = true;

            $commodity = Commodity::query()->create([
                'id' => $virtualId,
                'code' => $code,
                'name' => $definition['name'],
                'group_name' => $definition['group_name'] ?? null,
                'is_active' => true,
            ]);
            $commodityIds[$virtualId] = (int) $commodity->id;
        }

        $optTargetIds = [];

        foreach ($optTargetDefinitions as $definition) {
            $virtualId = (int) $definition['id'];
            $existing = OptTarget::query()->where('name', $definition['name'])->first();

            if ($existing) {
                $optTargetIds[$virtualId] = (int) $existing->id;

                continue;
            }

            $code = $this->uniqueMasterCode(
                'opt_targets',
                'OPT-'.$this->masterCodeBase((string) $definition['name']),
                $usedCodes,
            );
            $usedCodes[$code] = true;

            $target = OptTarget::query()->create([
                'id' => $virtualId,
                'code' => $code,
                'name' => $definition['name'],
                'type' => in_array($definition['type'] ?? null, OptTarget::TYPES, true)
                    ? $definition['type']
                    : 'Lainnya',
                'is_active' => true,
            ]);
            $optTargetIds[$virtualId] = (int) $target->id;
        }

        foreach ($previewRows as &$row) {
            if ($row['status'] === 'error') {
                continue;
            }

            foreach (['provinsi_id', 'kabupaten_id', 'kecamatan_id', 'desa_id'] as $field) {
                $id = $row['attributes'][$field] ?? null;

                if ($id !== null && isset($regionIds[(int) $id])) {
                    $row['attributes'][$field] = $regionIds[(int) $id];
                }
            }

            foreach (['commodity_id' => $commodityIds, 'opt_target_id' => $optTargetIds] as $field => $map) {
                $id = $row['attributes'][$field] ?? null;

                if ($id !== null && isset($map[(int) $id])) {
                    $row['attributes'][$field] = $map[(int) $id];
                }
            }
        }
        unset($row);
    }

    private function masterCodeBase(string $name): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $name) ?: '';
        $base = strtoupper(substr($letters, 0, 3));

        return $base !== '' ? $base : 'BARU';
    }

    /**
     * Canonical master codes are unique. Reserved codes cover masters created
     * earlier in the same import transaction but not yet visible by name.
     *
     * @param  array<string, bool>  $reserved
     */
    private function uniqueMasterCode(string $table, string $base, array $reserved): string
    {
        $candidate = $base;
        $counter = 1;

        while (
            isset($reserved[$candidate])
            || DB::table($table)->where('code', $candidate)->exists()
        ) {
            $candidate = $base.str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  array<int, array<string, mixed>>  $previewRows
     * @return array<string, int>
     */
    public function persist(array $previewRows, string $strategy, User $user): array
    {
        $result = ['created' => 0, 'updated' => 0, 'duplicates' => 0, 'invalid' => 0];

        DB::transaction(function () use (&$previewRows, $strategy, $user, &$result) {
            $this->materializeMasters($previewRows);

            foreach ($previewRows as $row) {
                if ($row['status'] === 'error') {
                    $result['invalid']++;

                    continue;
                }

                if ($row['status'] === 'duplicate') {
                    if ($strategy !== 'update' || ! $row['existing_id']) {
                        $result['duplicates']++;

                        continue;
                    }

                    $record = OptAreaRecord::query()
                        ->lockForUpdate()
                        ->find((int) $row['existing_id']);

                    if (! $record) {
                        $result['duplicates']++;

                        continue;
                    }

                    $old = $record->toArray();
                    $attributes = $row['attributes'];
                    $attributes['updated_by'] = $user->id;
                    $record->fill($attributes);
                    $record->save();
                    AuditLogger::log('opt_area.updated', 'Memperbarui pendataan OPT '.$record->id, $record, $old, $record->toArray());
                    $result['updated']++;

                    continue;
                }

                $attributes = $row['attributes'];
                $attributes['created_by'] = $user->id;
                $attributes['updated_by'] = $user->id;
                $record = OptAreaRecord::query()->create($attributes);
                AuditLogger::log('opt_area.created', 'Membuat pendataan OPT '.$record->id, $record, [], $record->toArray());
                $result['created']++;
            }
        });

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $previewRows
     * @return array<int, array<int, mixed>>
     */
    public function errorReportRows(array $previewRows): array
    {
        $headers = ['Baris', 'Status', 'Kesalahan', ...OptAreaRecord::HEADERS];
        $rows = [];

        foreach ($previewRows as $row) {
            $status = match ($row['status']) {
                'valid' => 'Valid',
                'duplicate' => 'Duplikat',
                default => 'Bermasalah',
            };

            $rows[] = [
                $row['row'],
                $status,
                implode('; ', $row['errors']),
                ...array_values($row['values']),
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @return array<string, string>
     */
    private function attributeNames(): array
    {
        if ($this->attributeNames !== null) {
            return $this->attributeNames;
        }

        $names = [
            'provinsi_name' => 'Provinsi',
            'kabupaten_name' => 'Kab/Kota',
            'kode_kabupaten' => 'Kode Kabupaten',
            'kecamatan_name' => 'Kecamatan',
            'desa_name' => 'Desa',
            'month' => 'Bulan',
            'year' => 'Tahun',
            'period' => 'Periode',
            'category' => 'Kategori',
            'commodity_name' => 'Komoditas',
            'area_unit' => 'Satuan',
            'opt_name' => 'Jenis OPT',
        ];

        foreach (OptAreaRecord::NUMERIC_FIELDS as $field) {
            $names[$field] = array_search($field, self::KEY_MAP, true) ?: $field;
        }

        return $this->attributeNames = $names;
    }

    private function normalizeMonth(string $value): ?int
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return (int) $value;
        }

        foreach (OptAreaRecord::MONTHS as $number => $name) {
            if (strtolower($value) === strtolower($name)) {
                return $number;
            }
        }

        return null;
    }

    private function normalizePeriod(string $value): ?string
    {
        $value = strtoupper(trim($value));

        return match ($value) {
            'I', '1' => OptAreaRecord::PERIOD_I,
            'II', '2' => OptAreaRecord::PERIOD_II,
            default => null,
        };
    }

    private function normalizeCategory(string $value): ?string
    {
        $value = trim($value);

        return match (strtolower($value)) {
            'pangan', 'tanaman pangan' => Commodity::GROUPS[0],
            'hortikultura', 'tanaman hortikultura' => Commodity::GROUPS[1],
            'perkebunan', 'tanaman perkebunan' => Commodity::GROUPS[2],
            default => in_array($value, Commodity::GROUPS, true) ? $value : null,
        };
    }

    private function normalizeUnit(string $value): ?string
    {
        return match (strtolower(trim($value))) {
            'ha', 'hektar' => OptAreaRecord::UNIT_HECTARE,
            'm²', 'm2', 'm^2' => OptAreaRecord::UNIT_SQUARE_METER,
            default => null,
        };
    }

    private function normalizeArea(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace('.', '', $value);
        }

        $value = str_replace(',', '.', $value);

        if (! is_numeric($value)) {
            return $value;
        }

        return number_format((float) $value, 2, '.', '');
    }
}
