<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, $roles, true)) {
            // Jika user memiliki peran ini di daftar assigned_roles, otomatis alihkan active role
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    $user->role = $role;
                    $user->save();
                    return $next($request);
                }
            }

            $roleLabelMap = [
                'admin' => 'Administrator',
                'reviewer' => 'Petugas Pemeriksa',
                'applicant' => 'Pihak Pengaju',
            ];

            $userRoleLabel = $roleLabelMap[$user->role] ?? $user->role;
            $allowedRoleLabels = array_map(fn ($r) => $roleLabelMap[$r] ?? $r, $roles);

            abort(403, sprintf(
                'Akses Ditolak: Halaman ini hanya dapat diakses oleh peran %s. Peran akun Anda saat ini adalah %s.',
                implode(' atau ', $allowedRoleLabels),
                $userRoleLabel
            ));
        }

        return $next($request);
    }
}
