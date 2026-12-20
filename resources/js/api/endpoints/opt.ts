import optArea from '@/routes/opt-area-recap';
import optReport from '@/routes/opt-report-recap';
import dpiReport from '@/routes/dpi-report-recap';
import seranganOpt from '@/routes/serangan-opt';
import periodReporting from '@/routes/period-reporting';

/** Endpoint pelaporan OPT, DPI, serangan, dan periode. */
export const optEndpoints = {
    area: {
        list: optArea.index,
        show: optArea.show,
        create: optArea.create,
        store: optArea.store,
        edit: optArea.edit,
        update: optArea.update,
        destroy: optArea.destroy,
        recap: optArea.recap,
        duplicateCheck: optArea.duplicateCheck,
        preview: optArea.preview,
        import: optArea.import,
        template: optArea.template,
        errorReport: optArea.errorReport,
        cancelImport: optArea.cancelImport,
        export: optArea.export,
    },
    report: {
        list: optReport.index,
        create: optReport.create,
        store: optReport.store,
        verify: optReport.verify,
        previousState: optReport.previousState,
        import: optReport.import,
        template: optReport.template,
        export: optReport.export,
    },
    dpi: {
        home: dpiReport.home,
        list: dpiReport.index,
        create: dpiReport.create,
        store: dpiReport.store,
        verify: dpiReport.verify,
        previousState: dpiReport.previousState,
        import: dpiReport.import,
        template: dpiReport.template,
        export: dpiReport.export,
    },
    serangan: {
        list: seranganOpt.index,
    },
    period: {
        list: periodReporting.index,
    },
} as const;
