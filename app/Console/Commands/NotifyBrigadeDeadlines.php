<?php

namespace App\Console\Commands;

use App\Models\BrigadeAssetEvent;
use App\Models\BrigadeAssetLoan;
use App\Models\PesticideRequest;
use App\Support\Notify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use DateTimeInterface;

class NotifyBrigadeDeadlines extends Command
{
    protected $signature = 'brigade:notify-deadlines';

    protected $description = 'Kirim pengingat permohonan, peminjaman alat, dan jadwal pemeliharaan Brigade';

    private const REMINDER_INTERVAL_DAYS = 7;

    private const STALE_REQUEST_DAYS = 7;

    private const MAINTENANCE_REMINDER_DAYS = 14;

    public function handle(): int
    {
        $reminded = 0;
        $reminderCutoff = now()->subDays(self::REMINDER_INTERVAL_DAYS);

        PesticideRequest::query()
            ->whereIn('status', [
                PesticideRequest::STATUS_SUBMITTED,
                PesticideRequest::STATUS_VERIFYING,
                PesticideRequest::STATUS_APPROVED,
                PesticideRequest::STATUS_PREPARING,
                PesticideRequest::STATUS_PROCESSING,
            ])
            ->where('updated_at', '<=', now()->subDays(self::STALE_REQUEST_DAYS))
            ->where(fn ($query) => $query
                ->whereNull('last_processing_notification_at')
                ->orWhere('last_processing_notification_at', '<=', $reminderCutoff))
            ->orderBy('updated_at')
            ->each(function (PesticideRequest $request) use (&$reminded, $reminderCutoff) {
                DB::transaction(function () use ($request, &$reminded, $reminderCutoff) {
                    $locked = PesticideRequest::query()->lockForUpdate()->findOrFail($request->id);
                    if (! $this->requestNeedsReminder($locked, $reminderCutoff)) {
                        return;
                    }

                    $days = now()->diffInDays($locked->updated_at);
                    Notify::admins(
                        'Permohonan terlalu lama diproses',
                        'Permohonan '.$locked->number.' berstatus '.$locked->statusLabel()
                            .' dan belum diperbarui selama '.$days.' hari.',
                        'warning',
                        route('requests.show', $locked),
                    );
                    $locked->update(['last_processing_notification_at' => now()]);
                    $reminded++;
                });
            });

        BrigadeAssetLoan::query()
            ->whereIn('status', ['dipinjam', 'sebagian_dikembalikan'])
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', today())
            ->where(fn ($query) => $query
                ->whereNull('last_overdue_notification_at')
                ->orWhere('last_overdue_notification_at', '<=', $reminderCutoff))
            ->orderBy('due_on')
            ->each(function (BrigadeAssetLoan $loan) use (&$reminded, $reminderCutoff) {
                DB::transaction(function () use ($loan, &$reminded, $reminderCutoff) {
                    $locked = BrigadeAssetLoan::query()->lockForUpdate()->findOrFail($loan->id);
                    if (! $this->loanNeedsReminder($locked, $reminderCutoff)) {
                        return;
                    }

                    $locked->load(['asset:id,name', 'creator:id,is_active']);
                    $message = $locked->borrower_name.' belum mengembalikan '.$locked->asset?->name
                        .' sesuai tenggat '.$locked->due_on?->format('d-m-Y').'.';
                    $link = route('brigade.assets.show', $locked->brigade_asset_id);
                    if ($locked->creator?->is_active) {
                        Notify::send($locked->creator->id, 'Peminjaman alat terlambat', $message, 'error', $link);
                    } else {
                        Notify::admins('Peminjaman alat terlambat', $message, 'error', $link);
                    }
                    $locked->update(['last_overdue_notification_at' => now()]);
                    $reminded++;
                });
            });

        BrigadeAssetEvent::query()
            ->where('event_type', 'pemeliharaan')
            ->where('status', 'selesai')
            ->whereNotNull('next_due_on')
            ->whereDate('next_due_on', '<=', today()->addDays(self::MAINTENANCE_REMINDER_DAYS))
            ->where(fn ($query) => $query
                ->whereNull('last_maintenance_notification_at')
                ->orWhere('last_maintenance_notification_at', '<=', $reminderCutoff))
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('brigade_asset_events as newer')
                    ->whereColumn('newer.brigade_asset_id', 'brigade_asset_events.brigade_asset_id')
                    ->where('newer.event_type', 'pemeliharaan')
                    ->where('newer.status', 'selesai')
                    ->where(function ($unitQuery) {
                        $unitQuery
                            ->whereColumn(
                                'newer.brigade_asset_unit_id',
                                'brigade_asset_events.brigade_asset_unit_id',
                            )
                            ->orWhere(function ($bothUntracked) {
                                $bothUntracked
                                    ->whereNull('newer.brigade_asset_unit_id')
                                    ->whereNull('brigade_asset_events.brigade_asset_unit_id');
                            });
                    })
                    ->where(function ($builder) {
                        $builder->whereColumn('newer.performed_on', '>', 'brigade_asset_events.performed_on')
                            ->orWhere(function ($sameDay) {
                                $sameDay->whereColumn('newer.performed_on', 'brigade_asset_events.performed_on')
                                    ->whereColumn('newer.id', '>', 'brigade_asset_events.id');
                            });
                    });
            })
            ->orderBy('next_due_on')
            ->each(function (BrigadeAssetEvent $event) use (&$reminded, $reminderCutoff) {
                DB::transaction(function () use ($event, &$reminded, $reminderCutoff) {
                    $locked = BrigadeAssetEvent::query()->lockForUpdate()->findOrFail($event->id);
                    if (! $this->maintenanceNeedsReminder($locked, $reminderCutoff)) {
                        return;
                    }

                    $locked->load(['asset:id,name', 'unit:id,unit_code']);
                    $overdue = $locked->next_due_on?->isBefore(today());
                    Notify::admins(
                        $overdue ? 'Pemeliharaan aset terlambat' : 'Jadwal pemeliharaan aset mendekat',
                        'Jadwal pemeliharaan '.$locked->asset?->name
                            .($locked->unit ? ' ('.$locked->unit->unit_code.')' : '')
                            .' jatuh pada '
                            .$locked->next_due_on?->format('d-m-Y').'.',
                        $overdue ? 'error' : 'warning',
                        route('brigade.assets.show', array_filter([
                            'asset' => $locked->brigade_asset_id,
                            'unit_id' => $locked->brigade_asset_unit_id,
                        ], fn ($value) => $value !== null)),
                    );
                    $locked->update(['last_maintenance_notification_at' => now()]);
                    $reminded++;
                });
            });

        $this->info("Pengingat operasional Brigade dikirim: {$reminded}.");

        return self::SUCCESS;
    }

    private function requestNeedsReminder(PesticideRequest $request, DateTimeInterface $reminderCutoff): bool
    {
        return in_array($request->status, [
            PesticideRequest::STATUS_SUBMITTED,
            PesticideRequest::STATUS_VERIFYING,
            PesticideRequest::STATUS_APPROVED,
            PesticideRequest::STATUS_PREPARING,
            PesticideRequest::STATUS_PROCESSING,
        ], true)
            && $request->updated_at?->lte(now()->subDays(self::STALE_REQUEST_DAYS))
            && (! $request->last_processing_notification_at || $request->last_processing_notification_at->lte($reminderCutoff));
    }

    private function loanNeedsReminder(BrigadeAssetLoan $loan, DateTimeInterface $reminderCutoff): bool
    {
        return in_array($loan->status, ['dipinjam', 'sebagian_dikembalikan'], true)
            && $loan->due_on?->isBefore(today())
            && (! $loan->last_overdue_notification_at || $loan->last_overdue_notification_at->lte($reminderCutoff));
    }

    private function maintenanceNeedsReminder(BrigadeAssetEvent $event, DateTimeInterface $reminderCutoff): bool
    {
        return $event->event_type === 'pemeliharaan'
            && $event->status === 'selesai'
            && $event->next_due_on?->lte(today()->addDays(self::MAINTENANCE_REMINDER_DAYS))
            && (! $event->last_maintenance_notification_at || $event->last_maintenance_notification_at->lte($reminderCutoff));
    }
}
