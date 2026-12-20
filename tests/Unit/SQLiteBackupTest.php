<?php

use App\Support\Backup\SQLiteBackup;

test('snapshot SQLite menghasilkan salinan yang utuh', function () {
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sim-bpt-backup-'.uniqid('', true);
    mkdir($dir, 0777, true);

    $source = $dir.DIRECTORY_SEPARATOR.'source.sqlite';
    $backup = $dir.DIRECTORY_SEPARATOR.'backup.sqlite';

    try {
        $pdo = new PDO('sqlite:'.$source, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('CREATE TABLE migrations (id INTEGER PRIMARY KEY, migration TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $pdo->exec("INSERT INTO migrations (migration) VALUES ('2026_11_24_000000_test')");
        $pdo->exec("INSERT INTO users (name) VALUES ('Petugas Uji')");
        $pdo = null;

        SQLiteBackup::snapshot($source, $backup);

        expect(is_file($backup))->toBeTrue();

        $report = SQLiteBackup::inspect($backup);

        expect($report['integrity'])->toBe('ok')
            ->and($report['foreign_key_violations'])->toBe(0)
            ->and($report['migrations'])->toBe(['2026_11_24_000000_test'])
            ->and($report['tables'])->toBe(2);

        $restored = new PDO('sqlite:'.$backup);
        expect((string) $restored->query('SELECT name FROM users WHERE id = 1')->fetchColumn())
            ->toBe('Petugas Uji');
    } finally {
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($dir);
    }
});
