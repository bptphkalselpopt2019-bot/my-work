import { describe, expect, it } from 'vite-plus/test';
import { masterDataResources, parentLevel } from './master-data';

describe('masterDataResources', () => {
    it('memetakan seluruh resource generik termasuk paritas dan master unit', () => {
        expect(Object.keys(masterDataResources)).toEqual([
            'pesticide-categories',
            'active-ingredients',
            'regions',
            'users',
            'commodities',
            'opt-targets',
            'pesticides',
            'work-units',
            'measurement-units',
        ]);

        for (const config of Object.values(masterDataResources)) {
            expect(config.modelType).toMatch(/^App\\Models\\/);
            expect(config.filters).toContain('search');
            expect(config.filters).toContain('status');
        }
    });

    it('menyediakan kolom kode/nama, status, dan aksi', () => {
        for (const config of Object.values(masterDataResources)) {
            const keys = config.columns.map((column) => column.key);
            const fieldNames = config.fields.map((field) => field.name);

            expect(keys).toContain('is_active');
            expect(keys).toContain('actions');
            expect(
                fieldNames.includes('name') ||
                    fieldNames.includes('trade_name'),
            ).toBe(true);
        }
    });

    it('menentukan induk wilayah yang valid', () => {
        expect(parentLevel('provinsi')).toBeUndefined();
        expect(parentLevel('kabupaten')).toBe('provinsi');
        expect(parentLevel('kecamatan')).toBe('kabupaten');
        expect(parentLevel('desa')).toBe('kecamatan');
    });
});
