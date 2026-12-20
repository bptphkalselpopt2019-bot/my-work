import { isoService } from './iso.service';

/**
 * Pengelolaan dokumen (ISO/internal/external).
 *
 * Ini adalah facade modul: implementasinya memakai endpoint dokumen ISO yang
 * sudah terverifikasi agar tidak ada duplikasi endpoint.
 */
export const documentService = {
    list: isoService.documents.list,
    store: isoService.documents.store,
    update: isoService.documents.update,
    archive: isoService.documents.archive,
    external: isoService.externalDocuments,
    management: isoService.documentManagement,
} as const;
