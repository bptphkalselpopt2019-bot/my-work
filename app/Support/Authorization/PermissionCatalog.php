<?php

namespace App\Support\Authorization;

final class PermissionCatalog
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $permissions = [];

        $add = function (string $module, string $resource, array $actions, bool $sensitive = false) use (&$permissions): void {
            foreach ($actions as $action => $name) {
                $slug = "{$module}.{$resource}.{$action}";
                $permissions[] = [
                    'slug' => $slug,
                    'name' => $name,
                    'module' => $module,
                    'resource' => $resource,
                    'action' => $action,
                    'description' => null,
                    'is_system' => true,
                    'is_sensitive' => $sensitive,
                    'is_active' => true,
                ];
            }
        };

        // Dashboard
        $add('dashboard', 'summary', [
            'view' => 'Lihat dashboard',
            'view_admin' => 'Lihat dashboard admin',
            'view_brigade' => 'Lihat dashboard brigade',
        ]);

        // Users / RBAC administration
        $add('users', 'account', [
            'view' => 'Lihat pengguna',
            'create' => 'Buat pengguna',
            'update' => 'Ubah pengguna',
            'delete' => 'Hapus pengguna',
            'activate' => 'Aktifkan/nonaktifkan pengguna',
            'reset_password' => 'Reset password pengguna',
        ], true);
        $add('users', 'assignment', [
            'assign_role' => 'Tetapkan role pengguna',
            'assign_scope' => 'Tetapkan scope wilayah pengguna',
            'assign_org' => 'Tetapkan unit kerja pengguna',
            'view_audit' => 'Lihat audit otorisasi pengguna',
        ], true);

        $add('roles', 'catalog', [
            'view' => 'Lihat role',
            'create' => 'Buat role',
            'update' => 'Ubah role',
            'delete' => 'Hapus role',
            'assign_permission' => 'Tetapkan permission role',
        ], true);

        $add('permissions', 'catalog', [
            'view' => 'Lihat permission',
        ], true);

        $add('audit', 'log', [
            'view' => 'Lihat audit log',
            'export' => 'Ekspor audit log',
            'view_sensitive' => 'Lihat audit sensitif',
        ], true);

        // Master data
        foreach ([
            'regions' => 'Wilayah',
            'work_units' => 'Unit kerja',
            'commodities' => 'Komoditas',
            'opt_targets' => 'OPT sasaran',
            'pesticides' => 'Pestisida',
            'pesticide_categories' => 'Golongan pestisida',
            'active_ingredients' => 'Bahan aktif',
            'measurement_units' => 'Satuan pengukuran',
        ] as $resource => $label) {
            $add('master', $resource, [
                'view' => "Lihat master {$label}",
                'create' => "Buat master {$label}",
                'update' => "Ubah master {$label}",
                'delete' => "Hapus master {$label}",
            ], in_array($resource, ['regions', 'work_units'], true));
        }

        // Brigade requests / verification / BAST / distribution / assets
        $add('requests', 'pesticide_request', [
            'view_own' => 'Lihat permohonan sendiri',
            'view_scope' => 'Lihat permohonan sesuai scope',
            'view_all' => 'Lihat semua permohonan',
            'create' => 'Buat permohonan',
            'update' => 'Ubah permohonan',
            'submit' => 'Ajukan permohonan',
            'cancel' => 'Batalkan permohonan',
            'print' => 'Cetak permohonan',
        ]);
        $add('verification', 'workflow', [
            'view' => 'Lihat verifikasi',
            'begin' => 'Mulai verifikasi',
            'approve' => 'Setujui verifikasi',
            'reject' => 'Tolak verifikasi',
            'revision' => 'Minta revisi',
            'prepare' => 'Siapkan distribusi',
        ], true);
        $add('bast', 'document', [
            'view' => 'Lihat BAST',
            'upload' => 'Unggah BAST',
            'verify' => 'Verifikasi BAST',
            'revision' => 'Minta revisi BAST',
        ], true);
        $add('distributions', 'record', [
            'view' => 'Lihat distribusi',
            'create' => 'Buat distribusi',
            'issue' => 'Serahkan distribusi',
        ]);

        $add('assets', 'brigade', [
            'view_scope' => 'Lihat aset sesuai scope',
            'view_all' => 'Lihat semua aset',
            'create' => 'Buat aset',
            'update' => 'Ubah aset',
            'loan' => 'Pinjamkan aset',
            'return' => 'Kembalikan aset',
            'maintenance' => 'Kelola maintenance aset',
        ]);

        // Reporting
        $add('reports', 'opt', [
            'view_scope' => 'Lihat laporan OPT sesuai scope',
            'view_all' => 'Lihat semua laporan OPT',
            'create' => 'Buat laporan OPT',
            'update' => 'Ubah laporan OPT',
            'verify' => 'Verifikasi laporan OPT',
            'export' => 'Ekspor laporan OPT',
        ], true);
        $add('reports', 'dpi', [
            'view_scope' => 'Lihat laporan DPI sesuai scope',
            'view_all' => 'Lihat semua laporan DPI',
            'create' => 'Buat laporan DPI',
            'update' => 'Ubah laporan DPI',
            'verify' => 'Verifikasi laporan DPI',
            'export' => 'Ekspor laporan DPI',
        ], true);
        $add('reports', 'area', [
            'view_scope' => 'Lihat rekap luas sesuai scope',
            'view_all' => 'Lihat semua rekap luas',
            'create' => 'Buat rekap luas',
            'update' => 'Ubah rekap luas',
            'export' => 'Ekspor rekap luas',
        ]);
        $add('reports', 'period', [
            'view' => 'Lihat laporan periode',
            'export' => 'Ekspor laporan periode',
        ]);

        // Stock / procurement
        $add('stock', 'ledger', [
            'view' => 'Lihat stok',
            'adjust' => 'Sesuaikan stok',
        ], true);
        $add('procurements', 'record', [
            'view' => 'Lihat pengadaan',
            'create' => 'Buat pengadaan',
            'approve' => 'Setujui pengadaan',
            'receive' => 'Terima pengadaan',
        ], true);

        // ISO - coarse permissions; domain position rules still apply
        $add('iso', 'management', [
            'view' => 'Lihat modul ISO',
            'manage_documents' => 'Kelola dokumen ISO',
            'manage_personnel' => 'Kelola personel ISO',
            'manage_equipment' => 'Kelola peralatan ISO',
            'manage_audits' => 'Kelola audit ISO',
            'manage_nonconformities' => 'Kelola ketidaksesuaian ISO',
        ]);
        $add('iso', 'lab', [
            'view_requests' => 'Lihat permintaan uji ISO',
            'create_requests' => 'Buat permintaan uji ISO',
            'review_requests' => 'Review permintaan uji ISO',
            'assign_requests' => 'Tetapkan analis permintaan uji',
            'execute_tests' => 'Laksanakan pengujian ISO',
            'verify_results' => 'Verifikasi hasil uji ISO',
            'approve_lhu' => 'Setujui LHU',
            'archive_records' => 'Arsipkan rekaman ISO',
        ], true);

        // Settings
        $add('settings', 'profile', ['manage' => 'Kelola profil sendiri']);
        $add('settings', 'system', ['manage' => 'Kelola pengaturan sistem'], true);

        return $permissions;
    }
}
