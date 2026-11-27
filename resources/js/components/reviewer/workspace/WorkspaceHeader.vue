<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckSquare,
    Clock,
    FileText,
    GitCompare,
    Loader2,
    PlusCircle,
    Sparkles,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    docTitle: string;
    docVersion?: string | number;
    docId: string | number;
    hasMultipleVersions: boolean;
    currentVersionNumber: number | string;
    availableVersions: Array<{
        versi: number;
        versiLabel: string;
        status: string;
        workspace_url: string;
        preprocessing_status?: string;
        preprocessing_progress?: number;
        can_inspect?: boolean;
    }>;
    observedCompliantRate: number | string;
    isValidEvaluation?: boolean;
    sesuaiCount: number;
    tidakSesuaiCount: number;
    verifikasiCount: number;
    aturanNonaktifCount?: number;
    belumDievaluasiCount?: number;
    isAiAnalyzing: boolean;
    isScanning: boolean;
    totalItemsCount: number;
    hasIssues: boolean;
    canFinalize?: boolean;
    finalizeDisabledReason?: string;
    inspectionStatus?: string;
    aiUnavailableCount?: number;
    aiStatus?: {
        text_available?: boolean;
        all_exhausted?: boolean;
        unavailable_rules_count?: number;
        message?: string;
    };
    preprocessingStatus?: string;
    preprocessingProgress?: number;
    preprocessingStage?: string | null;
    preprocessingError?: string | null;
    canInspect?: boolean;
    pubcheckData?: {
        pub_name?: string;
        filename?: string;
        total_pages?: number;
        is_kda?: boolean;
        findings?: any[];
        stages?: Record<string | number, any>;
        stats?: {
            total_findings: number;
            kritis: number;
            mayor: number;
            minor: number;
        };
    } | null;
}>();

const emit = defineEmits<{
    (e: 'switchVersion', version: string | number): void;
    (e: 'runAiInspection'): void;
    (e: 'openAdditionalAiModal'): void;
    (e: 'openFinalizeModal'): void;
}>();
</script>

<template>
    <!-- Top App Navbar Header -->
    <header
        class="border-sidebar-border z-20 flex h-12 shrink-0 items-center justify-between border-b bg-white px-4"
    >
        <!-- Left Info: Back Button, Title, Document Badges, Version Switcher -->
        <div class="flex min-w-0 items-center gap-2.5">
            <Link
                href="/reviewer/dokumen"
                class="flex h-7 w-7 items-center justify-center rounded-lg text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900"
                title="Kembali ke Dokumen Masuk"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
            </Link>

            <div class="flex min-w-0 items-center gap-2">
                <FileText class="h-3.5 w-3.5 shrink-0 text-blue-600" />
                <h1
                    class="max-w-xs truncate text-xs font-bold text-neutral-900 md:max-w-md lg:max-w-lg"
                >
                    {{ docTitle }}
                </h1>
            </div>

            <!-- Version Switcher Dropdown (when multiple versions exist) -->
            <div v-if="hasMultipleVersions" class="flex items-center gap-1">
                <span class="text-neutral-300">/</span>
                <select
                    :value="currentVersionNumber"
                    @change="emit('switchVersion', ($event.target as HTMLSelectElement).value)"
                    class="h-6.5 cursor-pointer rounded-md border border-neutral-200 bg-neutral-50 px-2 font-mono text-[11px] font-bold text-neutral-800 hover:bg-white hover:border-neutral-300 focus:outline-hidden"
                    title="Pilih Versi Dokumen untuk Diperiksa"
                >
                    <option v-for="v in availableVersions" :key="v.versi" :value="v.versi">
                        {{ v.versiLabel }} • {{ v.status }}
                        <template v-if="v.preprocessing_status && v.preprocessing_status !== 'ready'">
                            ({{ v.preprocessing_status === 'processing' ? `Menyiapkan ${v.preprocessing_progress ?? 0}%` : v.preprocessing_status }})
                        </template>
                    </option>
                </select>
            </div>
            <div v-else class="hidden items-center gap-1.5 sm:flex">
                <span
                    class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-700 font-mono"
                >
                    {{ docVersion }}
                </span>
            </div>
        </div>

        <!-- Right Info: Comparison Mode Button, Summary Stats & Finalize Action Button -->
        <div class="flex shrink-0 items-center gap-2">
            <!-- Button Bandingkan Versi (when multiple versions exist) -->
            <Button
                v-if="hasMultipleVersions"
                variant="outline"
                size="sm"
                as-child
                class="flex h-7.5 cursor-pointer items-center gap-1.5 rounded-lg border-blue-200 bg-blue-50/80 px-2.5 text-[11px] font-semibold text-blue-700 shadow-2xs transition-all hover:bg-blue-100 hover:border-blue-300"
                title="Buka halaman perbandingan revisi naskah"
            >
                <Link :href="`/reviewer/dokumen/${docId}/bandingkan`">
                    <GitCompare class="h-3.5 w-3.5" />
                    <span>Bandingkan Versi</span>
                    <span class="rounded-full bg-blue-200/90 px-1.5 py-0.2 font-mono text-[9px] font-bold text-blue-900">
                        {{ availableVersions.length }} Versi
                    </span>
                </Link>
            </Button>

            <!-- Preprocessing State Indicator Badge (if not ready) -->
            <div
                v-if="preprocessingStatus && preprocessingStatus !== 'ready'"
                class="hidden sm:flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-bold shadow-2xs"
                :class="[
                    preprocessingStatus === 'processing'
                        ? 'border-blue-300 bg-blue-50 text-blue-800'
                        : preprocessingStatus === 'pending'
                          ? 'border-amber-300 bg-amber-50 text-amber-800'
                          : preprocessingStatus === 'failed'
                            ? 'border-rose-300 bg-rose-50 text-rose-800'
                            : 'border-slate-300 bg-slate-50 text-slate-700'
                ]"
                :title="
                    preprocessingStatus === 'processing'
                        ? `Menyiapkan berkas: ${preprocessingProgress ?? 0}% • ${preprocessingStage || 'Ekstraksi dokumen'}`
                        : preprocessingStatus === 'pending'
                          ? 'Dokumen sedang dalam antrean persiapan.'
                          : preprocessingStatus === 'failed'
                            ? `Persiapan gagal: ${preprocessingError || 'Periksa berkas'}`
                            : 'Persiapan dibatalkan.'
                "
            >
                <Loader2 v-if="preprocessingStatus === 'processing'" class="h-3.5 w-3.5 animate-spin text-blue-600" />
                <Clock v-else-if="preprocessingStatus === 'pending'" class="h-3.5 w-3.5 text-amber-600" />
                <AlertTriangle v-else class="h-3.5 w-3.5 text-rose-600" />
                <span class="tracking-wide uppercase text-[10px]">
                    {{
                        preprocessingStatus === 'processing'
                            ? `MENYIAPKAN (${preprocessingProgress ?? 0}%)`
                            : preprocessingStatus === 'pending'
                              ? 'MENUNGGU PERSIAPAN'
                              : preprocessingStatus === 'failed'
                                ? 'PERSIAPAN GAGAL'
                                : 'PERSIAPAN DIBATALKAN'
                    }}
                </span>
            </div>

            <!-- Status Pills Sesuai PubCheck 3 (9 Tahapan & Temuan Riil PyMuPDF) -->
            <div
                v-if="pubcheckData"
                class="hidden items-center gap-1.5 rounded-xl border border-neutral-200/80 bg-neutral-50 p-1 text-[11px] xl:flex"
            >
                <div class="px-2 py-0.5 text-center" title="Total Temuan Audit PyMuPDF Pedoman BPS 2023">
                    <span class="block text-[8px] font-bold tracking-wider text-blue-700 uppercase">TOTAL TEMUAN</span>
                    <span class="font-mono text-xs font-black text-blue-900">{{ pubcheckData.stats?.total_findings ?? (pubcheckData.findings?.length || 0) }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center" title="Temuan Kritis (Blocker Publikasi)">
                    <span class="block text-[8px] font-bold tracking-wider text-rose-600 uppercase">KRITIS</span>
                    <span class="font-mono text-xs font-bold text-rose-600">{{ pubcheckData.stats?.kritis ?? 0 }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center" title="Temuan Mayor (Perlu Tindak Lanjut)">
                    <span class="block text-[8px] font-bold tracking-wider text-amber-600 uppercase">MAYOR</span>
                    <span class="font-mono text-xs font-bold text-amber-600">{{ pubcheckData.stats?.mayor ?? 0 }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center" title="Temuan Minor (Saran Perbaikan / Redaksional)">
                    <span class="block text-[8px] font-bold tracking-wider text-sky-600 uppercase">MINOR</span>
                    <span class="font-mono text-xs font-bold text-sky-600">{{ pubcheckData.stats?.minor ?? 0 }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center" title="Cakupan Tahapan Audit Pedoman BPS 2023">
                    <span class="block text-[8px] font-bold tracking-wider text-emerald-600 uppercase">STANDAR</span>
                    <span class="font-mono text-xs font-bold text-emerald-600">9 Tahap</span>
                </div>
            </div>

            <!-- Fallback Status Pills (Jika PubCheck data belum dimuat) -->
            <div
                v-else
                class="hidden items-center gap-1.5 rounded-xl border border-neutral-200/80 bg-neutral-50 p-1 text-[11px] xl:flex"
            >
                <div class="px-2 py-0.5 text-center" title="Observed Compliant Rate = compliant / (compliant + not_compliant)">
                    <span
                        class="block text-[8px] font-bold tracking-wider text-blue-600 uppercase"
                        >OBSERVED COMPLIANT RATE</span
                    >
                    <span
                        class="font-mono text-xs font-black text-blue-900"
                        >{{ isValidEvaluation ? `${observedCompliantRate}%` : '-' }}</span
                    >
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center">
                    <span
                        class="block text-[8px] font-bold tracking-wider text-emerald-600 uppercase"
                        >SESUAI</span
                    >
                    <span
                        class="font-mono text-xs font-bold text-emerald-600"
                        >{{ isValidEvaluation ? sesuaiCount : '-' }}</span
                    >
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center">
                    <span class="block text-[8px] font-bold tracking-wider text-rose-600 uppercase">KRITIS</span>
                    <span class="font-mono text-xs font-bold text-rose-600">{{ isValidEvaluation ? 0 : '-' }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center">
                    <span class="block text-[8px] font-bold tracking-wider text-amber-600 uppercase">MAYOR</span>
                    <span class="font-mono text-xs font-bold text-amber-600">{{ isValidEvaluation ? tidakSesuaiCount : '-' }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center">
                    <span class="block text-[8px] font-bold tracking-wider text-sky-600 uppercase">MINOR</span>
                    <span class="font-mono text-xs font-bold text-sky-600">{{ isValidEvaluation ? verifikasiCount : '-' }}</span>
                </div>
                <div class="h-5 w-px bg-neutral-200"></div>
                <div class="px-2 py-0.5 text-center" title="Aturan yang dinonaktifkan atau tidak berlaku">
                    <span
                        class="block text-[8px] font-bold tracking-wider text-slate-500 uppercase"
                        >ATURAN NONAKTIF</span
                    >
                    <span
                        class="font-mono text-xs font-bold text-slate-600"
                        >{{ isValidEvaluation ? (aturanNonaktifCount ?? belumDievaluasiCount ?? 0) : '-' }}</span
                    >
                </div>
            </div>

            <!-- Badge Status Quota / Partial AI -->
            <div
                v-if="inspectionStatus === 'PARTIAL' || (aiUnavailableCount && aiUnavailableCount > 0)"
                class="hidden sm:flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-2 py-1 text-[11px] font-bold text-amber-800 shadow-2xs"
                :title="aiStatus?.message || `AI Text Gemini tidak tersedia karena seluruh API Key mencapai quota. Sebanyak ${aiUnavailableCount} aturan memerlukan verifikasi.`"
            >
                <AlertTriangle class="h-3.5 w-3.5 text-amber-600 animate-pulse" />
                <span class="tracking-wide uppercase text-[10px]">PARTIAL</span>
                <span class="rounded bg-amber-200/90 px-1 py-0.2 text-[9px] font-extrabold text-amber-900">
                    {{ aiUnavailableCount }} AI RULES
                </span>
            </div>

            <!-- Button Jalankan / Analisis Ulang AI (Manual Reviewer Trigger) -->
            <Button
                variant="outline"
                @click="emit('runAiInspection')"
                :disabled="isAiAnalyzing || isScanning || canInspect === false || preprocessingStatus !== 'ready'"
                :title="
                    preprocessingStatus && preprocessingStatus !== 'ready'
                        ? 'Pemeriksaan belum dapat dijalankan karena persiapan dokumen belum selesai.'
                        : 'Jalankan evaluasi kepatuhan pedoman publikasi BPS'
                "
                class="flex h-7.5 cursor-pointer items-center gap-1.5 rounded-lg border-indigo-200 bg-indigo-50/80 px-2 sm:px-2.5 text-[11px] font-semibold text-indigo-700 shadow-2xs transition-all hover:bg-indigo-100 hover:border-indigo-300 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <Loader2 v-if="isAiAnalyzing" class="h-3 w-3 animate-spin text-indigo-600" />
                <span class="hidden sm:inline">
                    {{ totalItemsCount === 0 ? 'Mulai Pemeriksaan' : 'Pemeriksaan Ulang' }}
                </span>
            </Button>

            <!-- Button Pemeriksaan Tambahan AI (Evaluasi Kriteria Khusus di Luar Aturan Resmi) -->
            <!-- <Button
                variant="outline"
                @click="emit('openAdditionalAiModal')"
                :disabled="isAiAnalyzing || isScanning || canInspect === false || preprocessingStatus !== 'ready'"
                title="Periksa kriteria khusus di luar aturan resmi menggunakan AI"
                class="flex h-7.5 cursor-pointer items-center gap-1.5 rounded-lg border-purple-200 bg-purple-50/80 px-2 sm:px-2.5 text-[11px] font-semibold text-purple-700 shadow-2xs transition-all hover:bg-purple-100 hover:border-purple-300 disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <PlusCircle class="h-3 w-3 text-purple-600" />
                <span class="hidden md:inline">Kriteria Tambahan AI</span>
                <span class="md:hidden">+AI</span>
            </Button> -->

            <!-- Button Finalisasi Pemeriksaan (Dinamis Sesuai Kondisi Temuan & Validitas Evaluasi) -->
            <Button
                @click="emit('openFinalizeModal')"
                :disabled="!canFinalize || isAiAnalyzing || isScanning"
                :class="[
                    'flex h-7.5 items-center gap-1.5 rounded-lg px-2.5 sm:px-3 text-[11px] font-semibold text-white shadow-2xs transition-all',
                    !canFinalize
                        ? 'bg-neutral-400 opacity-60 cursor-not-allowed'
                        : hasIssues
                            ? 'bg-rose-600 hover:bg-rose-700 cursor-pointer'
                            : ((inspectionStatus === 'PARTIAL' || (aiUnavailableCount && aiUnavailableCount > 0))
                                ? 'bg-amber-600 hover:bg-amber-700 cursor-pointer'
                                : 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer')
                ]"
                :title="finalizeDisabledReason || 'Finalisasi hasil pemeriksaan publikasi'"
            >
                <AlertTriangle v-if="hasIssues || inspectionStatus === 'PARTIAL'" class="h-3 w-3" />
                <CheckSquare v-else class="h-3 w-3" />
                <span class="hidden sm:inline">
                    {{
                        !canFinalize
                            ? (inspectionStatus === 'FAILED'
                                ? 'Finalisasi (Gagal)'
                                : (isAiAnalyzing || inspectionStatus === 'PROCESSING'
                                    ? 'Sedang Memeriksa'
                                    : 'Finalisasi (Belum Siap)'))
                            : (hasIssues
                                ? 'Finalisasi (Perlu Perbaikan)'
                                : (inspectionStatus === 'PARTIAL'
                                    ? 'Finalisasi (Hasil Parsial)'
                                    : 'Finalisasi (Selesai)'))
                    }}
                </span>
                <span class="sm:hidden">Finalisasi</span>
            </Button>
        </div>
    </header>
</template>
