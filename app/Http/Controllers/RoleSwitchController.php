<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleSwitchController extends Controller
{
    /**
     * Beralih ke peran lain yang dimiliki akun pengguna.
     */
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|in:admin,reviewer,applicant',
        ]);

        $user = $request->user();
        $targetRole = $validated['role'];

        if (! $user->hasRole($targetRole)) {
            abort(403, 'Anda tidak memiliki hak akses untuk beralih ke peran ini.');
        }

        $oldRole = $user->role;
        $user->role = $targetRole;
        $user->save();

        $roleLabels = [
            'admin' => 'Administrator',
            'reviewer' => 'Petugas Pemeriksa',
            'applicant' => 'Pihak Pengaju',
        ];

        AuditLogService::info(
            'Beralih Peran Pengguna',
            "Pengguna {$user->name} beralih peran aktif dari {$oldRole} ke {$targetRole}.",
            null,
            $user
        );

        $redirectUrls = [
            'admin' => url('/dashboard'),
            'reviewer' => url('/reviewer/dashboard'),
            'applicant' => url('/applicant/dashboard'),
        ];

        $targetUrl = $redirectUrls[$targetRole] ?? url('/dashboard');

        return redirect($targetUrl)->with('toast', [
            'type' => 'success',
            'message' => 'Berhasil beralih ke peran ' . ($roleLabels[$targetRole] ?? $targetRole) . '.',
        ]);
    }
}
