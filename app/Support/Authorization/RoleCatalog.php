<?php

namespace App\Support\Authorization;

use App\Models\User;

final class RoleCatalog
{
    public const SUPER_ADMIN = 'super_admin';
    public const ADMIN = 'admin';
    public const VERIFIKATOR = 'verifikator';
    public const MASTER_DATA_MANAGER = 'master_data_manager';
    public const PETUGAS_BRIGADE = 'petugas_brigade';
    public const ANALIS = 'analis';
    public const POPT = 'popt';
    public const PENYULUH = 'penyuluh';

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return [
            [
                'name' => 'Super Admin',
                'slug' => self::SUPER_ADMIN,
                'description' => 'Akses penuh sistem, RBAC/SBAC, audit, dan konfigurasi sensitif.',
                'label' => 'Super Admin',
                'is_system' => true,
                'is_active' => true,
                'sort_order' => 1,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Administrator',
                'slug' => self::ADMIN,
                'description' => 'Admin operasional dengan izin yang ditetapkan secara eksplisit.',
                'label' => 'Admin',
                'is_system' => true,
                'is_active' => true,
                'sort_order' => 10,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Verifikator',
                'slug' => self::VERIFIKATOR,
                'description' => 'Memverifikasi/menyetujui workflow sesuai domain dan scope.',
                'label' => 'Verifikator',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 20,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Pengelola Master Data',
                'slug' => self::MASTER_DATA_MANAGER,
                'description' => 'Mengelola master data yang diizinkan.',
                'label' => 'Pengelola Master Data',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 30,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Petugas Brigade',
                'slug' => self::PETUGAS_BRIGADE,
                'description' => 'Petugas operasional brigade/perlindungan tanaman.',
                'label' => 'Petugas Brigade',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 40,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Analis',
                'slug' => self::ANALIS,
                'description' => 'Analis laboratorium ISO; aturan posisi ISO tetap berlaku.',
                'label' => 'Analis',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 50,
                'guard_name' => 'web',
            ],
            [
                'name' => 'POPT',
                'slug' => self::POPT,
                'description' => 'Pengamat Organisme Pengganggu Tumbuhan dengan scope wilayah.',
                'label' => 'POPT',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 60,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Penyuluh',
                'slug' => self::PENYULUH,
                'description' => 'Penyuluh dengan scope wilayah.',
                'label' => 'Penyuluh',
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 70,
                'guard_name' => 'web',
            ],
            [
                'name' => 'Petugas',
                'slug' => User::ROLE_PETUGAS,
                'description' => 'Role legacy kompatibilitas untuk petugas existing.',
                'label' => 'Petugas (Legacy)',
                'is_system' => true,
                'is_active' => true,
                'sort_order' => 80,
                'guard_name' => 'web',
            ],
        ];
    }

    /** @return array<string, array<int, string>> */
    public static function defaultPermissionSlugs(): array
    {
        $all = array_column(PermissionCatalog::all(), 'slug');

        $byPrefix = function (array $prefixes) use ($all): array {
            return array_values(array_filter($all, static function (string $slug) use ($prefixes): bool {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($slug, $prefix)) {
                        return true;
                    }
                }
                return false;
            }));
        };

        return [
            self::SUPER_ADMIN => $all, // bypass semantics may be added in service; keep explicit too
            self::ADMIN => $byPrefix([
                'dashboard.', 'users.', 'audit.', 'master.', 'requests.', 'verification.', 'bast.', 'distributions.', 'assets.', 'reports.', 'stock.', 'procurements.', 'iso.', 'settings.',
            ]),
            self::VERIFIKATOR => $byPrefix([
                'dashboard.summary.view', 'verification.', 'reports.opt.view_scope', 'reports.opt.verify', 'reports.dpi.view_scope', 'reports.dpi.verify',
            ]),
            self::MASTER_DATA_MANAGER => $byPrefix([
                'dashboard.summary.view', 'master.',
            ]),
            self::PETUGAS_BRIGADE => $byPrefix([
                'dashboard.summary.view', 'dashboard.summary.view_brigade', 'requests.pesticide_request.view_own', 'requests.pesticide_request.create', 'requests.pesticide_request.update', 'requests.pesticide_request.submit', 'requests.pesticide_request.print', 'bast.document.view', 'bast.document.upload', 'distributions.record.view', 'assets.brigade.view_scope', 'reports.opt.view_scope', 'reports.opt.create', 'reports.opt.update', 'reports.dpi.view_scope', 'reports.dpi.create', 'reports.dpi.update', 'reports.area.view_scope', 'reports.area.create', 'reports.area.update', 'reports.period.view', 'settings.profile.',
            ]),
            self::ANALIS => $byPrefix([
                'dashboard.summary.view', 'iso.management.view', 'iso.lab.view_requests', 'iso.lab.execute_tests', 'settings.profile.',
            ]),
            self::POPT => $byPrefix([
                'dashboard.summary.view', 'reports.opt.view_scope', 'reports.opt.create', 'reports.opt.update', 'reports.opt.export', 'reports.dpi.view_scope', 'reports.dpi.create', 'reports.dpi.update', 'reports.area.view_scope', 'reports.area.create', 'reports.area.update', 'reports.period.view', 'reports.period.export', 'requests.pesticide_request.view_own', 'requests.pesticide_request.create', 'settings.profile.',
            ]),
            self::PENYULUH => $byPrefix([
                'dashboard.summary.view', 'reports.opt.view_scope', 'reports.opt.create', 'reports.opt.update', 'reports.dpi.view_scope', 'reports.dpi.create', 'reports.dpi.update', 'reports.area.view_scope', 'reports.area.create', 'reports.area.update', 'reports.period.view', 'settings.profile.',
            ]),
            User::ROLE_PETUGAS => $byPrefix([
                'dashboard.summary.view', 'settings.profile.',
            ]),
        ];
    }
}
