<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Eye, GitCompare, Loader2, Play, RotateCcw } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { DetailDokumenData, VersiDokumen } from '@/types/documentDetail';

defineProps<{
    docData: DetailDokumenData;
    currentVersion: VersiDokumen;
    isAnalyzingAi: boolean;
    isPreprocessing?: boolean;
    getWorkspaceUrl: (ver: VersiDokumen) => string;
}>();

const emit = defineEmits<{
    (e: 'startInspection'): void;
    (e: 'preprocessNow'): void;
}>();
</script>

<template>
    <div class="space-y-2">
        <!-- Top Row: Navigation Button, Code Badge, Version & Contextual Actions -->
        <div class="flex flex-col gap-2.5 sm:flex-row mb-4 sm:items-center sm:justify-between">
            <!-- Left: Navigation Button / Code / Version -->
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 border-slate-300 bg-white text-xs font-semibold text-slate-800 shadow-2xs hover:bg-slate-50 shrink-0"
                    as-child
                >
                    <Link href="/reviewer/dokumen">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Kembali ke Dokumen Masuk</span>
                        <span class="sm:hidden">Kembali</span>
                    </Link>
                </Button>
                <span class="text-xs text-slate-300 shrink-0">/</span>
                <span
                    class="rounded bg-[#02549a] px-2 py-0.5 font-mono text-xs font-bold text-white shadow-2xs shrink-0 whitespace-nowrap"
                >
                    {{ docData.docCode }}
                </span>
                <span class="font-mono text-xs font-semibold text-slate-500 shrink-0 whitespace-nowrap">
                    Versi: {{ currentVersion.versi }}
                </span>
            </div>

            <!-- Right: Contextual Action Buttons -->
            <div class="hidden sm:flex shrink-0 items-center gap-2">
                <!-- Button Bandingkan Versi (when multiple versions exist) -->
                <Button
                    v-if="docData.riwayat_versi && docData.riwayat_versi.length >= 2"
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 rounded-lg border-blue-200 bg-blue-50/80 px-2.5 text-xs font-semibold text-blue-700 shadow-2xs hover:bg-blue-100 hover:border-blue-300 transition-all"
                    as-child
                >
                    <Link :href="`/reviewer/dokumen/${docData.id}/bandingkan`">
                        <GitCompare class="h-3.5 w-3.5" />
                        <span>Bandingkan Versi</span>
                        <span
                            class="rounded-full bg-blue-200/90 px-1.5 py-0.2 font-mono text-[9px] font-bold text-blue-900"
                        >
                            {{ docData.riwayat_versi.length }}
                        </span>
                    </Link>
                </Button>

                <!-- Tombol Persiapan Langsung jika status pending / failed -->
                <Button
                    v-if="currentVersion.status === 'Menunggu Pemeriksaan' && (currentVersion.preprocessing_status === 'pending' || currentVersion.preprocessing_status === 'failed')"
                    size="sm"
                    class="h-8 gap-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-xs font-semibold text-white shadow-xs transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    :disabled="isPreprocessing"
                    :title="currentVersion.preprocessing_status === 'failed' ? 'Coba ulang proses persiapan dokumen' : 'Jalankan persiapan dokumen sekarang secara langsung tanpa menunggu antrean'"
                    @click="emit('preprocessNow')"
                >
                    <Loader2 v-if="isPreprocessing" class="h-3.5 w-3.5 animate-spin" />
                    <RotateCcw v-else-if="currentVersion.preprocessing_status === 'failed'" class="h-3.5 w-3.5" />
                    <Play v-else class="h-3.5 w-3.5 fill-current" />
                    <span>
                        {{
                            isPreprocessing
                                ? 'Menyiapkan Dokumen...'
                                : currentVersion.preprocessing_status === 'failed'
                                  ? 'Coba Ulang Persiapan'
                                  : 'Mulai Persiapan Dokumen'
                        }}
                    </span>
                </Button>

                <!-- Tombol Pemeriksaan / Workspace (Tunggal & Terpadu) -->
                <Button
                    v-else-if="currentVersion.status === 'Menunggu Pemeriksaan'"
                    size="sm"
                    class="h-8 gap-1.5 rounded-lg bg-[#02549a] px-3.5 text-xs font-semibold text-white shadow-xs hover:bg-[#01417a] transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                    :disabled="isAnalyzingAi || !currentVersion.can_inspect || currentVersion.preprocessing_status !== 'ready'"
                    :title="
                        currentVersion.preprocessing_status === 'processing'
                            ? `Dokumen sedang dipersiapkan (${currentVersion.preprocessing_progress ?? 0}% - ${currentVersion.preprocessing_stage || 'Proses ekstraksi'})`
                            : currentVersion.preprocessing_status === 'pending'
                              ? 'Dokumen sedang menunggu antrean persiapan.'
                              : currentVersion.preprocessing_status === 'failed'
                                ? `Persiapan dokumen gagal: ${currentVersion.preprocessing_error || 'Periksa detail file.'}`
                                : currentVersion.preprocessing_status === 'cancelled'
                                  ? 'Persiapan dokumen dibatalkan.'
                                  : 'Mulai pemeriksaan kepatuhan dokumen publikasi BPS'
                    "
                    @click="emit('startInspection')"
                >
                    <Loader2 v-if="isAnalyzingAi || currentVersion.preprocessing_status === 'processing'" class="h-3.5 w-3.5 animate-spin" />
                    <Play v-else class="h-3.5 w-3.5 fill-current" />
                    <span>
                        {{
                            isAnalyzingAi
                                ? 'Memeriksa Dokumen...'
                                : currentVersion.preprocessing_status === 'processing'
                                  ? `Menyiapkan Dokumen (${currentVersion.preprocessing_progress ?? 0}%)`
                                  : currentVersion.preprocessing_status === 'pending'
                                    ? 'Menunggu Persiapan...'
                                    : currentVersion.preprocessing_status === 'failed'
                                      ? 'Persiapan Gagal'
                                      : currentVersion.preprocessing_status === 'cancelled'
                                        ? 'Persiapan Dibatalkan'
                                        : 'Mulai Pemeriksaan'
                        }}
                    </span>
                </Button>

                <Button
                    v-else
                    size="sm"
                    class="h-8 gap-1.5 rounded-lg bg-[#02549a] px-3.5 text-xs font-semibold text-white shadow-xs hover:bg-[#01417a]"
                    as-child
                >
                    <Link :href="getWorkspaceUrl(currentVersion)">
                        <Eye class="h-3.5 w-3.5" />
                        <span>Buka Workspace</span>
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Document Title & Submitter Metadata -->
        <div class="space-y-1">
            <h1 class="text-sm sm:text-base md:text-2xl font-bold text-slate-900 leading-snug tracking-tight">
                {{ docData.judul }}
            </h1>
            <p class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5">
                <span>Diajukan oleh:</span>
                <strong class="font-semibold text-slate-800">{{ docData.pengaju_nama }}</strong>
                <span v-if="docData.pengaju_email" class="text-slate-400">
                    ({{ docData.pengaju_email }})
                </span>
                <span class="text-slate-300">•</span>
                <span>Diterima pada {{ docData.tanggal_pengajuan }}</span>
            </p>
        </div>
    </div>
</template>
