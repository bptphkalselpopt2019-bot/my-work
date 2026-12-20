<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use App\Models\OptTarget;
use App\Models\PestisidaOpt;
use App\Models\Pesticide;
use App\Services\StockLedger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReferenceController extends Controller
{
    public function index(Request $request): Response
    {
        $selectedCommodityId = $request->integer('commodity_id') ?: null;
        $selectedOptTargetId = $request->integer('opt_target_id') ?: null;

        $commodities = Commodity::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'group_name']);

        $selectedCommodity = $selectedCommodityId
            ? Commodity::find($selectedCommodityId)
            : null;

        $optTargets = collect([]);
        $verifiedPesticides = collect([]);

        if ($selectedCommodity) {
            $optTargets = OptTarget::active()
                ->whereHas('commodityLinks', fn ($query) => $query->where('commodity_id', $selectedCommodity->id))
                ->withCount([
                    'pesticideRelations as verified_products_count' => fn ($query) => $query
                        ->where('commodity_id', $selectedCommodity->id)
                        ->where('verification_status', 'terverifikasi')
                        ->whereHas('pesticide', fn ($pesticide) => $pesticide->recommendable()),
                ])
                ->orderBy('type')
                ->orderBy('name')
                ->get(['id', 'name', 'type', 'code', 'symptoms', 'plant_parts']);

            if ($selectedOptTargetId && ! $optTargets->contains('id', $selectedOptTargetId)) {
                $selectedOptTargetId = null;
            }

            $verifiedPesticides = PestisidaOpt::query()
                ->where('commodity_id', $selectedCommodity->id)
                ->when($selectedOptTargetId, fn ($query, $id) => $query->where('opt_target_id', $id))
                ->where('verification_status', 'terverifikasi')
                ->whereHas('pesticide', fn ($query) => $query->recommendable())
                ->with([
                    'pesticide' => fn ($query) => $query
                        ->with(['category', 'ingredientLinks', 'activeIngredients'])
                        ->withCount('optRelations'),
                    'optTarget',
                    'commodity',
                    'verifier:id,name',
                ])
                ->orderBy('opt_target_id')
                ->orderBy('created_at')
                ->get();
        }

        $stockSums = [];

        if ($verifiedPesticides->isNotEmpty()) {
            $stockSums = StockLedger::pesticideBalances($verifiedPesticides->pluck('pesticide_id')->unique()->all());

            $verifiedPesticides->each(function (PestisidaOpt $relation) use ($stockSums) {
                $relation->pesticide?->setAttribute(
                    'stock_sum',
                    $stockSums[$relation->pesticide_id] ?? 0,
                );
            });
        }

        return Inertia::render('master/reference/index', [
            'commodities' => $commodities,
            'selectedCommodity' => $selectedCommodity,
            'optTargets' => $optTargets,
            'verifiedPesticides' => $verifiedPesticides,
            'filters' => [
                'commodity_id' => $selectedCommodityId,
                'opt_target_id' => $selectedOptTargetId,
            ],
        ]);
    }
}
