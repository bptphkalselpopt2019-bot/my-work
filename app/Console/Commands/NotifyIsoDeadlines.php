<?php

namespace App\Console\Commands;

use App\Models\IsoInternalAudit;
use App\Models\IsoNonconformity;
use App\Support\Notify;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyIsoDeadlines extends Command
{
    protected $signature = 'iso:notify-deadlines';

    protected $description = 'Kirim pengingat tenggat audit internal dan ketidaksesuaian ISO 17025';

    public function handle(): int
    {
        $reminded = 0;
        IsoNonconformity::query()
            ->with('responsible.user')
            ->whereIn('status', IsoNonconformity::ACTIVE_STATUSES)
            ->whereDate('due_on', '<=', today()->addDays(7))
            ->where(fn ($query) => $query
                ->whereNull('last_deadline_notification_at')
                ->orWhere('last_deadline_notification_at', '<=', now()->subDays(7)))
            ->orderBy('due_on')
            ->each(function (IsoNonconformity $item) use (&$reminded) {
                DB::transaction(function () use ($item, &$reminded) {
                    $locked = IsoNonconformity::query()->lockForUpdate()->findOrFail($item->id);
                    if ($locked->last_deadline_notification_at?->gt(now()->subDays(7))) {
                        return;
                    }

                    $overdue = $locked->due_on->isBefore(today());
                    $title = $overdue ? 'Ketidaksesuaian melewati tenggat' : 'Tenggat ketidaksesuaian mendekat';
                    $message = $locked->number.' '.($overdue ? 'telah melewati tenggat' : 'memiliki tenggat pada').' '.$locked->due_on->format('d-m-Y').'.';
                    $link = route('iso-17025.nonconformities.show', $locked);
                    if ($item->responsible?->user?->is_active) {
                        Notify::send($item->responsible->user_id, $title, $message, $overdue ? 'error' : 'warning', $link);
                    } else {
                        Notify::admins($title, $message, $overdue ? 'error' : 'warning', $link);
                    }
                    $locked->update(['last_deadline_notification_at' => now()]);
                    $reminded++;
                });
            });

        IsoInternalAudit::query()
            ->with('auditor.user')
            ->where('status', 'terjadwal')
            ->whereDate('scheduled_on', '<=', today()->addDays(7))
            ->where(fn ($query) => $query
                ->whereNull('last_schedule_notification_at')
                ->orWhere('last_schedule_notification_at', '<=', now()->subDays(7)))
            ->orderBy('scheduled_on')
            ->each(function (IsoInternalAudit $audit) use (&$reminded) {
                DB::transaction(function () use ($audit, &$reminded) {
                    $locked = IsoInternalAudit::query()->lockForUpdate()->findOrFail($audit->id);
                    if ($locked->status !== 'terjadwal'
                        || $locked->last_schedule_notification_at?->gt(now()->subDays(7))) {
                        return;
                    }

                    $title = 'Pengingat jadwal audit internal';
                    $message = $locked->audit_code.' dijadwalkan pada '.$locked->scheduled_on->format('d-m-Y').'.';
                    $link = route('iso-17025.internal-audits.show', $locked);
                    if ($audit->auditor?->user?->is_active) {
                        Notify::send($audit->auditor->user_id, $title, $message, 'warning', $link);
                    } else {
                        Notify::admins($title, $message, 'warning', $link);
                    }
                    $locked->update(['last_schedule_notification_at' => now()]);
                    $reminded++;
                });
            });

        $this->info("Pengingat dikirim: {$reminded}.");

        return self::SUCCESS;
    }
}
