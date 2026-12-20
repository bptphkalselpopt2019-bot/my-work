<?php

namespace App\Console\Commands;

use App\Support\Backup\SQLiteBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class VerifyBackup extends Command
{
    protected $signature = 'app:verify-backup {backup : Direktori backup yang akan diverifikasi}';

    protected $description = 'Verifikasi checksum dan integritas satu set backup aplikasi';

    public function handle(): int
    {
        $directory = rtrim($this->argument('backup'), DIRECTORY_SEPARATOR);
        $manifestPath = $directory.DIRECTORY_SEPARATOR.'manifest.json';

        if (! is_file($manifestPath)) {
            $this->error('Manifest backup tidak ditemukan: '.$manifestPath);

            return self::FAILURE;
        }

        $manifest = json_decode((string) File::get($manifestPath), true);

        if (! is_array($manifest) || ! isset($manifest['checksums']) || ! is_array($manifest['checksums'])) {
            $this->error('Format manifest backup tidak valid.');

            return self::FAILURE;
        }

        $failed = false;

        foreach ($manifest['checksums'] as $relative => $expected) {
            $path = $directory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $relative);

            if (! is_file($path) || hash_file('sha256', $path) !== $expected) {
                $this->error('Checksum tidak cocok: '.$relative);
                $failed = true;
            }
        }

        try {
            $inspection = SQLiteBackup::inspect($directory.DIRECTORY_SEPARATOR.'database.sqlite');

            if ($inspection['integrity'] !== 'ok' || $inspection['foreign_key_violations'] > 0) {
                $this->error('Integritas database backup tidak valid.');
                $failed = true;
            }

            if (($manifest['inspection']['migrations'] ?? null) !== $inspection['migrations']) {
                $this->error('Daftar migrasi pada backup tidak sesuai manifest.');
                $failed = true;
            }
        } catch (\Throwable $exception) {
            $this->error('Pemeriksaan database gagal: '.$exception->getMessage());
            $failed = true;
        }

        if ($failed) {
            return self::FAILURE;
        }

        $this->info('Backup terverifikasi: '.count($manifest['checksums']).' berkas, '
            .count($inspection['migrations']).' migrasi, FK bersih.');

        return self::SUCCESS;
    }
}
