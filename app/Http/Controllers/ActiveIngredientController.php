<?php

namespace App\Http\Controllers;

use App\Models\ActiveIngredient;
use App\Support\AuditLogger;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ActiveIngredientController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'chemical_group', 'status']);

        $ingredients = ActiveIngredient::query()
            ->withCount('pesticides')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('common_name', 'like', "%{$search}%")
                        ->orWhere('chemical_group', 'like', "%{$search}%")
                        ->orWhere('mechanism', 'like', "%{$search}%");
                });
            })
            ->when($filters['chemical_group'] ?? null, fn ($query, $group) => $query->where('chemical_group', $group))
            ->when(($filters['status'] ?? '') === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->get();

        return Inertia::render('master/pesticides-active-ingredients/index', [
            'ingredients' => $ingredients,
            'chemicalGroups' => ActiveIngredient::query()
                ->whereNotNull('chemical_group')
                ->distinct()
                ->orderBy('chemical_group')
                ->pluck('chemical_group'),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $ingredient = ActiveIngredient::create($data);

        AuditLogger::log('active-ingredient.created', 'Menambahkan bahan aktif '.$ingredient->name, $ingredient);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data bahan aktif berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, ActiveIngredient $activeIngredient)
    {
        $data = $this->validated($request, $activeIngredient->id);
        $old = $activeIngredient->only(['name', 'chemical_group', 'is_active']);
        $activeIngredient->update($data);

        AuditLogger::log('active-ingredient.updated', 'Memperbarui bahan aktif '.$activeIngredient->name, $activeIngredient, $old, $activeIngredient->only(['name', 'chemical_group', 'is_active']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data bahan aktif berhasil diperbarui.']);

        return back();
    }

    public function destroy(ActiveIngredient $activeIngredient)
    {
        if ($activeIngredient->pesticides()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Bahan aktif tidak dapat dihapus karena masih digunakan oleh produk pestisida. Nonaktifkan bahan aktif sebagai gantinya.',
            ]);

            return back();
        }

        $name = $activeIngredient->name;
        $activeIngredient->delete();

        AuditLogger::log('active-ingredient.deleted', 'Menghapus bahan aktif '.$name);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data bahan aktif berhasil dihapus.']);

        return back();
    }

    public function export()
    {
        $rows = ActiveIngredient::query()
            ->withCount('pesticides')
            ->orderBy('name')
            ->get()
            ->map(fn (ActiveIngredient $ingredient) => [
                $ingredient->name,
                $ingredient->common_name,
                $ingredient->chemical_group,
                $ingredient->mechanism,
                $ingredient->pesticides_count,
                $ingredient->description,
                $ingredient->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return Spreadsheet::download(
            'master-bahan-aktif-'.now()->format('Ymd').'.xlsx',
            ['Nama Bahan Aktif', 'Sinonim / Nama Umum', 'Kelompok Kimia', 'Mekanisme / IRAC-FRAC-HRAC', 'Jumlah Produk', 'Keterangan', 'Status'],
            $rows->all(),
        );
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('active_ingredients', 'name')->ignore($ignoreId)],
            'common_name' => ['nullable', 'string', 'max:150'],
            'chemical_group' => ['nullable', 'string', 'max:100'],
            'mechanism' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
