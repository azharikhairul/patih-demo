<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditLogService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed as LoginFailed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (!app()->runningInConsole()) {
            $host = request()->getHost();
            if ($host && !in_array($host, ['localhost', '127.0.0.1'], true)) {
                URL::forceScheme('https');
            }
        } elseif (app()->environment('production') || str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $this->configureDefaults();
        $this->configureAuthLogging();
    }

    /**
     * Catat log aktivitas autentikasi sistem secara otomatis.
     */
    protected function configureAuthLogging(): void
    {
        // 1. Login Berhasil (Tercatat 1 kali secara terpusat)
        Event::listen(Login::class, function (Login $event) {
            $user = $event->user;
            if ($user instanceof User) {
                $method = session()->pull('login_method')
                    ?? (str_ends_with(strtolower($user->email), '@bps.go.id') ? 'SSO BPS' : 'Akun Lokal');

                AuditLogService::success(
                    'Login Berhasil',
                    "Pengguna {$user->name} ({$user->email}) berhasil masuk ke dalam sistem ({$method}).",
                    null,
                    $user,
                    [
                        'guard' => $event->guard,
                        'remember' => (bool)$event->remember,
                        'method' => $method,
                    ]
                );
            }
        });

        // 2. Logout
        Event::listen(Logout::class, function (Logout $event) {
            $user = $event->user;
            $userName = $user?->name ?? 'Pengguna';
            $userEmail = $user?->email ? " ({$user->email})" : '';

            AuditLogService::info(
                'Logout',
                "Pengguna {$userName}{$userEmail} telah keluar dari sistem (sesi berakhir).",
                null,
                $user instanceof User ? $user : null,
                [
                    'guard' => $event->guard,
                ]
            );
        });

        // 3. Percobaan Login Gagal
        Event::listen(LoginFailed::class, function (LoginFailed $event) {
            $credentials = $event->credentials;
            $attempted = $credentials['email'] ?? ($credentials['username'] ?? 'Tidak Diketahui');
            $status = $event->user ? 'kata sandi salah' : 'akun tidak terdaftar';

            AuditLogService::warning(
                'Percobaan Login Gagal',
                "Gagal masuk ke sistem dengan kredensial: {$attempted} ({$status}).",
                null,
                $event->user instanceof User ? $event->user : null,
                [
                    'user_name' => $attempted,
                    'user_role' => 'Tamu / Anonim',
                    'attempted_account' => $attempted,
                    'account_exists' => (bool)$event->user,
                ]
            );
        });

        // 4. Akun Dibatasi / Rate Limit Lockout
        Event::listen(Lockout::class, function (Lockout $event) {
            $ip = $event->request->ip();
            AuditLogService::error(
                'Akses Terkunci (Rate Limit)',
                "Terlalu banyak percobaan autentikasi gagal dari IP: {$ip}.",
                null,
                null,
                [
                    'user_name' => 'Sistem Keamanan',
                    'user_role' => 'Sistem',
                    'ip' => $ip,
                ]
            );
        });

        // 5. Reset Kata Sandi
        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            $user = $event->user;
            if ($user instanceof User) {
                AuditLogService::info(
                    'Reset Kata Sandi',
                    "Kata sandi untuk akun {$user->name} ({$user->email}) berhasil direset.",
                    null,
                    $user
                );
            }
        });

        // 6. Registrasi Akun Baru
        Event::listen(Registered::class, function (Registered $event) {
            $user = $event->user;
            if ($user instanceof User) {
                AuditLogService::success(
                    'Pendaftaran Akun Baru',
                    "Pengguna baru {$user->name} ({$user->email}) berhasil mendaftar.",
                    null,
                    $user,
                    [
                        'role' => $user->role,
                    ]
                );
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
