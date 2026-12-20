<?php

namespace App\Support\MasterData;

/**
 * Tautan master data yang dipakai modul lain untuk mengarahkan pengguna ke
 * sumber referensi aktif dan jejak auditnya. Tidak membuat rute atau API baru.
 */
final class MasterLinks
{
    /**
     * @param  array<int, string>  $resources
     * @return array<int, array{key: string, label: string, href: string, auditHref: string}>
     */
    public static function for(array $resources): array
    {
        return collect($resources)
            ->unique()
            ->filter(fn (string $resource) => MasterResource::isKnown($resource))
            ->map(fn (string $resource): array => [
                'key' => $resource,
                'label' => MasterResource::label($resource),
                'href' => route('master-data.resources.index', ['resource' => $resource]),
                'auditHref' => self::auditHref($resource),
            ])
            ->values()
            ->all();
    }

    public static function auditHref(string $resource): string
    {
        return route('audit.index', [
            'search' => 'master_data.',
            'model_type' => MasterResource::modelClass($resource),
        ]);
    }
}
