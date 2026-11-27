<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Info,
    Loader2,
    RotateCw,
    Scan,
    ScanText,
    XCircle,
} from '@lucide/vue';
import { computed, onUnmounted, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        isOpen: boolean;
        documentTitle?: string;
        docCode?: string;
        totalPages?: number;
        fileSize?: string;
        backendCompleted?: boolean;
        backendProgress?: number;
        currentStage?: string;
        pagesProcessed?: number;
        status?: string;
        errorMessage?: string;
    }>(),
    {
        documentTitle: 'Dokumen Publikasi BPS',
        docCode: 'DOC-BPS',
        totalPages: 0,
        fileSize: '4.2 MB',
        backendCompleted: false,
        backendProgress: 0,
        currentStage: '',
        pagesProcessed: 0,
        status: 'queued',
        errorMessage: '',
    },
);

const emit = defineEmits<{
    (e: 'cancel'): void;
    (e: 'completed'): void;
    (e: 'dismiss'): void;
}>();

// 9 Inspection Pipeline Steps matching PubCheck 3.0 stages
const pipelineSteps = [
    {
        id: 1,
        title: 'Tahap 1: Kerangka Acuan & Rubrik Pedoman Standar BPS 2023',
        desc: () => 'Selesai • Matriks rubrik evaluasi 5 dimensi siap digunakan',
        inProgressDesc: 'Memuat artefak naskah & menyiapkan rubrik standar BPS 2023...',
        threshold: 12,
    },
    {
        id: 2,
        title: 'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi Publikasi',
        desc: () => 'Selesai • Struktur fisik, halaman romawi/arab, dan layout terverifikasi',
        inProgressDesc: 'Memeriksa orientasi, margin pisau potong, facing pages, & penomoran...',
        threshold: 24,
    },
    {
        id: 3,
        title: 'Tahap 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
        desc: () => 'Selesai • Kover, judul buku, kotak KDT, dan tim penyusun terverifikasi',
        inProgressDesc: 'Memverifikasi kover depan/belakang, residu master template, KDT, & kontributor...',
        threshold: 38,
    },
    {
        id: 4,
        title: 'Tahap 4: Pemeriksaan Kata Pengantar, Preface, Penjelasan Umum & Singkatan',
        desc: () => 'Selesai • Ruang tanda tangan pimpinan, tanggal rilis, & singkatan tuntas',
        inProgressDesc: 'Memeriksa tanda tangan pejabat, tanggal rilis, ejaan dwibahasa, & singkatan...',
        threshold: 50,
    },
    {
        id: 5,
        title: 'Tahap 5: Pemeriksaan Daftar Tabel, Gambar & Infografis',
        desc: () => 'Selesai • Sinkronisasi 100% nomor daftar dengan naskah fisik tuntas',
        inProgressDesc: 'Memeriksa daftar isi, tabel, gambar, grafik, serta infografis awal...',
        threshold: 64,
    },
    {
        id: 6,
        title: 'Tahap 6: Pemeriksaan Batang Tubuh Publikasi (Seluruh Bab Sesuai Isi File)',
        desc: () => 'Selesai • Evaluasi tabel, gambar, grafik, dan narasi seluruh bab aktual tuntas',
        inProgressDesc: 'Mengevaluasi pembatas bab, judul tabel, sumber/catatan, & narasi setiap bab...',
        threshold: 76,
    },
    {
        id: 7,
        title: 'Tahap 7: Pemeriksaan Bagian Penutup, Referensi & Daftar Pustaka',
        desc: () => 'Selesai • Daftar Pustaka (CMS), indeks, lampiran, & kover belakang tuntas',
        inProgressDesc: 'Mengevaluasi daftar pustaka gaya Chicago, indeks, & halaman penutup...',
        threshold: 86,
    },
    {
        id: 8,
        title: 'Tahap 8: Analisis Validasi Silang Data & Deteksi Anomali',
        desc: () => 'Selesai • Validasi silang antartabel & konsistensi data statistik tuntas',
        inProgressDesc: 'Menguji konsistensi matematika baris/kolom, narasi vs tabel, & anomali...',
        threshold: 95,
    },
    {
        id: 9,
        title: 'Tahap 9: Rekapitulasi Evaluasi & Matriks Tindak Lanjut',
        desc: () => 'Selesai • Rekapitulasi temuan dan matriks rekomendasi berhasil disusun',
        inProgressDesc: 'Menyusun laporan baku evaluasi 14-seksi & matriks perbaikan...',
        threshold: 100,
    },
];

const totalPagesCount = computed(() => Math.max(0, props.totalPages || 0));

// Nilai progres murni dari backend (0 - 100)
const scanProgress = computed(() => {
    if (props.backendCompleted || props.status === 'completed') {
        return 100;
    }
    return Math.max(0, Math.min(100, Math.round(props.backendProgress || 0)));
});

// Halaman yang telah diproses murni dari backend
const scanningPage = computed(() => {
    if (props.backendCompleted || props.status === 'completed') {
        return totalPagesCount.value;
    }
    return Math.max(0, props.pagesProcessed || 0);
});

// Tahapan aktif (0 jika masih antrean, 1-8 jika sedang diproses/selesai)
const currentStepIndex = computed(() => {
    if (props.backendCompleted || props.status === 'completed' || scanProgress.value >= 100) {
        return pipelineSteps.length;
    }
    if (props.status === 'queued' && scanProgress.value === 0) {
        return 0;
    }
    for (let i = 0; i < pipelineSteps.length; i++) {
        if (scanProgress.value < pipelineSteps[i].threshold) {
            return i + 1;
        }
    }
    return pipelineSteps.length;
});

const isQueuedWaitingWorker = computed(() => {
    return props.status === 'queued' && scanProgress.value === 0;
});

const stageDescription = computed(() => {
    if (isQueuedWaitingWorker.value) {
        return 'Menunggu worker memproses pemeriksaan.';
    }
    if (props.status === 'queued') {
        return props.currentStage || 'Menunggu proses pemeriksaan dimulai...';
    }
    if (props.status === 'failed') {
        return props.errorMessage || 'Pemeriksaan gagal.';
    }
    if (props.status === 'cancelled') {
        return 'Pemeriksaan dibatalkan.';
    }
    if (props.status === 'completed' || props.backendCompleted) {
        return 'Seluruh tahapan pemeriksaan selesai.';
    }
    if (props.currentStage) {
        return props.currentStage;
    }
    return 'Mengevaluasi kesesuaian dokumen terhadap standar aturan publikasi BPS terkini.';
});

const handleCancel = () => {
    emit('cancel');
};

let completedTimeout: any = null;

watch(
    () => [props.status, props.backendCompleted],
    ([st, done]) => {
        if (st === 'completed' || done) {
            if (completedTimeout) clearTimeout(completedTimeout);
            completedTimeout = setTimeout(() => {
                if (props.isOpen) {
                    emit('completed');
                }
            }, 800);
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    if (completedTimeout) {
        clearTimeout(completedTimeout);
        completedTimeout = null;
    }
});
</script>

<template>
    <!-- Modal Overlay -->
    <Teleport to="body">
        <div
            v-if="isOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/65 backdrop-blur-xs p-3 sm:p-5 overflow-y-auto animate-in fade-in duration-200"
        >
            <!-- 2-Column Responsive Card Container -->
            <div
                class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 my-auto"
            >
                <!-- LEFT COLUMN: Status Pemindaian Dokumen -->
                <div
                    class="lg:col-span-5 rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-2xl flex flex-col justify-between"
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 border border-blue-100/80">
                                <ScanText class="h-4.5 w-4.5" />
                            </div>
                            <div>
                                <h3 class="text-xs sm:text-sm font-bold text-slate-800 leading-tight">
                                    Status Pemindaian Dokumen
                                </h3>
                                <p class="text-[11px] text-slate-500 leading-tight">
                                    Live visual feedback analisis OCR & layout
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50/80 px-2.5 py-1 text-[11px] font-bold text-blue-700 font-mono shadow-2xs">
                            <Scan class="h-3 w-3 text-blue-600" />
                            <span v-if="isQueuedWaitingWorker">0 / {{ totalPagesCount }} Halaman</span>
                            <span v-else>{{ scanningPage }} / {{ totalPagesCount }} Halaman</span>
                        </div>
                    </div>

                    <!-- Center: Visual Document Scanner Canvas -->
                    <div class="my-4 rounded-xl bg-slate-50/90 border border-slate-200/70 p-4 sm:p-5 flex flex-col items-center justify-center relative min-h-[340px] overflow-hidden">
                        <!-- Dot grid pattern background -->
                        <div class="absolute inset-0 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:12px_12px] opacity-40"></div>

                        <!-- Miniature Document Sheet with Shadow -->
                        <div class="relative w-52 sm:w-60 aspect-[1/1.38] bg-white rounded-lg shadow-xl border border-slate-200/90 p-3.5 flex flex-col justify-between overflow-hidden z-10 transition-all">
                            <!-- Page Top Row -->
                            <div>
                                <div class="flex items-center justify-between pb-1.5 border-b border-slate-100">
                                    <div class="flex items-center gap-1">
                                        <span class="rounded bg-slate-900 px-1 py-0.2 font-mono text-[8px] font-black text-white tracking-wider">BPS</span>
                                        <div class="h-1.5 w-14 rounded bg-slate-300"></div>
                                    </div>
                                    <span class="font-mono text-[8px] font-semibold text-slate-400">
                                        <template v-if="isQueuedWaitingWorker">STATUS: QUEUED</template>
                                        <template v-else-if="props.status === 'cancelled'">STATUS: CANCELLED</template>
                                        <template v-else-if="props.status === 'failed'">STATUS: FAILED</template>
                                        <template v-else-if="props.status === 'completed' || props.backendCompleted">SELESAI / {{ totalPagesCount }} HAL</template>
                                        <template v-else>HAL. {{ scanningPage }} / {{ totalPagesCount }}</template>
                                    </span>
                                </div>

                                <!-- Abstract Chapter Title & Subtitle -->
                                <div class="mt-2.5 space-y-1">
                                    <div class="h-2.5 w-4/5 rounded bg-slate-900"></div>
                                    <div class="h-1.5 w-2/5 rounded bg-blue-300"></div>
                                </div>

                                <!-- Text Paragraph Box -->
                                <div class="mt-2.5 rounded border border-dashed border-blue-200 bg-blue-50/20 p-1.5 space-y-1">
                                    <div class="h-1 w-full rounded bg-slate-200"></div>
                                    <div class="h-1 w-11/12 rounded bg-slate-200"></div>
                                    <div class="h-1 w-4/5 rounded bg-slate-200"></div>
                                </div>

                                <!-- Table Block Mockup -->
                                <div class="mt-2.5 rounded border border-blue-200/80 bg-blue-50/30 p-1.5">
                                    <div class="flex items-center justify-between pb-1 mb-1 border-b border-blue-100">
                                        <span class="font-mono text-[7.5px] font-bold text-blue-800 truncate">Tabel 4.2.1 Ringkasan Indikator</span>
                                        <span class="rounded bg-emerald-100 px-1 py-0.2 text-[7px] font-bold text-emerald-800 shrink-0">✓ Evaluasi</span>
                                    </div>
                                    <div class="space-y-1">
                                        <div class="grid grid-cols-4 gap-1">
                                            <div class="h-1 rounded bg-slate-300"></div>
                                            <div class="h-1 rounded bg-slate-300"></div>
                                            <div class="h-1 rounded bg-slate-300"></div>
                                            <div class="h-1 rounded bg-slate-300"></div>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1">
                                            <div class="h-1 rounded bg-slate-200"></div>
                                            <div class="h-1 rounded bg-slate-200"></div>
                                            <div class="h-1 rounded bg-slate-200"></div>
                                            <div class="h-1 rounded bg-slate-200"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Document Footer -->
                            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[7px] font-mono text-slate-400">
                                <span class="truncate max-w-[120px]">{{ documentTitle || 'Publikasi BPS' }}</span>
                                <span>{{ scanningPage }} / {{ totalPagesCount }}</span>
                            </div>

                            <!-- Visual Status Overlays on Document -->
                            <div
                                v-if="props.status === 'processing'"
                                class="scanner-beam pointer-events-none absolute inset-x-0 h-1.5 bg-gradient-to-r from-transparent via-blue-500 to-transparent shadow-[0_0_12px_rgba(37,99,235,0.85)] z-20 flex items-center justify-center"
                            >
                                <span class="rounded bg-blue-600 px-1.5 py-0.2 font-mono text-[7px] font-black text-white tracking-widest shadow-xs uppercase">
                                    MEMPROSES
                                </span>
                            </div>
                            <div
                                v-else-if="isQueuedWaitingWorker"
                                class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 flex items-center justify-center z-20"
                            >
                                <span class="rounded bg-amber-600/95 px-2 py-0.5 font-mono text-[8px] font-bold text-white tracking-wider uppercase shadow-xs">
                                    MENUNGGU WORKER
                                </span>
                            </div>

                            <div
                                v-else-if="props.status === 'cancelled'"
                                class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 flex items-center justify-center z-20"
                            >
                                <span class="rounded bg-slate-700/95 px-2 py-0.5 font-mono text-[8px] font-bold text-white tracking-wider uppercase shadow-xs">
                                    DIBATALKAN
                                </span>
                            </div>
                            <div
                                v-else-if="props.status === 'completed' || props.backendCompleted"
                                class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 flex items-center justify-center z-20"
                            >
                                <span class="rounded bg-emerald-600/95 px-2 py-0.5 font-mono text-[8px] font-bold text-white tracking-wider uppercase shadow-xs">
                                    SELESAI
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: Proses Pemeriksaan Otomatis Berjalan -->
                <div
                    class="lg:col-span-7 rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-2xl flex flex-col justify-between"
                >
                    <!-- Header -->
                    <div>
                        <div class="flex items-center justify-between gap-2 flex-wrap pb-2 border-b border-slate-100">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 border border-blue-100/80">
                                    <CheckCircle2 v-if="props.status === 'completed' || props.backendCompleted" class="h-4.5 w-4.5 text-emerald-600" />
                                    <XCircle v-else-if="props.status === 'cancelled'" class="h-4.5 w-4.5 text-slate-500" />
                                    <AlertTriangle v-else-if="props.status === 'failed'" class="h-4.5 w-4.5 text-rose-600" />
                                    <Clock v-else-if="isQueuedWaitingWorker" class="h-4.5 w-4.5 text-amber-600" />
                                    <RotateCw v-else class="h-4.5 w-4.5 animate-spin text-blue-600" />
                                </div>
                                <div>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-800 leading-tight">
                                        {{
                                            props.status === 'completed' || props.backendCompleted
                                                ? 'Pemeriksaan Selesai'
                                                : props.status === 'cancelled'
                                                  ? 'Pemeriksaan Dibatalkan'
                                                  : props.status === 'failed'
                                                    ? 'Pemeriksaan Gagal'
                                                    : 'Proses Pemeriksaan Otomatis Berjalan'
                                        }}
                                    </h3>
                                    <p class="text-[11px] text-slate-500 leading-tight">
                                        {{ stageDescription }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Overall Progress Section -->
                        <div class="mt-3.5 space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-bold">
                                <span class="text-slate-600 font-semibold text-[10.5px]">
                                    <template v-if="isQueuedWaitingWorker">
                                        STATUS • <strong class="text-amber-700 font-bold">Menunggu worker memproses pemeriksaan.</strong>
                                    </template>
                                    <template v-else-if="props.status === 'cancelled'">
                                        STATUS • <strong class="text-slate-700 font-bold">Pemeriksaan dibatalkan</strong>
                                    </template>
                                    <template v-else-if="props.status === 'failed'">
                                        STATUS • <strong class="text-rose-700 font-bold">Pemeriksaan gagal</strong>
                                    </template>
                                    <template v-else-if="props.status === 'completed' || props.backendCompleted">
                                        STATUS • <strong class="text-emerald-700 font-bold">Pemeriksaan selesai • 8 dari 8 tahapan selesai</strong>
                                    </template>
                                    <template v-else>
                                        KEMAJUAN KESELURUHAN • <strong class="text-slate-900">{{ currentStepIndex }} dari 8 tahapan</strong>
                                    </template>
                                </span>
                                <span class="font-mono font-black text-blue-600 text-xs sm:text-sm">
                                    {{ scanProgress }}%
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 p-0.5 border border-slate-200/60">
                                <div
                                    class="h-full rounded-full transition-all duration-300 shadow-xs"
                                    :class="[
                                        props.status === 'cancelled'
                                            ? 'bg-slate-400'
                                            : props.status === 'failed'
                                              ? 'bg-rose-500'
                                              : 'bg-gradient-to-r from-blue-600 to-indigo-600',
                                    ]"
                                    :style="{ width: `${scanProgress}%` }"
                                ></div>
                            </div>
                        </div>

                        <!-- 8 Detailed Pipeline Step Cards -->
                        <div class="mt-3.5 space-y-1.5 max-h-[310px] overflow-y-auto pr-1">
                            <div
                                v-for="step in pipelineSteps"
                                :key="step.id"
                                :class="[
                                    'flex items-center justify-between rounded-xl p-2.5 text-xs transition-all border',
                                    scanProgress >= step.threshold || props.status === 'completed' || props.backendCompleted
                                        ? 'border-emerald-200/80 bg-emerald-50/40 text-emerald-950'
                                        : (currentStepIndex === step.id && props.status === 'processing')
                                          ? 'border-blue-400 bg-blue-50/70 text-blue-950 shadow-xs ring-1 ring-blue-300'
                                          : 'border-slate-100 bg-slate-50/40 text-slate-400 opacity-60',
                                ]"
                            >
                                <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                    <div class="shrink-0">
                                        <CheckCircle2
                                            v-if="scanProgress >= step.threshold || props.status === 'completed' || props.backendCompleted"
                                            class="h-4 w-4 text-emerald-600"
                                        />
                                        <Loader2
                                            v-else-if="currentStepIndex === step.id && props.status === 'processing'"
                                            class="h-4 w-4 animate-spin text-blue-600"
                                        />
                                        <div
                                            v-else
                                            class="h-3.5 w-3.5 rounded-full border border-slate-300 bg-white"
                                        ></div>
                                    </div>
                                    <div class="min-w-0 truncate">
                                        <div class="font-bold flex items-center gap-1.5 text-[11.5px]">
                                            <span>{{ step.id }}. {{ step.title }}</span>
                                            <span
                                                v-if="currentStepIndex === step.id && props.status === 'processing' && scanProgress < step.threshold"
                                                class="rounded bg-blue-600 px-1.5 py-0.2 font-mono text-[8px] font-black text-white tracking-wider uppercase"
                                            >
                                                PROSES
                                            </span>
                                        </div>
                                        <div class="text-[10px] truncate opacity-80 mt-0.5">
                                            {{
                                                scanProgress >= step.threshold || props.status === 'completed' || props.backendCompleted
                                                    ? step.desc()
                                                    : (currentStepIndex === step.id && props.status === 'processing')
                                                      ? step.inProgressDesc
                                                      : isQueuedWaitingWorker
                                                        ? 'Dalam antrean • Menunggu worker'
                                                        : 'Dalam antrean • Menunggu giliran evaluasi'
                                            }}
                                        </div>
                                    </div>
                                </div>

                                <span class="font-mono text-[10px] font-bold shrink-0">
                                    {{
                                        scanProgress >= step.threshold || props.status === 'completed' || props.backendCompleted
                                            ? '100%'
                                            : (currentStepIndex === step.id && props.status === 'processing')
                                              ? `${scanProgress}%`
                                              : 'Antre'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Queued / Cancelled / Error Alert Banner -->
                    <div
                        v-if="isQueuedWaitingWorker"
                        class="mt-3 rounded-xl border border-amber-200 bg-amber-50/70 p-2.5 text-xs text-amber-900 flex items-center gap-2.5"
                    >
                        <Clock class="h-4 w-4 text-amber-600 shrink-0" />
                        <div>
                            <span class="font-bold">Dalam Antrean Pemeriksaan</span>
                            <p class="text-[10.5px] text-amber-800">
                                Menunggu worker memproses pemeriksaan di latar belakang. Jalankan <code>php artisan queue:work</code> jika di lingkungan lokal.
                            </p>
                        </div>
                    </div>
                    <div
                        v-else-if="props.status === 'cancelled'"
                        class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-xs text-slate-700 flex items-center gap-2.5"
                    >
                        <XCircle class="h-4 w-4 text-slate-500 shrink-0" />
                        <div>
                            <span class="font-bold">Pemeriksaan Dibatalkan</span>
                            <p class="text-[10.5px] text-slate-600">
                                Pemeriksaan telah dihentikan.
                            </p>
                        </div>
                    </div>
                    <div
                        v-else-if="props.status === 'failed' && props.errorMessage"
                        class="mt-3 rounded-xl border border-rose-300 bg-rose-50 p-2.5 text-xs text-rose-900 flex items-center gap-2.5"
                    >
                        <AlertTriangle class="h-4 w-4 text-rose-600 shrink-0" />
                        <div>
                            <span class="font-bold">Pemeriksaan Gagal</span>
                            <p class="text-[10.5px] text-rose-800">{{ props.errorMessage }}</p>
                        </div>
                    </div>

                    <!-- Footer Section -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-1.5 text-[10.5px] text-slate-500">
                            <Info class="h-3.5 w-3.5 text-blue-500 shrink-0" />
                            <span>Pemeriksaan berjalan di latar belakang. Anda bebas membuka menu lain kapan saja.</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="emit('dismiss')"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-all cursor-pointer"
                            >
                                <span>Lanjutkan di Background</span>
                            </button>
                            <button
                                type="button"
                                @click="handleCancel"
                                :disabled="props.status === 'cancelled' || props.status === 'completed' || props.backendCompleted"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 shadow-2xs hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition-all cursor-pointer disabled:opacity-50"
                            >
                                <XCircle class="h-3.5 w-3.5 text-slate-400" />
                                <span>{{ props.status === 'cancelled' ? 'DIBATALKAN' : 'BATALKAN PEMERIKSAAN' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
@keyframes scanLaser {
    0% {
        top: 2%;
    }
    50% {
        top: 94%;
    }
    100% {
        top: 2%;
    }
}

.scanner-beam {
    animation: scanLaser 2.8s ease-in-out infinite;
}
</style>
