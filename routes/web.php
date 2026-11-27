<?php

use App\Http\Controllers\Applicant\DocumentController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (\Illuminate\Http\Request $request) {
    if (auth()->check()) {
        $role = auth()->user()?->role;
        if ($role === 'reviewer') {
            return redirect()->route('reviewer.dashboard');
        } elseif ($role === 'applicant') {
            return redirect()->route('applicant.dashboard');
        }
        return redirect()->route('dashboard');
    }

    return Inertia::render('auth/Login', [
        'canResetPassword' => \Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::resetPasswords()),
        'status' => $request->session()->get('status'),
    ]);
})->name('login');

Route::get('/home', function () {
    return redirect()->route('login');
})->name('home');

Route::get('/login', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('switch-role', [\App\Http\Controllers\RoleSwitchController::class, 'switch'])->name('switch-role');

    Route::get('dashboard', function (\Illuminate\Http\Request $request) {
        $role = auth()->user()?->role;
        if ($role === 'reviewer') {
            return redirect()->route('reviewer.dashboard');
        } elseif ($role === 'applicant') {
            return redirect()->route('applicant.dashboard');
        }
        return app(\App\Http\Controllers\Admin\DashboardController::class)->index($request);
    })->name('dashboard');
    
    // Admin Routes
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        // Monitoring Pemeriksaan
        Route::get('pemeriksaan', [\App\Http\Controllers\Admin\DocumentMonitoringController::class, 'index'])->name('pemeriksaan');
        Route::get('dokumen', [\App\Http\Controllers\Admin\DocumentMonitoringController::class, 'index'])->name('dokumen');
        Route::get('dokumen/{document}/versi/{version}/download', [\App\Http\Controllers\Admin\DocumentMonitoringController::class, 'downloadVersion'])->name('dokumen.versi.download');
        
        // Manajemen Pengguna
        Route::get('pengguna', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('pengguna');
        Route::post('pengguna', [\App\Http\Controllers\Admin\UserController::class, 'store'])->name('pengguna.store');
        Route::put('pengguna/{user}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('pengguna.update');
        Route::patch('pengguna/{user}/toggle-status', [\App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
        Route::delete('pengguna/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('pengguna.destroy');
        
        // Aturan Evaluasi (PubCheck Rules)
        Route::get('pubcheck-rules', [\App\Http\Controllers\Admin\AiSettingsController::class, 'pubcheckRules'])->name('pubcheck-rules');
        Route::get('pubcheck-rules/tahapan/{stage}', [\App\Http\Controllers\Admin\AiSettingsController::class, 'getPubcheckTahapanText'])->name('pubcheck-rules.tahapan');
        
        // Log System
        Route::get('aktivitas', [\App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('aktivitas');
        Route::delete('aktivitas/clear', [\App\Http\Controllers\Admin\AuditLogController::class, 'clear'])->name('aktivitas.clear');
    });

    // Reviewer (Petugas Pemeriksa) Routes
    Route::middleware(['role:reviewer'])->prefix('reviewer')->name('reviewer.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\Reviewer\DocumentController::class, 'dashboard'])->name('dashboard');
        Route::get('dokumen', [\App\Http\Controllers\Reviewer\DocumentController::class, 'index'])->name('dokumen');
        Route::get('dokumen/{document}', [\App\Http\Controllers\Reviewer\DocumentController::class, 'show'])->name('dokumen.detail');
        Route::get('dokumen/{document}/bandingkan', [\App\Http\Controllers\Reviewer\DocumentController::class, 'compareVersions'])->name('dokumen.compare');
        Route::get('dokumen/{document}/versi/{version}/download', [\App\Http\Controllers\Reviewer\DocumentController::class, 'downloadVersion'])->name('dokumen.versi.download');
        Route::get('dokumen/{document}/versi/{version}/preview', [\App\Http\Controllers\Reviewer\DocumentController::class, 'previewVersion'])->name('dokumen.versi.preview');
        Route::post('dokumen/{document}/versi/{version}/preprocess', [\App\Http\Controllers\Reviewer\DocumentController::class, 'preprocessNow'])->name('dokumen.versi.preprocess');
        Route::get('dokumen/{document}/versi/{version}/workspace', [\App\Http\Controllers\Reviewer\DocumentController::class, 'workspace'])->name('workspace');
        Route::post('dokumen/{document}/versi/{version}/ai-inspect', [\App\Http\Controllers\Reviewer\DocumentController::class, 'runAiInspection'])->name('pemeriksaan.ai');
        Route::post('dokumen/{document}/versi/{version}/re-inspect', [\App\Http\Controllers\Reviewer\DocumentController::class, 'reInspect'])->name('pemeriksaan.reinspect');
        Route::get('dokumen/{document}/versi/{version}/inspection-status', [\App\Http\Controllers\Reviewer\DocumentController::class, 'getInspectionStatus'])->name('pemeriksaan.status');
        Route::post('dokumen/{document}/versi/{version}/inspection-cancel', [\App\Http\Controllers\Reviewer\DocumentController::class, 'cancelInspection'])->name('pemeriksaan.cancel');
        Route::get('inspection/{inspectionRun}/status', [\App\Http\Controllers\Reviewer\DocumentController::class, 'getInspectionRunStatus'])->name('pemeriksaan.run-status');
        Route::post('inspection/{inspectionRun}/cancel', [\App\Http\Controllers\Reviewer\DocumentController::class, 'cancelInspectionRun'])->name('pemeriksaan.run-cancel');
        Route::post('dokumen/{document}/versi/{version}/pemeriksaan', [\App\Http\Controllers\Reviewer\DocumentController::class, 'saveInspection'])->name('pemeriksaan.save');
        Route::get('riwayat', [\App\Http\Controllers\Reviewer\DocumentController::class, 'riwayat'])->name('riwayat');
        Route::get('pedoman', [\App\Http\Controllers\PedomanController::class, 'reviewer'])->name('pedoman');

        // PubCheck Studio
        Route::post('pubcheck/audit', [\App\Http\Controllers\Reviewer\PubCheckController::class, 'audit'])->name('pubcheck.audit');
        Route::get('pubcheck/render-page', [\App\Http\Controllers\Reviewer\PubCheckController::class, 'renderPage'])->name('pubcheck.render-page');
        Route::get('pubcheck/tahapan-doc/{stage}', [\App\Http\Controllers\Reviewer\PubCheckController::class, 'getTahapanDoc'])->name('pubcheck.tahapan-doc');
        Route::post('pubcheck/upload', [\App\Http\Controllers\Reviewer\PubCheckController::class, 'uploadPdf'])->name('pubcheck.upload');
        Route::get('pubcheck/{document?}/{version?}', [\App\Http\Controllers\Reviewer\PubCheckController::class, 'index'])->name('pubcheck');
    });

    // Applicant (Pihak Pengaju) Routes
    Route::middleware(['role:applicant'])->prefix('applicant')->name('applicant.')->group(function () {
        Route::get('dashboard', [DocumentController::class, 'dashboard'])->name('dashboard');

        // Dokumen
        Route::get('ajukan', [DocumentController::class, 'create'])->name('ajukan');
        Route::post('ajukan', [DocumentController::class, 'store'])->name('dokumen.store');
        Route::get('dokumen', [DocumentController::class, 'index'])->name('dokumen');
        Route::get('dokumen/{document}', [DocumentController::class, 'show'])->name('dokumen.show');
        Route::get('dokumen/{document}/hasil', [DocumentController::class, 'hasilPemeriksaan'])->name('dokumen.show.hasil');

        // Revisi dokumen
        Route::post('dokumen/{document}/revisi', [DocumentController::class, 'uploadRevision'])->name('dokumen.revisi');
        Route::put('dokumen/{document}/versi/{version}', [DocumentController::class, 'updateVersion'])->name('dokumen.versi.update');
        Route::delete('dokumen/{document}/versi/{version}', [DocumentController::class, 'deleteVersion'])->name('dokumen.versi.delete');
        Route::get('dokumen/{document}/versi/{version}/download', [DocumentController::class, 'downloadVersion'])->name('dokumen.versi.download');

        Route::get('pedoman', [\App\Http\Controllers\PedomanController::class, 'applicant'])->name('pedoman');
    });
});

require __DIR__.'/settings.php';
