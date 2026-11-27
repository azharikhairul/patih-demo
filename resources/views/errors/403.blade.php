<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Akses Ditolak | PATIH BPS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body class="bg-neutral-50 min-h-screen flex items-center justify-center p-4 antialiased text-neutral-800">
    <div class="max-w-md w-full text-center">
        <!-- Shield Icon with soft background -->
        <div class="mx-auto w-16 h-16 rounded-2xl bg-rose-50 border border-rose-200/80 flex items-center justify-center shadow-xs text-rose-600 mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.002A11.959 11.959 0 0112 2.714zm0 13.036h.008v.008H12v-.008z" />
            </svg>
        </div>

        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-100/70 text-rose-800 border border-rose-200 mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
            HTTP 403 • FORBIDDEN
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl mb-2">
            Akses Tidak Diizinkan
        </h1>

        <p class="text-sm text-neutral-600 leading-relaxed mb-6">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses yang sesuai untuk membuka halaman ini.' }}
        </p>

        <!-- Current User Role Box -->
        @if(auth()->check())
            <div class="bg-white rounded-xl border border-neutral-200/90 p-4 mb-6 text-left shadow-2xs">
                <div class="text-[11px] font-semibold text-neutral-400 uppercase tracking-wider mb-1">
                    Informasi Akun Anda
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-bold text-neutral-900 text-sm">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-neutral-500 font-mono">{{ auth()->user()->email }}</div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                        {{ match(auth()->user()->role) {
                            'admin' => 'Administrator',
                            'reviewer' => 'Petugas Pemeriksa',
                            'applicant' => 'Pihak Pengaju',
                            default => auth()->user()->role
                        } }}
                    </span>
                </div>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5">
            <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#02549a] text-white text-xs font-semibold shadow-xs hover:bg-[#024075] transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Dashboard Anda
            </a>
            @if(auth()->check())
                <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto">
                    @csrf
                    <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-neutral-200 bg-white text-neutral-700 text-xs font-semibold shadow-2xs hover:bg-neutral-50 transition-colors">
                        Ganti Akun
                    </button>
                </form>
            @endif
        </div>

        <div class="mt-8 text-xs text-neutral-400">
            Sistem Otomasi Pemeriksaan Publikasi • BPS Gorontalo
        </div>
    </div>
</body>
</html>
