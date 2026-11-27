<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CentralAuthService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class CustomLoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $role = $request->user()?->role;
        if ($role === 'reviewer') {
            return redirect()->intended('/reviewer/dashboard');
        } elseif ($role === 'applicant') {
            return redirect()->intended('/applicant/dashboard');
        }
        return redirect()->intended('/dashboard');
    }
}

class CustomRegisterResponse implements RegisterResponseContract
{
    public function toResponse($request)
    {
        return redirect()->intended('/applicant/dashboard');
    }
}

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, CustomLoginResponse::class);
        $this->app->singleton(RegisterResponseContract::class, CustomRegisterResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureAuthentication();
    }

    /**
     * Configure Fortify authentication with BPS Central Auth Gateway and local fallback.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            $usernameInput = trim((string) $request->input(Fortify::username()));
            $password = (string) $request->input('password');

            if ($usernameInput === '' || $password === '') {
                return null;
            }

            $normalizedEmail = str_contains($usernameInput, '@')
                ? strtolower($usernameInput)
                : strtolower($usernameInput) . '@bps.go.id';

            $isBpsAccount = str_ends_with($normalizedEmail, '@bps.go.id');

            // 1. Alur Autentikasi Akun BPS (@bps.go.id)
            if ($isBpsAccount) {
                // Whitelist check: Akun BPS HARUS sudah terdaftar di database sistem PATIH
                $user = User::where('email', $normalizedEmail)
                    ->orWhere('email', $usernameInput)
                    ->first();

                if (! $user) {
                    throw ValidationException::withMessages([
                        Fortify::username() => [
                            "Akun email BPS ({$normalizedEmail}) belum terdaftar di sistem PATIH. Silakan hubungi Administrator untuk mendaftarkan akun dan hak akses Anda."
                        ],
                    ]);
                }

                if ($user->status === 'Nonaktif') {
                    throw ValidationException::withMessages([
                        Fortify::username() => ['Akun Anda berstatus nonaktif. Silakan hubungi Administrator.'],
                    ]);
                }

                // Autentikasi kredensial ke Central Auth Gateway BPS (SSO)
                $centralAuth = app(CentralAuthService::class);

                if ($centralAuth->isEnabled()) {
                    $authResult = $centralAuth->authenticate($usernameInput, $password, $request->ip());

                    if ($authResult['success']) {
                        // Kredensial SSO BPS valid!
                        // Sinkronkan password hash lokal untuk kebutuhan offline fallback
                        $user->password = Hash::make($password);
                        $user->save();

                        $request->session()->put('login_method', 'SSO BPS');

                        return $user;
                    }

                    // Kredensial salah dari SSO
                    if (($authResult['error_code'] ?? '') === 'INVALID_CREDENTIALS') {
                        throw ValidationException::withMessages([
                            'password' => ['Kata sandi SSO BPS salah. Masukkan kata sandi yang sesuai dengan akun email resmi BPS Anda.'],
                        ]);
                    }

                    if (($authResult['error_code'] ?? '') === 'RATE_LIMITED') {
                        throw ValidationException::withMessages([
                            Fortify::username() => ['Terlalu banyak percobaan login ke SSO BPS. Harap tunggu beberapa menit.'],
                        ]);
                    }

                    // Fallback jika SSO Gateway tidak dapat dihubungi (koneksi timeout / down)
                    if (Hash::check($password, $user->password)) {
                        $request->session()->put('login_method', 'SSO BPS (Fallback Lokal)');
                        return $user;
                    }

                    throw ValidationException::withMessages([
                        Fortify::username() => [$authResult['message'] ?? 'Layanan SSO BPS sedang tidak dapat dihubungi. Silakan coba kembali nanti.'],
                    ]);
                }

                // Jika Central Auth Gateway dinonaktifkan di konfigurasi
                if (Hash::check($password, $user->password)) {
                    $request->session()->put('login_method', 'Mode Lokal');
                    return $user;
                }

                return null;
            }

            // 2. Alur Autentikasi Akun Non-BPS (Lokal)
            $localUser = User::where('email', $usernameInput)->first();

            if ($localUser && Hash::check($password, $localUser->password)) {
                if ($localUser->status === 'Nonaktif') {
                    throw ValidationException::withMessages([
                        Fortify::username() => ['Akun Anda berstatus nonaktif. Silakan hubungi Administrator.'],
                    ]);
                }

                $request->session()->put('login_method', 'Akun Lokal');

                return $localUser;
            }

            return null;
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
