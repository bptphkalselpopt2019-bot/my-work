<?php

namespace App\Http\Controllers;

use App\Models\DpiReport;
use App\Models\OptAttackReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PeriodReportingController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'period' => ['nullable', 'in:I,II'],
        ]);
        $user = $request->user();
        $opt = OptAttackReport::query()
            ->selectRaw("'OPT' as source, year, month, period, COUNT(*) as total, SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as pending", [OptAttackReport::VERIFICATION_PENDING])
            ->when(
                ! $user->isAdmin() && ! $user->canVerifyReports(),
                fn (Builder $query) => $query->where('reported_by', $user->id),
            )
            ->when($filters['year'] ?? null, fn (Builder $query, $year) => $query->where('year', $year))
            ->when($filters['month'] ?? null, fn (Builder $query, $month) => $query->where('month', $month))
            ->when($filters['period'] ?? null, fn (Builder $query, $period) => $query->where('period', $period))
            ->groupBy('year', 'month', 'period');
        $dpi = DpiReport::query()
            ->selectRaw("'DPI' as source, year, month, period, COUNT(*) as total, SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as pending", [DpiReport::VERIFICATION_PENDING])
            ->when(
                ! $user->isAdmin() && ! $user->canVerifyReports(),
                fn (Builder $query) => $query->where('reported_by', $user->id),
            )
            ->when($filters['year'] ?? null, fn (Builder $query, $year) => $query->where('year', $year))
            ->when($filters['month'] ?? null, fn (Builder $query, $month) => $query->where('month', $month))
            ->when($filters['period'] ?? null, fn (Builder $query, $period) => $query->where('period', $period))
            ->groupBy('year', 'month', 'period');

        $periods = DB::query()
            ->fromSub($opt->unionAll($dpi), 'report_totals')
            ->select('year', 'month', 'period')
            ->selectRaw("SUM(CASE WHEN source = 'OPT' THEN total ELSE 0 END) as opt_total")
            ->selectRaw("SUM(CASE WHEN source = 'DPI' THEN total ELSE 0 END) as dpi_total")
            ->selectRaw('SUM(pending) as pending_total')
            ->groupBy('year', 'month', 'period')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByRaw("CASE period WHEN 'II' THEN 2 ELSE 1 END DESC")
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($period) => [
                'year' => (int) $period->year,
                'month' => (int) $period->month,
                'monthLabel' => self::MONTHS[(int) $period->month],
                'period' => $period->period,
                'optTotal' => (int) $period->opt_total,
                'dpiTotal' => (int) $period->dpi_total,
                'pendingTotal' => (int) $period->pending_total,
            ]);

        return Inertia::render('period-reporting/index', [
            'periods' => $periods,
            'filters' => [
                'year' => $filters['year'] ?? '',
                'month' => $filters['month'] ?? '',
                'period' => $filters['period'] ?? '',
            ],
        ]);
    }
}
