<?php

namespace App\Http\Controllers;

use App\Models\PesticideCategory;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PesticideCategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('master/pesticides-categories/index', [
            'categories' => PesticideCategory::withCount('pesticides')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:pesticide_categories,code'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $category = PesticideCategory::create($data);
        AuditLogger::log('category.created', 'Menambahkan golongan '.$category->name, $category);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Golongan pestisida berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, PesticideCategory $category)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('pesticide_categories', 'code')->ignore($category->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $category->update($data);
        AuditLogger::log('category.updated', 'Memperbarui golongan '.$category->name, $category);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Golongan pestisida berhasil diperbarui.']);

        return back();
    }

    public function destroy(PesticideCategory $category)
    {
        if ($category->pesticides()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Golongan tidak dapat dihapus karena masih digunakan oleh produk pestisida.']);

            return back();
        }

        $name = $category->name;
        $category->delete();
        AuditLogger::log('category.deleted', 'Menghapus golongan '.$name);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Golongan pestisida berhasil dihapus.']);

        return back();
    }
}
