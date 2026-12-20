<?php

namespace App\Support\Backup;

use PDO;
use PDOStatement;
use RuntimeException;

/** Snapshot konsisten dan verifikasi integritas untuk database SQLite. */
class SQLiteBackup
{
    public static function snapshot(string $sourcePath, string $destinationPath): void
    {
        if (! is_file($sourcePath)) {
            throw new RuntimeException('Database SQLite sumber tidak ditemukan: '.$sourcePath);
        }

        if (file_exists($destinationPath)) {
            throw new RuntimeException('File tujuan backup sudah ada: '.$destinationPath);
        }

        $pdo = self::connect($sourcePath);

        // VACUUM INTO menghasilkan snapshot konsisten tanpa menyalin file
        // mentah yang bisa berubah saat transaksi masih berjalan.
        $pdo->exec('VACUUM INTO '.$pdo->quote($destinationPath));
    }

    /** @return array{integrity: string, foreign_key_violations: int, migrations: array<int, string>, tables: int} */
    public static function inspect(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('Database backup tidak ditemukan: '.$path);
        }

        $pdo = self::connect($path);
        $integrity = (string) self::query($pdo, 'PRAGMA integrity_check')->fetchColumn();
        $violations = self::query($pdo, 'PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);

        $hasMigrations = self::query(
            $pdo,
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'migrations' LIMIT 1",
        )->fetchColumn();

        $migrations = $hasMigrations
            ? array_map('strval', self::query($pdo, 'SELECT migration FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_COLUMN))
            : [];

        $tables = (int) self::query(
            $pdo,
            "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'",
        )->fetchColumn();

        return [
            'integrity' => $integrity,
            'foreign_key_violations' => count($violations),
            'migrations' => $migrations,
            'tables' => $tables,
        ];
    }

    private static function query(PDO $pdo, string $sql): PDOStatement
    {
        $statement = $pdo->query($sql);

        if (! $statement instanceof PDOStatement) {
            throw new RuntimeException('Gagal menjalankan query SQLite: '.$sql);
        }

        return $statement;
    }

    private static function connect(string $path): PDO
    {
        return new PDO('sqlite:'.$path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
