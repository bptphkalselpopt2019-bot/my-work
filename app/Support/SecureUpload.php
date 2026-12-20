<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Single entry point for user-supplied file storage.
 *
 * Every upload goes to the private `local` disk and a failed write is turned
 * into an exception instead of silently persisting a null path.
 */
final class SecureUpload
{
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'local');

        if ($path === false || $path === '') {
            throw new RuntimeException('Gagal menyimpan berkas yang diunggah.');
        }

        return $path;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string>
     */
    public static function storeMany(array $files, string $directory): array
    {
        return array_map(
            fn (UploadedFile $file): string => static::store($file, $directory),
            array_values($files),
        );
    }
}
