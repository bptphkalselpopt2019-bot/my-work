import reports from '@/routes/reports';
import audit from '@/routes/audit';
import assistant from '@/routes/assistant';
import stock from '@/routes/stock';
import stockRequests from '@/routes/stock-requests';
import procurements from '@/routes/procurements';
import distributions from '@/routes/distributions';

/** Endpoint pelaporan umum, audit, asisten, dan logistik terkait. */
export const reportingEndpoints = {
    reports: {
        list: reports.index,
        export: reports.export,
        print: reports.print,
    },
    audit: {
        list: audit.index,
    },
    assistant: {
        list: assistant.index,
        store: assistant.store,
        destroy: assistant.destroy,
    },
    stock: {
        list: stock.index,
        card: stock.card,
    },
    stockRequests: {
        list: stockRequests.index,
        store: stockRequests.store,
        show: stockRequests.show,
        update: stockRequests.update,
        status: stockRequests.status,
        print: stockRequests.print,
        destroy: stockRequests.destroy,
    },
    procurements: {
        list: procurements.index,
        store: procurements.store,
        show: procurements.show,
        document: procurements.document,
    },
    distributions: {
        list: distributions.index,
        show: distributions.show,
        store: distributions.store,
    },
} as const;
