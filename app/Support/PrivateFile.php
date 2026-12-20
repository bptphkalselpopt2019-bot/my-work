<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Helpers for files that must never be reachable through a public /storage
 * alias. Files live on the private `local` disk and are exposed only through
 * an authenticated, signed route.
 */
final class PrivateFile
{
    /** Only these storage-relative prefixes may be served. */
    private const ALLOWED_PREFIXES = [
        'activity-documentations/',
        'activity-monitorings/',
        'brigade-assets/',
        'commodities/',
        'derived/thumbs/',
        'dpi-reports/',
        'opt-reports/',
        'procurements/',
        'procurement-receipts/',
        'pesticides/',
        'requests/',
    ];

    public static function url(string $path, bool $download = false): string
    {
        static::assertPath($path);

        $parameters = ['path' => $path];

        if ($download) {
            $parameters['download'] = 1;
        }

        return URL::signedRoute('private.file', $parameters);
    }

    /**
     * Reject traversal, absolute paths and unexpected directories before the
     * path is handed to the filesystem disk.
     */
    public static function assertPath(string $path): void
    {
        $normalized = str_replace('\\', '/', $path);

        if ($normalized === '' || str_starts_with($normalized, '/')
            || str_contains($normalized, "\0")
            || str_contains($normalized, '..')
            || preg_match('#^[A-Za-z]:/#', $normalized) === 1) {
            throw new NotFoundHttpException('Berkas tidak ditemukan.');
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return;
            }
        }

        throw new NotFoundHttpException('Berkas tidak ditemukan.');
    }
}
