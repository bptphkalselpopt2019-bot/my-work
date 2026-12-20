<?php

namespace App\Console\Commands;

use App\Support\Backup\SQLiteBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class BackupApplication extends Command
{
    protected $signature = 'app:backup {--path= : Direktori tujuan backup}';

    protected $description = 'Buat backup konsisten database SQLite dan storage aplikasi';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->error('Perintah ini hanya mendukung koneksi SQLite. Gunakan dump native untuk driver lain.');

            return self::FAILURE;
        }

        $database = (string) config('database.connections.sqlite.database');

        if ($database === ':memory:') {
            $this->error('Backup tidak dapat dibuat dari database in-memory.');

            return self::FAILURE;
        }

        $target = $this->option('path') ?: storage_path('backups/'.now()->format('Ymd_His'));
        $storageSource = storage_path('app');
        $databaseTarget = rtrim($target, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'database.sqlite';
        $storageTarget = rtrim($target, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'storage-app';

        try {
            File::ensureDirectoryExists($target);

            if (file_exists($databaseTarget)) {
                throw new RuntimeException('File backup database sudah ada: '.$databaseTarget);
            }

            SQLiteBackup::snapshot($database, $databaseTarget);

            if (is_dir($storageSource)) {
                File::copyDirectory($storageSource, $storageTarget);
            }

            $checksums = [
                'database.sqlite' => hash_file('sha256', $databaseTarget),
            ];

            if (is_dir($storageTarget)) {
                foreach (File::allFiles($storageTarget) as $file) {
                    $checksums['storage-app/'.$file->getRelativePathname()] = hash_file('sha256', $file->getRealPath());
                }
            }

            $manifest = [
                'created_at' => now()->toIso8601String(),
                'database_driver' => 'sqlite',
                'database_source' => $database,
                'checksums' => $checksums,
                'inspection' => SQLiteBackup::inspect($databaseTarget),
            ];

            $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            if ($manifestJson === false) {
                throw new RuntimeException('Gagal membuat manifest backup.');
            }

            File::put(
                rtrim($target, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'manifest.json',
                $manifestJson,
            );

            $this->info('Backup berhasil dibuat di: '.$target);
            $this->line('Tabel: '.$manifest['inspection']['tables'].' | Migrasi: '.count($manifest['inspection']['migrations']));

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
