<script setup lang="ts">
import { AlertCircle, AlertTriangle, CheckCircle2, Clock, Loader2, Play, RotateCcw, XCircle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { VersiDokumen } from '@/types/documentDetail';

defineProps<{
    currentVersion: VersiDokumen;
    isPreprocessing?: boolean;
}>();

const emit = defineEmits<{
    (e: 'preprocessNow'): void;
}>();
</script>

<template>
    <!-- 2. REVIEWER DIRECTIVE STATUS BANNER (Full width spanning across the entire card container) -->
    <!-- Kondisi Preprocessing: Menyiapkan Dokumen -->
    <div
        v-if="currentVersion.preprocessing_status === 'processing'"
        class="border-b border-blue-200 bg-blue-50/70 p-3.5 sm:p-4 md:p-5 flex flex-col gap-2.5 w-full"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3">
            <div class="flex items-center gap-3">
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#02549a] text-white shadow-2xs"
                >
                    <Loader2 class="h-4 w-4 animate-spin" />
                </div>
                <div>
                    <p class="font-bold text-xs sm:text-sm text-slate-900 flex items-center gap-2">
                        <span>Menyiapkan Dokumen</span>
                        <span class="font-mono text-xs text-blue-700 font-bold bg-blue-100 px-2 py-0.5 rounded">
                            {{ currentVersion.preprocessing_progress ?? 0 }}%
                        </span>
                    </p>
                    <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                        {{ currentVersion.preprocessing_stage || 'Sedang mengekstrak teks, metadata, dan memetakan struktur dokumen...' }}
                    </p>
                </div>
            </div>

            <span
                class="text-xs font-mono font-medium text-blue-800 bg-blue-100/90 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
            >
                Versi {{ currentVersion.versi }}
            </span>
        </div>

        <!-- Real Progress Bar -->
        <div class="w-full bg-blue-100 rounded-full h-2 overflow-hidden border border-blue-200/80">
            <div
                class="bg-[#02549a] h-2 rounded-full transition-all duration-300"
                :style="{ width: `${currentVersion.preprocessing_progress ?? 0}%` }"
            ></div>
        </div>
    </div>

    <!-- Kondisi Preprocessing: Menunggu Persiapan -->
    <div
        v-else-if="currentVersion.preprocessing_status === 'pending'"
        class="border-b border-amber-200 bg-amber-50/60 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white shadow-2xs"
            >
                <Clock class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Menunggu Persiapan Dokumen
                </p>
                <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                    Dokumen menunggu antrean ekstraksi halaman dan analisis struktur layout sebelum dapat diperiksa.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
            <Button
                type="button"
                size="sm"
                class="h-8 gap-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="isPreprocessing"
                @click="emit('preprocessNow')"
            >
                <Loader2 v-if="isPreprocessing" class="h-3.5 w-3.5 animate-spin" />
                <Play v-else class="h-3.5 w-3.5 fill-current" />
                <span>{{ isPreprocessing ? 'Menyiapkan Dokumen...' : 'Mulai Persiapan Sekarang' }}</span>
            </Button>

            <span
                class="text-xs font-mono font-medium text-amber-800 bg-amber-100 px-2.5 py-1 rounded-md"
            >
                Versi {{ currentVersion.versi }}
            </span>
        </div>
    </div>

    <!-- Kondisi Preprocessing: Gagal -->
    <div
        v-else-if="currentVersion.preprocessing_status === 'failed'"
        class="border-b border-rose-200 bg-rose-50/70 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-600 text-white shadow-2xs"
            >
                <AlertTriangle class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-rose-950">
                    Persiapan Dokumen Gagal
                </p>
                <p class="text-[11px] sm:text-xs text-rose-800 mt-0.5 font-mono">
                    {{ currentVersion.preprocessing_error || 'Gagal memproses berkas PDF. Silakan periksa kembali file naskah.' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
            <Button
                type="button"
                size="sm"
                class="h-8 gap-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="isPreprocessing"
                @click="emit('preprocessNow')"
            >
                <Loader2 v-if="isPreprocessing" class="h-3.5 w-3.5 animate-spin" />
                <RotateCcw v-else class="h-3.5 w-3.5" />
                <span>{{ isPreprocessing ? 'Menyiapkan Dokumen...' : 'Coba Ulang Persiapan' }}</span>
            </Button>

            <span
                class="text-xs font-mono font-medium text-rose-800 bg-rose-100 px-2.5 py-1 rounded-md"
            >
                Versi {{ currentVersion.versi }}
            </span>
        </div>
    </div>

    <!-- Kondisi Preprocessing: Dibatalkan -->
    <div
        v-else-if="currentVersion.preprocessing_status === 'cancelled'"
        class="border-b border-slate-200 bg-slate-50/80 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-600 text-white shadow-2xs"
            >
                <XCircle class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Persiapan Dokumen Dibatalkan
                </p>
                <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                    Proses persiapan dokumen dibatalkan.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-slate-800 bg-slate-200 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Menunggu Pemeriksaan (Preprocessing Ready) -->
    <div
        v-else-if="currentVersion.status === 'Menunggu Pemeriksaan'"
        class="border-b border-amber-100 bg-amber-50/50 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white shadow-2xs"
            >
                <Clock class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Naskah Siap Diperiksa
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Dokumen versi {{ currentVersion.versi }} telah siap. Klik "Mulai Pemeriksaan" untuk menjalankan evaluasi pedoman publikasi BPS.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-amber-800 bg-amber-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Sedang Diperiksa -->
    <div
        v-else-if="currentVersion.status === 'Sedang Diperiksa'"
        class="border-b border-blue-100 bg-blue-50/50 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#02549a] text-white shadow-2xs"
            >
                <Clock class="h-4 w-4 animate-spin" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Pemeriksaan Dokumen Sedang Berlangsung
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Pemeriksaan sedang aktif. Anda dapat melanjutkan peninjauan checklist aturan pada halaman workspace.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-blue-800 bg-blue-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Perlu Perbaikan -->
    <div
        v-else-if="currentVersion.status === 'Perlu Perbaikan'"
        class="border-b border-rose-100 bg-rose-50/50 p-3.5 sm:p-4 md:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-600 text-white shadow-2xs"
            >
                <AlertCircle class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Pemeriksaan Selesai • Perlu Perbaikan dari Pengaju
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Terdapat temuan ketidaksesuaian pedoman publikasi. Catatan evaluasi telah diteruskan kepada pihak pengaju untuk revisi.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-rose-800 bg-rose-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Selesai Disetujui -->
    <div
        v-else-if="currentVersion.status === 'Selesai'"
        class="border-b border-emerald-100 bg-emerald-50/40 p-3.5 sm:p-4 md:p-5 text-slate-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 w-full"
    >
        <div class="flex items-center gap-3">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-2xs"
            >
                <CheckCircle2 class="h-4 w-4" />
            </div>
            <div>
                <p class="font-bold text-xs sm:text-sm text-slate-900">
                    Dokumen Telah Lolos Verifikasi & Disetujui
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Seluruh aturan pedoman publikasi BPS telah terpenuhi. Dokumen siap untuk dipublikasikan.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-emerald-800 bg-emerald-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>
</template>
