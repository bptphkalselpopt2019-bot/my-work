import { describe, expect, it } from 'vite-plus/test';
import type { User } from '@/types';
import { getVisibleNavigationGroups } from './navigation';

const asUser = (role: 'admin' | 'petugas') => ({ role }) as User;

describe('getVisibleNavigationGroups', () => {
    it('menyembunyikan Master Data dari petugas meski modulnya diberikan', () => {
        const groups = getVisibleNavigationGroups(asUser('petugas'), [
            'master_data',
        ]);

        expect(groups.some((group) => group.label === 'Master Data')).toBe(
            false,
        );
    });

    it('tetap menampilkan Master Data untuk admin', () => {
        const groups = getVisibleNavigationGroups(asUser('admin'), []);

        expect(groups.some((group) => group.label === 'Master Data')).toBe(
            true,
        );
    });

    it('menandai Pelaporan DPI dan Serangan OPT sebagai belum tersedia', () => {
        const group = getVisibleNavigationGroups(asUser('admin'), []).find(
            (candidate) => candidate.label === 'OPT Reporting',
        );

        expect(
            group?.items
                .filter(
                    (item) =>
                        item.href === '/pelaporan-dpi' ||
                        item.href === '/serangan-opt',
                )
                .map((item) => ({
                    title: item.title,
                    status: item.status,
                    statusLabel: item.statusLabel,
                })),
        ).toEqual([
            {
                title: 'Pelaporan DPI',
                status: 'unavailable',
                statusLabel: 'Belum tersedia',
            },
            {
                title: 'Serangan OPT',
                status: 'unavailable',
                statusLabel: 'Belum tersedia',
            },
        ]);
        expect(
            group?.items.filter(
                (item) =>
                    item.status !== 'unavailable' &&
                    ['/pelaporan-dpi', '/serangan-opt'].includes(item.href),
            ),
        ).toEqual([]);
    });

    it('tetap menyediakan menu rekap yang aktif di grup OPT Reporting', () => {
        const group = getVisibleNavigationGroups(asUser('petugas'), [
            'reporting',
        ]).find((candidate) => candidate.label === 'OPT Reporting');
        const activeHrefs = group?.items
            .filter((item) => item.status !== 'unavailable')
            .map((item) => item.href);

        expect(activeHrefs).toContain('/rekapitulasi-opt');
        expect(activeHrefs).toContain('/laporan-periode');
        expect(activeHrefs).not.toContain('/pelaporan-dpi');
        expect(activeHrefs).not.toContain('/serangan-opt');
    });

    it('menyediakan sepuluh item aktif untuk sembilan resource generik', () => {
        const group = getVisibleNavigationGroups(asUser('admin'), []).find(
            (candidate) => candidate.label === 'Master Data',
        );

        expect(group?.items.map((item) => item.title)).toEqual([
            'Dashboard Master Data',
            'Wilayah Administrasi',
            'Pegawai dan Petugas',
            'Unit Kerja',
            'Komoditas Pertanian',
            'Jenis OPT',
            'Satuan Pengukuran',
            'Kategori dan Referensi',
            'Produk Pestisida',
            'Riwayat Perubahan',
        ]);
        expect(
            group?.items.filter((item) => item.status === 'unavailable'),
        ).toEqual([]);
        expect(
            group?.items
                .filter((item) => item.status === 'active')
                .map((item) => item.href),
        ).toEqual([
            '/master-data/regions',
            '/master-data/users',
            '/master-data/work-units',
            '/master-data/commodities',
            '/master-data/opt-targets',
            '/master-data/measurement-units',
            '/master-data/pesticide-categories',
            '/master-data/pesticides',
        ]);
        expect(group?.items.every((item) => item.adminOnly === true)).toBe(
            true,
        );
    });
});
