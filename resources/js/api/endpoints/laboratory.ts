import samples from '@/routes/iso-17025/samples';
import requests from '@/routes/iso-17025/test-requests';
import requestArchives from '@/routes/iso-17025/test-requests/archives';
import requestParameters from '@/routes/iso-17025/test-requests/parameters';
import signedForm from '@/routes/iso-17025/test-requests/signed-form';
import lhu from '@/routes/iso-17025/test-requests/lhu';
import lhuDraft from '@/routes/iso-17025/test-requests/lhu/draft';
import lhuReceipt from '@/routes/iso-17025/test-requests/lhu/receipt';
import lhuCombined from '@/routes/iso-17025/test-requests/lhu/combined';
import lhuAmendment from '@/routes/iso-17025/test-requests/lhu/amendment';
import parameters from '@/routes/iso-17025/test-parameters';
import records from '@/routes/iso-17025/test-records';
import recordArchives from '@/routes/iso-17025/test-records/archives';
import qualityControl from '@/routes/iso-17025/quality-control';
import archives from '@/routes/iso-17025/record-archives';

/** Endpoint laboratorium ISO/IEC 17025:2017 yang sudah terdaftar. */
export const laboratoryEndpoints = {
    samples: {
        list: samples.index,
        show: samples.show,
        edit: samples.edit,
        update: samples.update,
    },
    requests: {
        list: requests.index,
        reviewQueue: requests.reviewQueue,
        lhuPrintQueue: requests.lhuPrintQueue,
        show: requests.show,
        create: requests.create,
        store: requests.store,
        edit: requests.edit,
        update: requests.update,
        submit: requests.submit,
        review: requests.review,
        startTest: requests.startTest,
        completeTest: requests.completeTest,
        handover: requests.handover,
        complete: requests.complete,
        parameters: {
            assign: requestParameters.assign,
        },
        archives: {
            store: requestArchives.store,
        },
        signedForm: {
            store: signedForm.store,
            download: signedForm.download,
        },
        lhu: {
            prepare: lhu.prepare,
            submitApproval: lhu.submitApproval,
            approve: lhu.approve,
            amend: lhu.amend,
            print: lhu.print,
            download: lhu.download,
            draftPrint: lhuDraft.print,
            receiptPrint: lhuReceipt.print,
            combinedPrint: lhuCombined.print,
            amendmentDownload: lhuAmendment.download,
        },
    },
    parameters: {
        list: parameters.index,
        create: parameters.create,
        edit: parameters.edit,
        store: parameters.store,
        update: parameters.update,
        destroy: parameters.destroy,
        workForm: parameters.workForm,
    },
    records: {
        list: records.index,
        verification: records.verification,
        show: records.show,
        update: records.update,
        verify: records.verify,
        approve: records.approve,
        archives: {
            store: recordArchives.store,
        },
    },
    qualityControl: {
        list: qualityControl.index,
        show: qualityControl.show,
    },
    archives: {
        list: archives.index,
        download: archives.download,
        preview: archives.preview,
    },
} as const;
