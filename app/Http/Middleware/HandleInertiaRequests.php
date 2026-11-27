<?php

namespace App\Http\Middleware;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'sidebarBadges' => fn () => $this->getSidebarBadges($request),
        ];
    }

    /**
     * Hitung badge counts berdasarkan role user yang sedang login.
     */
    protected function getSidebarBadges(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        return match ($user->role) {
            'admin' => [
                'pengguna' => User::count(),
                'pemeriksaan' => Document::where('status', Document::STATUS_DIPERIKSA)->count(),
            ],
            'reviewer' => [
                'dokumen_masuk' => Document::where('status', Document::STATUS_MENUNGGU)->count(),
                'riwayat' => Document::whereIn('status', [Document::STATUS_SELESAI, Document::STATUS_PERBAIKAN])->count(),
            ],
            'applicant' => [
                'dokumen_saya' => Document::where('uploaded_by', $user->id)->count(),
            ],
            default => [],
        };
    }
}
