<?php

namespace App\Console\Commands;

use App\Services\CentralAuthService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestSsoConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auth:test-sso';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Uji konektivitas jaringan dan diagnostik ke Central Authentication Gateway BPS (SSO)';

    /**
     * Execute the console command.
     */
    public function handle(CentralAuthService $authService): int
    {
        $this->info("=================================================");
        $this->info(" DIAGNOSTIK KONEKSI CENTRAL AUTH GATEWAY BPS SSO ");
        $this->info("=================================================");

        $url = config('services.central_auth.url', env('CENTRAL_AUTH_URL', 'https://auth.bps7500.my.id'));
        $clientId = config('services.central_auth.client_id', env('CENTRAL_AUTH_CLIENT_ID', 'patih-bps'));
        $verifySsl = config('services.central_auth.verify_ssl', env('CENTRAL_AUTH_VERIFY_SSL', true));
        $timeout = config('services.central_auth.timeout', env('CENTRAL_AUTH_TIMEOUT', 15));
        $proxy = config('services.central_auth.proxy', env('CENTRAL_AUTH_PROXY', env('HTTP_PROXY', null)));

        $parsedUrl = parse_url($url);
        $host = $parsedUrl['host'] ?? $url;
        $port = $parsedUrl['port'] ?? (($parsedUrl['scheme'] ?? 'https') === 'https' ? 443 : 80);

        $this->table(
            ['Parameter', 'Nilai'],
            [
                ['Target URL', $url],
                ['Host', $host],
                ['Port', $port],
                ['Client ID', $clientId],
                ['Verify SSL', $verifySsl ? 'Ya (Aktif)' : 'Tidak (Bypass)'],
                ['Timeout', "{$timeout} detik"],
                ['Proxy', $proxy ?: '(Tanpa Proxy)'],
            ]
        );

        $this->newLine();

        // 1. Tes DNS Resolution
        $this->comment("1. Menguji DNS Resolution ({$host})...");
        $ip = @gethostbyname($host);
        if ($ip === $host) {
            $this->error("❌ GAGAL: Server tidak dapat menemukan IP dari domain {$host} (DNS Lookup failed).");
            $this->warn("   Penyebab: DNS resolver pada VPS (/etc/resolv.conf) tidak dapat me-resolve domain publik.");
            $this->line("   Solusi: Tambahkan 'nameserver 8.8.8.8' atau 'nameserver 1.1.1.1' di file /etc/resolv.conf server VPS.");
            return Command::FAILURE;
        } else {
            $this->info("✔ Berhasil: {$host} ter-resolve ke IP {$ip}");
        }

        // 2. Tes Socket Connection
        $this->newLine();
        $this->comment("2. Menguji koneksi TCP Socket ke {$host}:{$port}...");
        $startTime = microtime(true);
        $socket = @fsockopen($host, $port, $errno, $errstr, 5);
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        if (! $socket) {
            $this->error("❌ GAGAL: Tidak dapat membuka koneksi ke {$host}:{$port}. Error: [{$errno}] {$errstr}");
            $this->warn("   Penyebab: Firewall keluar (outbound iptables/UFW) memblokir port {$port}, atau server memerlukan HTTP Proxy BPS.");
            $this->line("   Solusi: ");
            $this->line("   - Pastikan firewall mengizinkan outbound port {$port}.");
            $this->line("   - Jika jaringan BPS mewajibkan proxy, set CENTRAL_AUTH_PROXY=http://proxy-anda:port di .env.");
            return Command::FAILURE;
        } else {
            fclose($socket);
            $this->info("✔ Berhasil: Socket terhubung dalam {$duration} ms.");
        }

        // 3. Tes HTTP Request ke Endpoint /v1/authenticate
        $this->newLine();
        $endpoint = rtrim($url, '/') . '/v1/authenticate';
        $this->comment("3. Menguji HTTP Request ke {$endpoint}...");

        try {
            $client = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'PATIH-BPS-Diagnostic/1.0',
            ])->timeout($timeout);

            if (! $verifySsl) {
                $client = $client->withoutVerifying();
            }

            if (! empty($proxy)) {
                $client = $client->withOptions(['proxy' => $proxy]);
            }

            $reqStart = microtime(true);
            $response = $client->post($endpoint, [
                'client_id' => $clientId,
                'username' => 'test-probe',
                'password' => 'test-probe',
            ]);
            $reqDuration = round((microtime(true) - $reqStart) * 1000, 2);

            $status = $response->status();
            $this->info("✔ Respons diterima! Status HTTP: {$status} ({$reqDuration} ms)");

            // Status 401 / 422 / 200 menandakan endpoint gateway aktif dan merespons aplikasi
            if (in_array($status, [200, 401, 422])) {
                $this->info("=================================================");
                $this->info(" KESIMPULAN: KONEKSI SSO BERJALAN DENGAN BAIK!   ");
                $this->info(" Gateway SSO BPS siap digunakan.                ");
                $this->info("=================================================");
                return Command::SUCCESS;
            }

            $this->warn("Gateway merespons dengan status {$status}: " . $response->body());
            return Command::SUCCESS;

        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $this->error("❌ GAGAL: Terjadi error saat melakukan HTTP Request: {$msg}");

            if (str_contains(strtolower($msg), 'ssl') || str_contains(strtolower($msg), 'certificate')) {
                $this->newLine();
                $this->warn("🔎 ANALISIS: KENDALA SERTIFIKAT SSL (cURL error 60)");
                $this->line("   Server Linux Anda belum memiliki bundle CA certificate atau terhalang inspeksi SSL.");
                $this->line("   Solusi Cepat: Tambahkan baris berikut di file .env server hosting:");
                $this->comment("   CENTRAL_AUTH_VERIFY_SSL=false");
                $this->line("   Lalu jalankan: php artisan optimize:clear");
            } elseif (str_contains(strtolower($msg), 'timed out') || str_contains(strtolower($msg), 'timeout')) {
                $this->newLine();
                $this->warn("🔎 ANALISIS: KONEKSI TIMEOUT");
                $this->line("   Request ke gateway melebihi batas waktu {$timeout} detik.");
                $this->line("   Solusi: Naikkan timeout di .env dengan CENTRAL_AUTH_TIMEOUT=30");
            }

            return Command::FAILURE;
        }
    }
}
