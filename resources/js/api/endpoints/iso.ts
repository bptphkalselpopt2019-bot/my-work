import documents from '@/routes/iso-17025/documents';
import externalDocuments from '@/routes/iso-17025/external-documents';
import documentManagement from '@/routes/iso-17025/document-management';
import internalAudits from '@/routes/iso-17025/internal-audits';
import nonconformities from '@/routes/iso-17025/nonconformities';
import equipment from '@/routes/iso-17025/equipment';
import equipmentAssessments from '@/routes/iso-17025/equipment-assessments';
import personnel from '@/routes/iso-17025/personnel';
import testCatalog from '@/routes/iso-17025/test-catalog';

/** Endpoint pengelolaan dokumen dan sistem mutu ISO/IEC 17025:2017. */
export const isoEndpoints = {
    documents: {
        list: documents.index,
        store: documents.store,
        update: documents.update,
        archive: documents.archive,
        download: documents.download,
    },
    externalDocuments: {
        list: externalDocuments.index,
        store: externalDocuments.store,
        update: externalDocuments.update,
        archive: externalDocuments.archive,
        download: externalDocuments.download,
    },
    documentManagement: {
        list: documentManagement.index,
    },
    internalAudits: {
        list: internalAudits.index,
        show: internalAudits.show,
        store: internalAudits.store,
        start: internalAudits.start,
        complete: internalAudits.complete,
        report: internalAudits.report,
        plan: internalAudits.plan,
        assignment: internalAudits.assignment,
        checklistEvidence: internalAudits.checklistEvidence,
    },
    nonconformities: {
        list: nonconformities.index,
        show: nonconformities.show,
        store: nonconformities.store,
        evidence: nonconformities.evidence,
        correctionEvidence: nonconformities.correctionEvidence,
        correctiveEvidence: nonconformities.correctiveEvidence,
        print: nonconformities.print,
        submit: nonconformities.submit,
        verify: nonconformities.verify,
        effectiveness: nonconformities.effectiveness,
    },
    equipment: {
        list: equipment.index,
        show: equipment.show,
        store: equipment.store,
        update: equipment.update,
        assessments: {
            list: equipmentAssessments.index,
            store: equipmentAssessments.store,
            certificate: equipmentAssessments.certificate,
        },
    },
    personnel: {
        list: personnel.index,
        show: personnel.show,
        store: personnel.store,
        update: personnel.update,
    },
    testCatalog: {
        list: testCatalog.index,
    },
} as const;
