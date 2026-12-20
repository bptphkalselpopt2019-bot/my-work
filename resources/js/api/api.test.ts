import { describe, expect, it } from 'vite-plus/test';
import { apiConfig, resolveApiUrl } from './config';
import {
    clearApiCache,
    invalidateApiCache,
    readApiCache,
    writeApiCache,
} from './cache';
import {
    ApiError,
    codeFromStatus,
    normalizeJsonError,
    normalizeTransportError,
} from './errors';
import { isEmptyData, statusFromData } from './response';
import {
    laboratoryEndpoints,
    optEndpoints,
    verificationEndpoints,
} from './endpoints';
import { FILE_RULES, validateFiles } from './services/file.service';

describe('API configuration', () => {
    it('menggunakan timeout default yang valid', () => {
        expect(apiConfig.timeoutMs).toBeGreaterThan(0);
    });

    it('meneruskan path same-origin dan URL absolut', () => {
        expect(resolveApiUrl('/pendataan-opt/cek-duplikat')).toBe(
            '/pendataan-opt/cek-duplikat',
        );
        expect(resolveApiUrl('https://example.test/api')).toBe(
            'https://example.test/api',
        );
    });
});

describe('Error handling', () => {
    it('memetakan status HTTP ke kode stabil', () => {
        expect(codeFromStatus(419)).toBe('session_expired');
        expect(codeFromStatus(422)).toBe('validation');
        expect(codeFromStatus(403)).toBe('forbidden');
        expect(codeFromStatus(500)).toBe('server_error');
    });

    it('mengekstrak error bag dari respons JSON', () => {
        const error = normalizeJsonError({
            status: 422,
            body: {
                message: 'Validasi gagal',
                errors: { email: ['Wajib diisi.'] },
            },
        });

        expect(error).toBeInstanceOf(ApiError);
        expect(error.code).toBe('validation');
        expect(error.fields.email).toBe('Wajib diisi.');
        expect(error.message).toBe('Validasi gagal');
    });

    it('mengubah AbortError menjadi timeout/network error', () => {
        const error = normalizeTransportError({ name: 'AbortError' });
        expect(['timeout', 'network_error']).toContain(error.code);
    });
});

describe('Response handling', () => {
    it('mendeteksi data kosong pada array, objek, dan paginator', () => {
        expect(isEmptyData([])).toBe(true);
        expect(isEmptyData({})).toBe(true);
        expect(isEmptyData({ data: [], total: 0 })).toBe(true);
        expect(statusFromData([1])).toBe('success');
        expect(statusFromData([])).toBe('empty');
    });
});

describe('API cache', () => {
    it('menyimpan, membaca, dan membuang cache berdasarkan prefix', () => {
        clearApiCache();
        writeApiCache('opt.report:{}', { exists: true });
        writeApiCache('opt.area:{}', [1]);

        expect(readApiCache('opt.report:{}', 1000)).toEqual({ exists: true });
        invalidateApiCache('opt.report');
        expect(readApiCache('opt.report:{}', 1000)).toBeUndefined();
        expect(readApiCache('opt.area:{}', 1000)).toEqual([1]);
        clearApiCache();
    });
});

describe('File validation', () => {
    it('menolak format dan ukuran yang tidak sesuai aturan backend', () => {
        const invalidType = new File(['x'], 'x.exe', {
            type: 'application/x-msdownload',
        });
        const tooLarge = new File(
            [new Uint8Array(2 * 1024 * 1024 + 1)],
            'big.png',
            {
                type: 'image/png',
            },
        );
        const valid = new File(['x'], 'foto.png', { type: 'image/png' });

        const result = validateFiles(
            [invalidType, tooLarge, valid],
            FILE_RULES.image,
        );

        expect(result.valid).toEqual([valid]);
        expect(result.errors).toHaveLength(2);
    });

    it('membatasi jumlah lampiran dokumentasi kegiatan', () => {
        const files = Array.from(
            { length: 11 },
            (_, index) =>
                new File(['x'], `${index}.pdf`, { type: 'application/pdf' }),
        );

        const result = validateFiles(files, FILE_RULES.activityAttachment);
        expect(
            result.errors.some((error) => error.includes('Maksimal 10')),
        ).toBe(true);
    });
});

describe('Endpoint registry Tahap 8', () => {
    it('memetakan endpoint JSON yang benar-benar ada di backend', () => {
        expect(optEndpoints.area.duplicateCheck.url()).toBe(
            '/pendataan-opt/cek-duplikat',
        );
        expect(optEndpoints.report.previousState.url()).toBe(
            '/rekapitulasi-opt/keadaan-sebelumnya',
        );
        expect(optEndpoints.dpi.previousState.url()).toBe(
            '/rekapitulasi-dpi/keadaan-sebelumnya',
        );
    });

    it('menyediakan endpoint verifikasi dan cetak LHU dari helper Wayfinder', () => {
        expect(verificationEndpoints.approve.url(1)).toBe(
            '/verifikasi/1/setujui',
        );
        expect(verificationEndpoints.revision.url(1)).toBe(
            '/verifikasi/1/perbaikan',
        );
        expect(laboratoryEndpoints.requests.lhu.draftPrint.url(1)).toBe(
            '/iso-17025/permohonan-pengujian/1/lhu/draft/cetak',
        );
        expect(
            laboratoryEndpoints.requests.lhu.amendmentDownload.url([1, 2]),
        ).toBe(
            '/iso-17025/permohonan-pengujian/1/lhu/amandemen/2/unduh',
        );
    });
});
