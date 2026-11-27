<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Tampilkan halaman Audit Log & Aktivitas Sistem.
     */
    public function index(Request $request): Response
    {
        $query = AuditLog::query()->latest('id');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('aksi', 'like', "%{$search}%")
                    ->orWhere('detail', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('dokumen_terkait', 'like', "%{$search}%");
            });
        }

        if ($tipe = $request->input('tipe')) {
            if ($tipe !== 'Semua') {
                $query->where('tipe', $tipe);
            }
        }

        $logs = $query->take(150)->get()->map(function ($log) {
            return [
                'id' => $log->id,
                'user' => $log->user_name,
                'user_role' => $log->user_role,
                'aksi' => $log->aksi,
                'detail' => $log->detail,
                'dokumen_terkait' => $log->dokumen_terkait,
                'waktu' => $log->created_at ? $log->created_at->format('d M Y, H:i:s') : '-',
                'tipe' => $log->tipe,
            ];
        });

        return Inertia::render('admin/Aktivitas', [
            'logs' => $logs,
            'filters' => [
                'search' => $request->input('search', ''),
                'tipe' => $request->input('tipe', 'Semua'),
            ],
            'stats' => [
                'total' => AuditLog::count(),
                'info' => AuditLog::where('tipe', 'info')->count(),
                'warning' => AuditLog::where('tipe', 'warning')->count(),
                'error' => AuditLog::where('tipe', 'error')->count(),
                'success' => AuditLog::where('tipe', 'success')->count(),
            ],
        ]);
    }

    /**
     * Bersihkan log audit lama.
     */
    public function clear(Request $request)
    {
        $days = (int) $request->input('days', 0);
        if ($days > 0) {
            AuditLog::where('created_at', '<', now()->subDays($days))->delete();
            AuditLogService::warning('Pembersihan Log Sistem', "Menghapus riwayat log audit yang berusia lebih dari {$days} hari.");
        } else {
            AuditLog::truncate();
            AuditLogService::info('Reset Log Sistem', 'Seluruh riwayat audit log aktivitas telah dikosongkan.');
        }

        return redirect()->back()->with('success', 'Riwayat log berhasil diperbarui.');
    }
}
