<?php

namespace App\Support;

use App\Models\Region;
use Illuminate\Validation\ValidationException;

class RegionHierarchy
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{kabupaten: Region, kecamatan: Region, desa: Region|null}
     */
    public static function resolve(array $data): array
    {
        $kabupaten = Region::query()->active()
            ->where('level', Region::LEVEL_KABUPATEN)
            ->whereKey($data['kabupaten_id'])
            ->first();
        $kecamatan = Region::query()->active()
            ->where('level', Region::LEVEL_KECAMATAN)
            ->whereKey($data['kecamatan_id'])
            ->first();
        $desa = isset($data['desa_id'])
            ? Region::query()->active()
                ->where('level', Region::LEVEL_DESA)
                ->whereKey($data['desa_id'])
                ->first()
            : null;

        if (! $kabupaten) {
            throw ValidationException::withMessages([
                'kabupaten_id' => 'Kabupaten tidak sesuai master wilayah aktif.',
            ]);
        }

        if (! $kecamatan || (int) $kecamatan->parent_id !== (int) $kabupaten->id) {
            throw ValidationException::withMessages([
                'kecamatan_id' => 'Kecamatan tidak berada di bawah kabupaten yang dipilih.',
            ]);
        }

        if (isset($data['desa_id']) && (! $desa || (int) $desa->parent_id !== (int) $kecamatan->id)) {
            throw ValidationException::withMessages([
                'desa_id' => 'Desa/kelurahan tidak berada di bawah kecamatan yang dipilih.',
            ]);
        }

        return compact('kabupaten', 'kecamatan', 'desa');
    }

    /**
     * Validate and canonicalize free-text region fields against the active
     * hierarchy. Historical rows are never rewritten; only incoming writes
     * are checked.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeNames(array $data): array
    {
        $find = static function (mixed $name, string $level, ?Region $parent): ?Region {
            if (! is_string($name) || trim($name) === '') {
                return null;
            }

            return Region::query()
                ->active()
                ->where('level', $level)
                ->when($parent, fn ($query) => $query->where('parent_id', $parent->id))
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
                ->first();
        };

        $kabupaten = $find($data['kabupaten'] ?? null, Region::LEVEL_KABUPATEN, null);
        $kecamatan = $find($data['kecamatan'] ?? null, Region::LEVEL_KECAMATAN, $kabupaten);
        $desa = $find($data['desa'] ?? null, Region::LEVEL_DESA, $kecamatan);

        $errors = [];

        if (filled($data['kabupaten'] ?? null) && ! $kabupaten) {
            $errors['kabupaten'] = 'Kabupaten tidak sesuai master wilayah aktif.';
        }
        if (filled($data['kecamatan'] ?? null) && ! $kecamatan) {
            $errors['kecamatan'] = 'Kecamatan tidak berada di bawah kabupaten yang dipilih.';
        }
        if (filled($data['desa'] ?? null) && ! $desa) {
            $errors['desa'] = 'Desa/kelurahan tidak berada di bawah kecamatan yang dipilih.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ([
            'kabupaten' => $kabupaten,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
        ] as $key => $region) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $region?->name;
            }
        }

        return $data;
    }
}
