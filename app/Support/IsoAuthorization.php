<?php

namespace App\Support;

use App\Models\IsoInternalAudit;
use App\Models\IsoInternalAuditChecklistItem;
use App\Models\IsoLhuAmendment;
use App\Models\IsoNonconformity;
use App\Models\IsoPersonnel;
use App\Models\IsoRecordArchive;
use App\Models\IsoTestParameter;
use App\Models\IsoTestRecord;
use App\Models\IsoTestRequest;
use App\Models\User;

/**
 * Per-object authorization for ISO audit / NCR / test-request file downloads
 * and print endpoints.
 *
 * Admin users keep the same bypass they have in EnsureIsoPersonnelPosition.
 * Every other actor must be an active ISO personnel record in a position that
 * is relevant to the object AND must be actually related to that object
 * (auditor, creator, responsible PIC, reviewer, analyst, LHU preparer, ...).
 * Access is denied by default.
 */
final class IsoAuthorization
{
    /** Positions with oversight of the quality system and audit programme. */
    public const QUALITY_POSITIONS = [
        'kepala_balai',
        'penanggung_jawab_mutu',
        'deputi_penanggung_jawab_mutu',
        'koordinator_mutu',
        'kepala_laboratorium',
    ];

    /** Positions that can own technical/analytical work products. */
    public const TECHNICAL_POSITIONS = [
        'penanggung_jawab_teknis',
        'koordinator_teknis',
        'analis',
        'quality_control',
    ];

    /** Positions that own LHU preparation, approval and handover records. */
    public const ADMINISTRATION_POSITIONS = [
        'penanggung_jawab_administrasi',
        'deputi_penanggung_jawab_administrasi',
        'koordinator_administrasi',
    ];

    /** Positions that receive and track customer samples/forms. */
    public const SERVICE_POSITIONS = [
        'pelayanan_konsumen',
    ];

    public static function canAccessAudit(?User $user, IsoInternalAudit $audit): bool
    {
        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS),
            fn (User $actor, IsoPersonnel $personnel) => self::isAuditRelated($actor, $personnel, $audit),
        );
    }

    public static function canAccessAuditItem(?User $user, IsoInternalAuditChecklistItem $item): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }

        $audit = $item->audit;
        if (! $audit instanceof IsoInternalAudit) {
            return false;
        }

        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS),
            function (User $actor, IsoPersonnel $personnel) use ($audit, $item) {
                if ($item->completed_by !== null && (int) $item->completed_by === $actor->id) {
                    return true;
                }

                return self::isAuditRelated($actor, $personnel, $audit);
            },
        );
    }

    public static function canAccessNonconformity(?User $user, IsoNonconformity $item): bool
    {
        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS),
            function (User $actor, IsoPersonnel $personnel) use ($item) {
                if ((int) $item->responsible_personnel_id === $personnel->id
                    || ($item->created_by !== null && (int) $item->created_by === $actor->id)
                    || ($item->verified_by !== null && (int) $item->verified_by === $actor->id)
                    || ($item->effectiveness_evaluated_by !== null && (int) $item->effectiveness_evaluated_by === $actor->id)) {
                    return true;
                }

                // The auditor who raised the source finding stays related to
                // the NCR generated from that finding.
                return $item->finding()
                    ->whereHas('audit', fn ($query) => $query->where('auditor_personnel_id', $personnel->id))
                    ->exists();
            },
        );
    }

    /**
     * Context: 'request' (labels/request form), 'signed_form', 'lhu' or
     * 'amendment'. Each context narrows the positions allowed to touch the
     * specific record; relatedness is always checked against this request.
     */
    public static function canAccessRequest(?User $user, IsoTestRequest $request, string $context): bool
    {
        $positions = match ($context) {
            'request', 'signed_form' => array_merge(
                self::QUALITY_POSITIONS,
                self::TECHNICAL_POSITIONS,
                self::ADMINISTRATION_POSITIONS,
                self::SERVICE_POSITIONS,
            ),
            'lhu', 'amendment' => array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS, self::ADMINISTRATION_POSITIONS),
            default => [],
        };

        // Unknown contexts are denied rather than falling back to a broad list.
        if ($positions === []) {
            return false;
        }

        return self::authorize(
            $user,
            $positions,
            fn (User $actor, IsoPersonnel $personnel) => self::isRequestRelated($actor, $personnel, $request),
        );
    }

    public static function canAccessAmendment(
        ?User $user,
        IsoTestRequest $request,
        IsoLhuAmendment $amendment,
    ): bool {
        if ((int) $amendment->iso_test_request_id !== $request->id) {
            return false;
        }

        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS, self::ADMINISTRATION_POSITIONS),
            function (User $actor, IsoPersonnel $personnel) use ($request, $amendment) {
                if ($amendment->created_by !== null && (int) $amendment->created_by === $actor->id) {
                    return true;
                }
                if ($amendment->approved_by_personnel_id !== null
                    && (int) $amendment->approved_by_personnel_id === $personnel->id) {
                    return true;
                }

                return self::isRequestRelated($actor, $personnel, $request);
            },
        );
    }

    /**
     * Archived request files (worksheets, LHU, receipts, signed forms and
     * handover proofs) are per-request records, so a matching position alone
     * is not enough. The actor must be related to that request, be the
     * uploader, or (for worksheets) be assigned to the linked test record.
     */
    public static function canAccessArchive(?User $user, IsoRecordArchive $archive): bool
    {
        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS, self::ADMINISTRATION_POSITIONS),
            function (User $actor, IsoPersonnel $personnel) use ($archive): bool {
                if ($archive->uploaded_by !== null && (int) $archive->uploaded_by === $actor->id) {
                    return true;
                }

                $request = $archive->testRequest;
                if (! $request instanceof IsoTestRequest) {
                    return false;
                }

                if ($archive->record_type === IsoRecordArchive::TYPE_WORKSHEET) {
                    $record = $archive->testRecord;
                    if (! $record instanceof IsoTestRecord) {
                        return false;
                    }

                    $recordPersonnelIds = collect([
                        $record->analyst_personnel_id,
                        $record->verified_by_personnel_id,
                        $record->approved_by_personnel_id,
                    ])->filter()->map(fn ($id) => (int) $id)->all();

                    if (in_array($personnel->id, $recordPersonnelIds, true)) {
                        return true;
                    }

                    // Reviewers work from the verification queue and are
                    // allowed to inspect worksheets awaiting verification,
                    // even when they are not named on the request itself.
                    if (in_array($record->status, [
                        IsoTestRecord::STATUS_RECORDED,
                        IsoTestRecord::STATUS_REVISION,
                    ], true)
                        && in_array($personnel->position, array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS), true)) {
                        return true;
                    }
                }

                return self::isRequestRelated($actor, $personnel, $request);
            },
        );
    }

    /**
     * Uploading a new archive version has no archive row to inspect yet, so
     * the ownership rules of canAccessArchive() are applied to the target
     * request (and test record for worksheets) instead. Reviewers may inspect
     * a pending worksheet but may not upload one on behalf of its analyst.
     */
    public static function canUploadArchive(
        ?User $user,
        IsoTestRequest $request,
        ?IsoTestRecord $record = null,
        ?string $recordType = null,
    ): bool {
        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS, self::ADMINISTRATION_POSITIONS),
            function (User $actor, IsoPersonnel $personnel) use ($request, $record, $recordType): bool {
                if ($record !== null) {
                    $recordPersonnelIds = collect([
                        $record->analyst_personnel_id,
                        $record->verified_by_personnel_id,
                        $record->approved_by_personnel_id,
                    ])->filter()->map(fn ($id) => (int) $id)->all();

                    if (in_array($personnel->id, $recordPersonnelIds, true)) {
                        return true;
                    }
                }

                // A previous uploader of the same object may add a new version.
                if (self::hasUploadedArchive($actor, $request, $record, $recordType)) {
                    return true;
                }

                return self::isRequestRelated($actor, $personnel, $request);
            },
        );
    }

    public static function canAccessTestParameter(?User $user, IsoTestParameter $parameter): bool
    {
        return self::authorize(
            $user,
            array_merge(self::QUALITY_POSITIONS, self::TECHNICAL_POSITIONS),
            fn (User $actor, IsoPersonnel $personnel) => (
                $parameter->default_analyst_personnel_id !== null
                && (int) $parameter->default_analyst_personnel_id === $personnel->id
            ) || $parameter->testRequests()
                ->wherePivot('analyst_personnel_id', $personnel->id)
                ->exists(),
        );
    }

    private static function isAuditRelated(User $actor, IsoPersonnel $personnel, IsoInternalAudit $audit): bool
    {
        if ((int) $audit->auditor_personnel_id === $personnel->id
            || ($audit->created_by !== null && (int) $audit->created_by === $actor->id)) {
            return true;
        }

        return $audit->assignmentLetter()
            ->where(function ($query) use ($actor, $personnel) {
                $query->where('issued_by', $actor->id)
                    ->orWhereHas('items', fn ($items) => $items->where('iso_personnel_id', $personnel->id));
            })
            ->exists();
    }

    private static function isRequestRelated(User $actor, IsoPersonnel $personnel, IsoTestRequest $request): bool
    {
        $personnelIds = collect([
            $request->received_by_personnel_id,
            $request->reviewer_personnel_id,
            $request->analyst_personnel_id,
            $request->lhu_prepared_by_personnel_id,
            $request->lhu_approved_by_personnel_id,
            $request->signed_form_by_personnel_id,
            $request->handover_by_personnel_id,
        ])->filter()->map(fn ($id) => (int) $id)->all();

        if (in_array($personnel->id, $personnelIds, true)) {
            return true;
        }
        if ($request->created_by !== null && (int) $request->created_by === $actor->id) {
            return true;
        }

        // Analysts assigned to individual parameters of this request.
        return $request->parameters()
            ->wherePivot('analyst_personnel_id', $personnel->id)
            ->exists();
    }

    private static function hasUploadedArchive(
        User $actor,
        IsoTestRequest $request,
        ?IsoTestRecord $record,
        ?string $recordType,
    ): bool {
        return IsoRecordArchive::query()
            ->where('iso_test_request_id', $request->id)
            ->where('uploaded_by', $actor->id)
            ->when($record !== null, fn ($query) => $query->where('iso_test_record_id', $record->id))
            ->when($record === null, fn ($query) => $query->whereNull('iso_test_record_id'))
            ->when($recordType !== null, fn ($query) => $query->where('record_type', $recordType))
            ->exists();
    }

    /**
     * @param  list<string>  $positions
     */
    private static function authorize(?User $user, array $positions, callable $related): bool
    {
        if (self::isAdmin($user)) {
            return true;
        }
        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        $personnelRecords = IsoPersonnel::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        foreach ($personnelRecords as $personnel) {
            if (in_array($personnel->position, $positions, true) && $related($user, $personnel)) {
                return true;
            }
        }

        return false;
    }

    private static function isAdmin(?User $user): bool
    {
        return $user instanceof User && $user->is_active && $user->isAdmin();
    }
}
