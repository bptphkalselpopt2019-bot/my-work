import assets from '@/routes/brigade/assets';
import maintenance from '@/routes/brigade/assets/maintenance';
import reports from '@/routes/brigade/reports';
import services from '@/routes/brigade-services';
import assistance from '@/routes/assistance';
import bast from '@/routes/bast';

/** Endpoint Brigade, inventaris, layanan, bantuan, dan BAST. */
export const brigadeEndpoints = {
    assets: {
        list: assets.index,
        show: assets.show,
        store: assets.store,
        update: assets.update,
        borrow: assets.borrow,
        return: assets.return,
        damage: assets.damage,
        maintenance: {
            start: maintenance.start,
            complete: maintenance.complete,
        },
    },
    reports: {
        list: reports.index,
        export: reports.export,
        print: reports.print,
    },
    services: {
        list: services.index,
    },
    assistance: {
        list: assistance.index,
        show: assistance.show,
    },
    bast: {
        list: bast.index,
        show: bast.show,
        verify: bast.verify,
        revision: bast.revision,
        print: bast.print,
        upload: bast.upload,
        download: bast.download,
    },
} as const;
