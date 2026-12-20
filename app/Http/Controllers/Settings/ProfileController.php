<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Support\AuditLogger;
use App\Support\MasterData\MasterResource;
use App\Support\RegionHierarchy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill(RegionHierarchy::normalizeNames($request->validated()));
        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil berhasil diperbarui.']);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Self-deletion is allowed, but operational history must survive.
        $blockers = MasterResource::blockers($user);

        if ($blockers !== []) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Akun tidak dapat dihapus karena masih digunakan oleh '.implode(', ', $blockers).'. Nonaktifkan akun atau hubungi administrator.',
            ]);

            return back();
        }

        $old = $user->only(MasterResource::snapshotFields(MasterResource::USERS));
        $name = $user->name;

        Auth::logout();

        // audit_logs.user_id is RESTRICTed, so the deleted actor cannot also
        // be stored as the log's user_id. Keep only the snapshot and null target.
        $user->delete();
        AuditLogger::log('user.deleted', 'Menghapus akun '.$name, null, $old);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
