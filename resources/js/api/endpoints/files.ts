import commodities from '@/routes/commodities';
import pesticides from '@/routes/pesticides';
import documents from '@/routes/iso-17025/documents';
import externalDocuments from '@/routes/iso-17025/external-documents';
import recordArchives from '@/routes/iso-17025/record-archives';
import parameters from '@/routes/iso-17025/test-parameters';
import signedForm from '@/routes/iso-17025/test-requests/signed-form';
import lhu from '@/routes/iso-17025/test-requests/lhu';
import bast from '@/routes/bast';
import requests from '@/routes/requests';
import procurements from '@/routes/procurements';

/**
 * Endpoint file handling nyata.
 *
 * Upload dilaksanakan lewat endpoint store/verifikasi modul terkait dengan
 * `FormData`; download/preview memakai endpoint di bawah. Tidak ada endpoint
 * upload generik di aplikasi ini.
 */
export const fileEndpoints = {
    images: {
        commodity: commodities.photo,
        pesticide: pesticides.photo,
    },
    documents: {
        download: documents.download,
        externalDownload: externalDocuments.download,
        recordArchiveDownload: recordArchives.download,
        recordArchivePreview: recordArchives.preview,
        workForm: parameters.workForm,
        signedForm: signedForm.download,
        lhu: lhu.download,
        bast: bast.download,
        request: requests.document,
        procurement: procurements.document,
    },
} as const;
