<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard utama Administrator dengan data riil dari database.
     */
    public function index(Request $request): Response
    {
        // 1. Ringkasan Statistik Riil
        $totalDokumen = Document::count();
        $menunggu = Document::where('status', Document::STATUS_MENUNGGU)->count();
        $sedangDiperiksa = Document::where('status', Document::STATUS_DIPERIKSA)->count();
        $perluPerbaikan = Document::where('status', Document::STATUS_PERBAIKAN)->count();
        $selesai = Document::where('status', Document::STATUS_SELESAI)->count();
        $totalPengguna = User::count();

        $ringkasan = [
            'total_dokumen' => $totalDokumen,
            'menunggu_pemeriksaan' => $menunggu,
            'sedang_diperiksa' => $sedangDiperiksa,
            'memerlukan_perbaikan' => $perluPerbaikan,
            'selesai' => $selesai,
            'total_pengguna' => $totalPengguna,
        ];

        // 2. Daftar Dokumen Terbaru dari Database
        $dokumenTerbaru = Document::with(['versions', 'uploader'])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get()
            ->map(function (Document $doc) {
                return [
                    'id' => $doc->id,
                    'nomor_dokumen' => $doc->doc_code,
                    'judul' => $doc->judul,
                    'pengaju' => $doc->uploader->name ?? 'Pengaju',
                    'unit_kerja' => 'BPS',
                    'tanggal_diterima' => $doc->created_at->format('d M Y, H:i'),
                    'jumlah_halaman' => $doc->jumlah_halaman ?? 0,
                    'status' => $doc->status_label,
                    'ukuran_file' => $doc->formatted_file_size,
                    'versi' => $doc->versi ?? 1,
                ];
            });

        // 3. Log Aktivitas Terbaru Riil dari Tabel audit_logs
        $aktivitasTerbaru = AuditLog::orderBy('created_at', 'desc')
            ->take(7)
            ->get()
            ->map(function (AuditLog $log) {
                return [
                    'id' => $log->id,
                    'user' => $log->user_name,
                    'user_role' => $log->user_role,
                    'aksi' => $log->aksi,
                    'detail' => $log->detail,
                    'dokumen_terkait' => $log->dokumen_terkait,
                    'waktu' => $log->created_at->diffForHumans(),
                    'tipe' => $log->tipe,
                ];
            });

        // 4. Pengguna Aktif Terdaftar
        $roleMap = [
            'admin' => 'Admin',
            'reviewer' => 'Petugas Pemeriksa',
            'applicant' => 'Pihak Pengaju',
        ];

        $activeUsers = User::where(function ($q) {
                $q->where('status', 'Aktif')->orWhereNull('status');
            })
            ->orderBy('updated_at', 'desc')
            ->take(8)
            ->get()
            ->map(function (User $user) use ($roleMap) {
                $words = explode(' ', trim($user->name));
                $initials = '';
                foreach (array_slice($words, 0, 2) as $w) {
                    $initials .= mb_substr($w, 0, 1);
                }
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $roleMap[$user->role] ?? ucfirst($user->role),
                    'initials' => strtoupper($initials ?: 'U'),
                    'instansi' => 'BPS',
                ];
            });

        return Inertia::render('Dashboard', [
            'ringkasan' => $ringkasan,
            'dokumenTerbaru' => $dokumenTerbaru,
            'aktivitasTerbaru' => $aktivitasTerbaru,
            'activeUsers' => $activeUsers,
        ]);
    }
}
