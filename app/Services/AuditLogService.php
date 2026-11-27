<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Catat aktivitas ke audit log sistem.
     * Menerima $userOrProperties baik berupa instance User maupun array properties untuk fleksibilitas.
     */
    public static function log(
        string $aksi,
        string $detail,
        string $tipe = 'info',
        ?string $dokumenTerkait = null,
        User|array|null $userOrProperties = null,
        array $properties = []
    ): AuditLog {
        $user = null;
        if ($userOrProperties instanceof User) {
            $user = $userOrProperties;
        } elseif (is_array($userOrProperties)) {
            $properties = !empty($userOrProperties) ? $userOrProperties : $properties;
        }

        $currentUser = $user ?? Auth::user();

        $userName = $currentUser?->name ?? ($properties['user_name'] ?? 'Sistem Otomasi');
        $userRole = $currentUser ? self::resolveRoleName($currentUser->role) : ($properties['user_role'] ?? 'Sistem');

        $ip = Request::ip() ?? '127.0.0.1';
        $userAgent = Request::userAgent() ?? 'CLI / System';

        return AuditLog::create([
            'user_id' => $currentUser?->id,
            'user_name' => $userName,
            'user_role' => $userRole,
            'aksi' => $aksi,
            'detail' => $detail,
            'dokumen_terkait' => $dokumenTerkait,
            'tipe' => in_array($tipe, ['info', 'warning', 'success', 'error']) ? $tipe : 'info',
            'ip_address' => $ip,
            'user_agent' => substr($userAgent, 0, 500),
            'properties' => !empty($properties) ? $properties : null,
        ]);
    }

    public static function info(
        string $aksi,
        string $detail,
        ?string $dokumenTerkait = null,
        User|array|null $userOrProperties = null,
        array $properties = []
    ): AuditLog {
        return self::log($aksi, $detail, 'info', $dokumenTerkait, $userOrProperties, $properties);
    }

    public static function success(
        string $aksi,
        string $detail,
        ?string $dokumenTerkait = null,
        User|array|null $userOrProperties = null,
        array $properties = []
    ): AuditLog {
        return self::log($aksi, $detail, 'success', $dokumenTerkait, $userOrProperties, $properties);
    }

    public static function warning(
        string $aksi,
        string $detail,
        ?string $dokumenTerkait = null,
        User|array|null $userOrProperties = null,
        array $properties = []
    ): AuditLog {
        return self::log($aksi, $detail, 'warning', $dokumenTerkait, $userOrProperties, $properties);
    }

    public static function error(
        string $aksi,
        string $detail,
        ?string $dokumenTerkait = null,
        User|array|null $userOrProperties = null,
        array $properties = []
    ): AuditLog {
        return self::log($aksi, $detail, 'error', $dokumenTerkait, $userOrProperties, $properties);
    }

    protected static function resolveRoleName(?string $rawRole): string
    {
        return match ($rawRole) {
            'admin' => 'Admin',
            'reviewer' => 'Petugas Pemeriksa',
            'applicant' => 'Pihak Pengaju',
            default => 'Sistem',
        };
    }
}
