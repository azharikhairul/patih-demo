<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Service untuk integrasi Central Authentication Gateway BPS.
 * Menghubungkan login akun email BPS (arsipmail:993 / SSO) ke sistem PATIH.
 */
class CentralAuthService
{
    protected string $url;
    protected string $clientId;
    protected bool $enabled;
    protected int $timeout;
    protected bool $verifySsl;
    protected ?string $proxy;

    public function __construct()
    {
        $this->url = rtrim((string) config('services.central_auth.url', env('CENTRAL_AUTH_URL', 'https://auth.bps7500.my.id')), '/');
        $this->clientId = (string) config('services.central_auth.client_id', env('CENTRAL_AUTH_CLIENT_ID', 'patih-bps'));
        $this->enabled = (bool) config('services.central_auth.enabled', env('CENTRAL_AUTH_ENABLED', true));
        $this->timeout = (int) config('services.central_auth.timeout', env('CENTRAL_AUTH_TIMEOUT', 15));
        $this->verifySsl = (bool) config('services.central_auth.verify_ssl', env('CENTRAL_AUTH_VERIFY_SSL', true));
        $this->proxy = config('services.central_auth.proxy', env('CENTRAL_AUTH_PROXY', env('HTTP_PROXY', null)));
    }

    /**
     * Helper untuk membuat HTTP client yang terkonfigurasi.
     */
    protected function createHttpClient(array $extraHeaders = [])
    {
        $headers = array_merge([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'PATIH-BPS/1.0 (Laravel Http Client; BPS Gorontalo)',
        ], $extraHeaders);

        $client = Http::withHeaders($headers)->timeout($this->timeout);

        if (! $this->verifySsl) {
            $client = $client->withoutVerifying();
        }

        if (! empty($this->proxy)) {
            $client = $client->withOptions(['proxy' => $this->proxy]);
        }

        return $client;
    }

    /**
     * Cek apakah integrasi Central Auth Gateway aktif.
     */
    public function isEnabled(): bool
    {
        return $this->enabled && !empty($this->url);
    }

    /**
     * Dapatkan URL Central Auth Gateway.
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Dapatkan Client ID aplikasi.
     */
    public function getClientId(): string
    {
        return $this->clientId;
    }

    /**
     * Validasi kredensial pengguna ke Central Auth Gateway BPS.
     *
     * @param string $username (email atau username akun BPS)
     * @param string $password
     * @param string|null $clientIp
     * @return array [
     *     'success' => bool,
     *     'identity' => array|null,
     *     'token' => array|null,
     *     'error_code' => string|null,
     *     'message' => string|null,
     * ]
     */
    public function authenticate(string $username, string $password, ?string $clientIp = null): array
    {
        $username = trim($username);
        $endpoint = "{$this->url}/v1/authenticate";

        $headers = [];
        if (!empty($clientIp)) {
            $headers['X-Forwarded-For'] = $clientIp;
        }

        $payload = [
            'client_id' => $this->clientId,
            'username' => $username,
            'password' => $password,
        ];

        try {
            $response = $this->createHttpClient($headers)->post($endpoint, $payload);

            $status = $response->status();
            $data = $response->json();

            // 1. Berhasil (200 OK)
            if ($status === 200 && is_array($data) && ($data['success'] ?? false) === true) {
                return [
                    'success' => true,
                    'identity' => $data['identity'] ?? [],
                    'token' => $data['token'] ?? null,
                    'authentication' => $data['authentication'] ?? null,
                    'error_code' => null,
                    'message' => null,
                ];
            }

            $rawMsg = $data['message'] ?? (is_string($data['error'] ?? null) ? $data['error'] : ($data['error']['message'] ?? null));

            // 2. Kredensial Salah (401 Unauthorized)
            if ($status === 401) {
                return [
                    'success' => false,
                    'identity' => null,
                    'token' => null,
                    'error_code' => 'INVALID_CREDENTIALS',
                    'message' => $rawMsg ?: 'Username atau password email BPS salah.',
                ];
            }

            // 3. Batas Percobaan Terlampaui (429 Too Many Requests)
            if ($status === 429) {
                return [
                    'success' => false,
                    'identity' => null,
                    'token' => null,
                    'error_code' => 'RATE_LIMITED',
                    'message' => $rawMsg ?: 'Terlalu banyak percobaan login. Harap tunggu beberapa menit.',
                ];
            }

            // 4. Provider Tidak Tersedia (503 Service Unavailable)
            if ($status === 503) {
                return [
                    'success' => false,
                    'identity' => null,
                    'token' => null,
                    'error_code' => 'PROVIDER_UNAVAILABLE',
                    'message' => $rawMsg ?: 'Authentication provider email BPS sedang tidak tersedia.',
                ];
            }

            // Status lainnya
            $errMsg = $rawMsg ?: "Central Auth Gateway merespons kode {$status}.";
            Log::warning("CentralAuthService authenticate failure [{$status}]: {$errMsg}");

            return [
                'success' => false,
                'identity' => null,
                'token' => null,
                'error_code' => 'GATEWAY_ERROR',
                'message' => $errMsg,
            ];
        } catch (ConnectionException $e) {
            $errorDetail = $e->getMessage();
            Log::warning("CentralAuthService connection error: " . $errorDetail);

            $host = parse_url($this->url, PHP_URL_HOST) ?: $this->url;
            $hint = 'Gagal terhubung ke Central Authentication Gateway BPS.';

            if (str_contains(strtolower($errorDetail), 'ssl') || str_contains(strtolower($errorDetail), 'certificate')) {
                $hint .= " (Kendala sertifikat SSL di server hosting. Tambahkan CENTRAL_AUTH_VERIFY_SSL=false pada .env)";
            } elseif (str_contains(strtolower($errorDetail), 'resolve') || str_contains(strtolower($errorDetail), 'dns')) {
                $hint .= " (DNS server hosting gagal me-resolve domain {$host}. Periksa DNS /etc/resolv.conf di VPS)";
            } elseif (str_contains(strtolower($errorDetail), 'timed out') || str_contains(strtolower($errorDetail), 'timeout')) {
                $hint .= " (Koneksi timeout ke {$host}. Periksa firewall outbound port 443 atau proxy jaringan)";
            }

            return [
                'success' => false,
                'identity' => null,
                'token' => null,
                'error_code' => 'GATEWAY_UNREACHABLE',
                'message' => $hint,
            ];
        } catch (Throwable $e) {
            Log::error("CentralAuthService exception: " . $e->getMessage());
            return [
                'success' => false,
                'identity' => null,
                'token' => null,
                'error_code' => 'UNEXPECTED_ERROR',
                'message' => 'Terjadi kesalahan sistem saat menghubungi gateway autentikasi: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cari atau buat pengguna lokal dari identitas Central Auth (Just-In-Time Provisioning).
     *
     * @param array $identity
     * @param string|null $rawPassword
     * @return User
     */
    public function findOrCreateUserFromIdentity(array $identity, ?string $rawPassword = null): User
    {
        $email = strtolower(trim($identity['email'] ?? ''));
        $username = trim($identity['username'] ?? '');

        // Format nama yang rapi jika nama kosong
        $displayName = $username;
        if (!empty($username) && !str_contains($username, ' ')) {
            $displayName = Str::headline(str_replace('.', ' ', $username));
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            // Perbarui hash password lokal agar jika gateway suatu saat offline, fallback lokal tetap berfungsi
            if (!empty($rawPassword)) {
                $user->password = Hash::make($rawPassword);
                $user->save();
            }
            return $user;
        }

        // Buat akun baru secara otomatis (JIT Provisioning)
        return User::create([
            'name' => $displayName ?: $email,
            'email' => $email,
            'password' => Hash::make($rawPassword ?: Str::random(32)),
            'role' => 'applicant', // Peran default pengaju publikasi
            'status' => 'Aktif',
        ]);
    }
}

