<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Makes small, cached JPEG derivatives for images that are displayed much
 * smaller than their stored size. Original files are never modified.
 */
final class ImageThumbnail
{
    private const QUALITY = 82;

    /**
     * Return the storage-relative path to a cached thumbnail, or null when the
     * original is already small enough / cannot be processed safely.
     */
    public static function path(string $path, int $maxDimension = 320): ?string
    {
        $maxDimension = in_array($maxDimension, [320, 640], true) ? $maxDimension : 320;

        PrivateFile::assertPath($path);

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return null;
        }

        $absolute = $disk->path($path);
        $info = @getimagesize($absolute);

        if ($info === false) {
            return null;
        }

        [$width, $height] = $info;

        if ($width <= $maxDimension && $height <= $maxDimension) {
            return null;
        }

        $source = match ($info['mime'] ?? '') {
            'image/jpeg' => @imagecreatefromjpeg($absolute),
            'image/png' => @imagecreatefrompng($absolute),
            default => false,
        };

        if (! $source) {
            return null;
        }

        $scale = min($maxDimension / $width, $maxDimension / $height);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $written = imagejpeg($target, null, self::QUALITY);
        $bytes = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if (! $written || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        $key = sha1(implode('|', [
            $path,
            $maxDimension,
            (string) filesize($absolute),
            (string) filemtime($absolute),
        ]));

        $thumbnailPath = "derived/thumbs/{$key}.jpg";

        if (! $disk->exists($thumbnailPath)) {
            $disk->put($thumbnailPath, $bytes, 'private');
        }

        return $thumbnailPath;
    }
}
