import type { RouteQueryOptions } from '@/wayfinder';
import { laboratoryEndpoints } from '../endpoints';
import type { InertiaRequestOptions } from '../types';
import { apiGet, apiMutate } from './shared';

/** Laboratorium ISO/IEC 17025:2017 (sampel, permohonan, parameter, rekaman). */
export const laboratoryService = {
    samples: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.samples.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.samples.show(id), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.samples.edit(id), options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(laboratoryEndpoints.samples.update(id), payload, options),
    },
    requests: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.requests.list(params), options),
        reviewQueue: (
            params?: RouteQueryOptions,
            options?: InertiaRequestOptions,
        ) => apiGet(laboratoryEndpoints.requests.reviewQueue(params), options),
        lhuPrintQueue: (
            params?: RouteQueryOptions,
            options?: InertiaRequestOptions,
        ) =>
            apiGet(laboratoryEndpoints.requests.lhuPrintQueue(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.requests.show(id), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.requests.create(undefined), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(laboratoryEndpoints.requests.store, payload, options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.requests.edit(id), options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.update(id),
                payload,
                options,
            ),
        submit: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                laboratoryEndpoints.requests.submit(id),
                undefined,
                options,
            ),
        review: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.review(id),
                payload,
                options,
            ),
        startTest: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                laboratoryEndpoints.requests.startTest(id),
                undefined,
                options,
            ),
        completeTest: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.completeTest(id),
                payload,
                options,
            ),
        handover: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.handover(id),
                payload,
                options,
            ),
        complete: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                laboratoryEndpoints.requests.complete(id),
                undefined,
                options,
            ),
        assignParameters: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.parameters.assign(id),
                payload,
                options,
            ),
        archive: (
            id: number,
            recordType: string,
            payload: Record<string, unknown> | FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.archives.store([id, recordType]),
                payload,
                {
                    forceFormData: payload instanceof FormData,
                    ...options,
                },
            ),
        signedForm: (
            id: number,
            formData: FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.requests.signedForm.store(id),
                formData,
                {
                    forceFormData: true,
                    ...options,
                },
            ),
        lhu: {
            prepare: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    laboratoryEndpoints.requests.lhu.prepare(id),
                    payload,
                    options,
                ),
            submitApproval: (id: number, options?: InertiaRequestOptions) =>
                apiMutate(
                    laboratoryEndpoints.requests.lhu.submitApproval(id),
                    undefined,
                    options,
                ),
            approve: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    laboratoryEndpoints.requests.lhu.approve(id),
                    payload,
                    options,
                ),
            amend: (
                id: number,
                payload: Record<string, unknown>,
                options?: InertiaRequestOptions,
            ) =>
                apiMutate(
                    laboratoryEndpoints.requests.lhu.amend(id),
                    payload,
                    options,
                ),
            /** Cetak/unduh menghasilkan HTML atau stream, bukan props Inertia. */
            printUrl: (id: number) =>
                laboratoryEndpoints.requests.lhu.print.url(id),
            downloadUrl: (id: number) =>
                laboratoryEndpoints.requests.lhu.download.url(id),
            draftPrintUrl: (id: number) =>
                laboratoryEndpoints.requests.lhu.draftPrint.url(id),
            receiptPrintUrl: (id: number) =>
                laboratoryEndpoints.requests.lhu.receiptPrint.url(id),
            combinedPrintUrl: (id: number) =>
                laboratoryEndpoints.requests.lhu.combinedPrint.url(id),
            amendmentDownloadUrl: (id: number, amendmentId: number) =>
                laboratoryEndpoints.requests.lhu.amendmentDownload.url([
                    id,
                    amendmentId,
                ]),
        },
    },
    parameters: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.parameters.list(params), options),
        create: (options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.parameters.create(undefined), options),
        edit: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.parameters.edit(id), options),
        store: (
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) => apiMutate(laboratoryEndpoints.parameters.store, payload, options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.parameters.update(id),
                payload,
                options,
            ),
        destroy: (id: number, options?: InertiaRequestOptions) =>
            apiMutate(
                laboratoryEndpoints.parameters.destroy(id),
                undefined,
                options,
            ),
    },
    records: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.records.list(params), options),
        verification: (
            params?: RouteQueryOptions,
            options?: InertiaRequestOptions,
        ) => apiGet(laboratoryEndpoints.records.verification(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.records.show(id), options),
        update: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(laboratoryEndpoints.records.update(id), payload, options),
        verify: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(laboratoryEndpoints.records.verify(id), payload, options),
        approve: (
            id: number,
            payload: Record<string, unknown>,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.records.approve(id),
                payload,
                options,
            ),
        archive: (
            id: number,
            formData: FormData,
            options?: InertiaRequestOptions,
        ) =>
            apiMutate(
                laboratoryEndpoints.records.archives.store(id),
                formData,
                {
                    forceFormData: true,
                    ...options,
                },
            ),
    },
    qualityControl: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.qualityControl.list(params), options),
        show: (id: number, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.qualityControl.show(id), options),
    },
    archives: {
        list: (params?: RouteQueryOptions, options?: InertiaRequestOptions) =>
            apiGet(laboratoryEndpoints.archives.list(params), options),
    },
} as const;
