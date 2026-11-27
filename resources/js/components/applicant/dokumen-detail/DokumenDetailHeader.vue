<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, FileCheck2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { DetailDokumenData, VersiDokumen } from '@/types/documentDetail';

defineProps<{
    docData: DetailDokumenData;
    currentVersion: VersiDokumen;
    canUploadRevision?: boolean;
}>();
</script>

<template>
    <div class="space-y-2">
        <!-- Top Row: Navigation Button, Code Badge, Version & Contextual Actions -->
        <div class="flex flex-col gap-2.5 sm:flex-row mb-6 sm:items-center sm:justify-between">
            <!-- Left: Navigation Button / Code / Version -->
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 border-slate-300 bg-white text-xs font-semibold text-slate-900 shadow-2xs hover:bg-slate-50 shrink-0"
                    as-child
                >
                    <Link href="/applicant/dokumen">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Kembali ke Dokumen Saya</span>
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

            <!-- Right: Contextual Actions Only -->
            <div
                v-if="
                    currentVersion.status === 'Perlu Perbaikan' ||
                    currentVersion.status === 'Selesai' ||
                    canUploadRevision
                "
                class="hidden sm:flex shrink-0 items-center gap-2"
            >
                <Button
                    v-if="
                        currentVersion.status === 'Perlu Perbaikan' ||
                        currentVersion.status === 'Selesai'
                    "
                    size="sm"
                    class="h-8 gap-1.5 rounded-lg bg-[#02549a] px-3 text-xs font-semibold text-white shadow-xs hover:bg-[#01417a]"
                    as-child
                >
                    <Link
                        :href="`/applicant/dokumen/${docData.id}/hasil?versi=${currentVersion.versi}`"
                    >
                        <FileCheck2 class="h-3.5 w-3.5" />
                        <span>Hasil Pemeriksaan</span>
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Document Title -->
        <h1
            class="text-sm sm:text-base md:text-2xl font-bold text-slate-900 leading-snug tracking-tight"
        >
            {{ docData.judul }}
        </h1>
    </div>
</template>
