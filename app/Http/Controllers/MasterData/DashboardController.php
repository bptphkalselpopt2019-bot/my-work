<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\ActiveIngredient;
use App\Models\AuditLog;
use App\Models\Commodity;
use App\Models\MeasurementUnit;
use App\Models\OptTarget;
use App\Models\Pesticide;
use App\Models\PesticideCategory;
use App\Models\Region;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const RECENT_DAYS = 7;

    private const ACTIVITY_LIMIT = 8;

    public function index(): Response
    {
        $cutoff = Carbon::now()->subDays(self::RECENT_DAYS);

        $resources = collect([
            $this->resourceStats('commodities', 'Komoditas Pertanian', Commodity::class, 'commodities.index', $cutoff),
            $this->resourceStats('opt-targets', 'Jenis OPT', OptTarget::class, 'opt-targets.index', $cutoff),
            $this->resourceStats('pesticides', 'Pestisida', Pesticide::class, 'pesticides.index', $cutoff),
            $this->resourceStats('pesticide-categories', 'Golongan Pestisida', PesticideCategory::class, 'categories.index', $cutoff),
            $this->resourceStats('active-ingredients', 'Bahan Aktif', ActiveIngredient::class, 'active-ingredients.index', $cutoff),
            $this->resourceStats('regions', 'Wilayah Administrasi', Region::class, 'regions.index', $cutoff),
            $this->resourceStats('users', 'Pengguna dan Petugas', User::class, 'users.index', $cutoff),
            $this->resourceStats('work-units', 'Unit Kerja', WorkUnit::class, 'master-data.resources.index', $cutoff, ['resource' => 'work-units']),
            $this->resourceStats('measurement-units', 'Satuan Pengukuran', MeasurementUnit::class, 'master-data.resources.index', $cutoff, ['resource' => 'measurement-units']),
        ]);

        $summary = [
            'total' => (int) $resources->sum('total'),
            'active' => (int) $resources->sum('active'),
            'inactive' => (int) $resources->sum('inactive'),
            'categories' => (int) ($resources->firstWhere('key', 'pesticide-categories')['total'] ?? 0),
            'new' => (int) $resources->sum('new'),
            'groups' => $resources->count(),
        ];

        return Inertia::render('master/index', [
            'masterStats' => [
                'summary' => $summary,
                'resources' => $resources->values()->all(),
                'recentActivity' => $this->recentActivity(),
                'recentDays' => self::RECENT_DAYS,
                'auditHref' => route('audit.index', ['search' => 'master_data.']),
            ],
        ]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, string>  $routeParams
     * @return array<string, mixed>
     */
    private function resourceStats(
        string $key,
        string $label,
        string $modelClass,
        string $routeName,
        Carbon $cutoff,
        array $routeParams = [],
    ): array {
        $stats = $modelClass::query()
            ->selectRaw(
                'COUNT(*) as total, '
                .'SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as active, '
                .'SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END) as inactive, '
                .'SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new',
                [true, false, $cutoff],
            )
            ->first();

        return [
            'key' => $key,
            'label' => $label,
            'url' => route($routeName, $routeParams),
            'total' => (int) $stats->total,
            'active' => (int) $stats->active,
            'inactive' => (int) $stats->inactive,
            'new' => (int) $stats->new,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function recentActivity(): array
    {
        $actions = [
            'master_data.%',
            'commodity.%',
            'opt.%',
            'category.%',
            'inventory_item.%',
            'active-ingredient.%',
            'region.%',
            'user.%',
        ];

        return AuditLog::query()
            ->with('user')
            ->where(function ($query) use ($actions): void {
                foreach ($actions as $action) {
                    $query->orWhere('action', 'like', $action);
                }
            })
            ->latest()
            ->limit(self::ACTIVITY_LIMIT)
            ->get(['id', 'user_id', 'action', 'description', 'model_type', 'model_id', 'created_at'])
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'actor' => isset($log->user->name) ? $log->user->name : 'Sistem',
                'action' => $log->action,
                'description' => $log->description,
                'model_type' => $log->model_type,
                'model_id' => $log->model_id,
                'created_at' => $log->created_at?->toISOString(),
            ])
            ->all();
    }
}
