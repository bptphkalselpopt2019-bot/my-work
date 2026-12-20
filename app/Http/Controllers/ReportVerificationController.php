<?php

namespace App\Http\Controllers;

use App\Models\DpiReport;
use App\Models\OptAttackReport;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ReportVerificationController extends Controller
{
    public function verifyOpt(Request $request, OptAttackReport $report)
    {
        $this->verify($request, $report);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan OPT berhasil diverifikasi.']);

        return back();
    }

    public function verifyDpi(Request $request, DpiReport $report)
    {
        $this->verify($request, $report);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan DPI berhasil diverifikasi.']);

        return back();
    }

    private function verify(Request $request, OptAttackReport|DpiReport $report): void
    {
        $user = $request->user();
        $auth = app(\App\Support\Authorization\AuthorizationService::class);
        $permission = $report instanceof OptAttackReport ? 'reports.opt.verify' : 'reports.dpi.verify';
        abort_unless($auth->can($user, $permission), 403);
        abort_if((int) $report->reported_by === (int) $user->id, 403, 'Pemeriksa tidak dapat mengesahkan laporan miliknya sendiri.');
        $scope = app(\App\Support\Authorization\ScopeService::class);
        abort_unless($scope->canAccessRegionIds($user, $report->kabupaten_id, $report->kecamatan_id, $report->desa_id), 403);

        DB::transaction(function () use ($request, $report) {
            $lockedReport = $report->newQuery()->lockForUpdate()->findOrFail($report->id);

            if ($lockedReport->verification_status !== 'belum_diverifikasi') {
                throw ValidationException::withMessages([
                    'verification' => 'Laporan ini sudah diverifikasi atau tidak lagi menunggu pemeriksaan.',
                ]);
            }

            if ($this->hasUnverifiedPrevious($lockedReport)) {
                throw ValidationException::withMessages([
                    'verification' => 'Verifikasi harus dilakukan secara berurutan. Selesaikan pemeriksaan periode sebelumnya terlebih dahulu.',
                ]);
            }

            $lockedReport->forceFill([
                'verification_status' => 'terverifikasi',
                'validated_at' => now(),
                'verified_by' => $request->user()->id,
            ])->save();

            AuditLogger::log(
                'report.verified',
                'Memverifikasi laporan '.($lockedReport instanceof OptAttackReport ? 'OPT' : 'DPI').' #'.$lockedReport->id,
                $lockedReport,
                ['verification_status' => 'belum_diverifikasi'],
                ['verification_status' => 'terverifikasi', 'verified_by' => $request->user()->id],
            );
        });
    }

    private function hasUnverifiedPrevious(OptAttackReport|DpiReport $report): bool
    {
        $query = $report instanceof OptAttackReport
            ? OptAttackReport::query()
                ->where('desa_id', $report->desa_id)
                ->where('commodity_id', $report->commodity_id)
                ->where('opt_target_id', $report->opt_target_id)
                ->where('variety', $report->variety)
            : DpiReport::query()->where('event_code', $report->event_code);

        return $query
            ->where(function ($query) use ($report) {
                $query->where('year', '<', $report->year)
                    ->orWhere(function ($query) use ($report) {
                        $query->where('year', $report->year)
                            ->where('month', '<', $report->month);
                    })
                    ->orWhere(function ($query) use ($report) {
                        $query->where('year', $report->year)
                            ->where('month', $report->month)
                            ->where('period', '<', $report->period);
                    });
            })
            ->where('verification_status', '!=', 'terverifikasi')
            ->exists();
    }
}
