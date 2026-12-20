<?php

namespace App\Http\Controllers;

use App\Models\IsoPersonnel;
use App\Models\IsoReagent;
use App\Models\IsoTestMethod;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IsoTestCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('iso-17025/test-catalog/index', [
            'methods' => IsoTestMethod::query()->orderBy('name')->get(),
            'reagents' => IsoReagent::query()->orderBy('name')->get(),
            'canManage' => $this->canManage($request),
        ]);
    }

    public function storeMethod(Request $request): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', 'unique:iso_test_methods,code'],
            'name' => ['required', 'string', 'max:255'],
            'revision' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        $method = IsoTestMethod::query()->create($data);
        AuditLogger::log('iso_test_method.created', 'Menambahkan metode uji ISO '.$method->code, $method);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Metode pengujian berhasil ditambahkan.']);

        return back();
    }

    public function updateMethod(Request $request, IsoTestMethod $isoTestMethod): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', Rule::unique('iso_test_methods', 'code')->ignore($isoTestMethod->id)],
            'name' => ['required', 'string', 'max:255'],
            'revision' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($isoTestMethod->testRecords()->exists()
            && collect(['code', 'name', 'revision'])->contains(fn (string $key) => $data[$key] !== $isoTestMethod->{$key})) {
            throw ValidationException::withMessages([
                'name' => 'Metode yang sudah digunakan tidak dapat mengubah kode, nama, atau revisi. Tambahkan metode baru untuk revisi berikutnya.',
            ]);
        }

        $oldValues = $isoTestMethod->only(array_keys($data));
        $isoTestMethod->update($data);
        AuditLogger::log('iso_test_method.updated', 'Memperbarui metode uji ISO '.$isoTestMethod->code, $isoTestMethod, $oldValues, $isoTestMethod->only(array_keys($data)));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Metode pengujian berhasil diperbarui.']);

        return back();
    }

    public function storeReagent(Request $request): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', 'unique:iso_reagents,code'],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
        ]);

        $reagent = IsoReagent::query()->create($data);
        AuditLogger::log('iso_reagent.created', 'Menambahkan bahan/reagen ISO '.$reagent->code, $reagent);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bahan/reagen berhasil ditambahkan.']);

        return back();
    }

    public function updateReagent(Request $request, IsoReagent $isoReagent): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', Rule::unique('iso_reagents', 'code')->ignore($isoReagent->id)],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($isoReagent->testRecordUsages()->exists()
            && collect(['code', 'name', 'specification', 'manufacturer'])->contains(fn (string $key) => $data[$key] !== $isoReagent->{$key})) {
            throw ValidationException::withMessages([
                'name' => 'Bahan/reagen yang sudah digunakan tidak dapat mengubah identitasnya. Tambahkan entri baru untuk spesifikasi berbeda.',
            ]);
        }

        $oldValues = $isoReagent->only(array_keys($data));
        $isoReagent->update($data);
        AuditLogger::log('iso_reagent.updated', 'Memperbarui bahan/reagen ISO '.$isoReagent->code, $isoReagent, $oldValues, $isoReagent->only(array_keys($data)));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bahan/reagen berhasil diperbarui.']);

        return back();
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->isAdmin() || IsoPersonnel::query()
            ->where('user_id', $request->user()->id)
            ->where('position', 'koordinator_teknis')
            ->where('is_active', true)
            ->exists();
    }
}
