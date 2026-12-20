<?php

use App\Support\Backup\SQLiteBackup;

require __DIR__.'/../app/Support/Backup/SQLiteBackup.php';

/** Restorasi simulasi ke direktori temp. Tidak pernah menyentuh DB produksi. */
function drillFail(string $message): void
{
    fwrite(STDERR, 'RESTORE_DRILL_FAIL: '.$message.PHP_EOL);
    exit(1);
}

function drillCopyDirectory(string $source, string $destination): void
{
    if (! is_dir($source)) {
        return;
    }

    mkdir($destination, 0777, true);

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    );

    $sourceRoot = (string) realpath($source);

    foreach ($iterator as $file) {
        $relative = substr((string) $file->getRealPath(), strlen($sourceRoot) + 1);
        $target = $destination.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);

        if ($file->isDir()) {
            mkdir($target, 0777, true);

            continue;
        }

        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0777, true);
        }

        copy($file->getRealPath(), $target);
    }
}

$backup = $argv[1] ?? null;
$workRoot = $argv[2] ?? null;

if (! $backup || ! $workRoot) {
    drillFail('Penggunaan: php scripts/restore-drill.php <direktori-backup> <direktori-kerja-temp>');
}

$backup = rtrim($backup, DIRECTORY_SEPARATOR);
$manifestPath = $backup.DIRECTORY_SEPARATOR.'manifest.json';

if (! is_file($manifestPath)) {
    drillFail('Manifest tidak ditemukan: '.$manifestPath);
}

$manifest = json_decode((string) file_get_contents($manifestPath), true);

if (! is_array($manifest) || ! isset($manifest['checksums']) || ! is_array($manifest['checksums'])) {
    drillFail('Manifest backup tidak valid.');
}

$work = rtrim($workRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'restore-'.date('Ymd_His').'-'.bin2hex(random_bytes(3));

try {
    mkdir($work, 0777, true);
    copy($backup.DIRECTORY_SEPARATOR.'database.sqlite', $work.DIRECTORY_SEPARATOR.'database.sqlite');
    drillCopyDirectory(
        $backup.DIRECTORY_SEPARATOR.'storage-app',
        $work.DIRECTORY_SEPARATOR.'storage-app',
    );

    foreach ($manifest['checksums'] as $relative => $expected) {
        $path = $work.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $relative);

        if (! is_file($path) || hash_file('sha256', $path) !== $expected) {
            drillFail('Checksum hasil restorasi tidak cocok: '.$relative);
        }
    }

    $inspection = SQLiteBackup::inspect($work.DIRECTORY_SEPARATOR.'database.sqlite');

    if ($inspection['integrity'] !== 'ok') {
        drillFail('Integritas database hasil restorasi: '.$inspection['integrity']);
    }

    if ($inspection['foreign_key_violations'] > 0) {
        drillFail('Pelanggaran foreign key: '.$inspection['foreign_key_violations']);
    }

    if (($manifest['inspection']['migrations'] ?? null) !== $inspection['migrations']) {
        drillFail('Daftar migrasi hasil restorasi tidak sesuai manifest.');
    }

    echo 'RESTORE_DRILL_OK: '.$work.PHP_EOL;
    echo 'Tabel: '.$inspection['tables'].' | Migrasi: '.count($inspection['migrations']).' | Berkas: '.count($manifest['checksums']).PHP_EOL;
} catch (Throwable $exception) {
    drillFail($exception->getMessage());
}
