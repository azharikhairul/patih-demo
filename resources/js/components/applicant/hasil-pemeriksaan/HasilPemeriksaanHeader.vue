<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowLeft,
    FileText,
    Printer,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { LaporanHasil } from '@/data/mockHasilPemeriksaan';

defineProps<{
    report: LaporanHasil;
}>();

const emit = defineEmits<{
    (e: 'scrollToTable'): void;
    (e: 'printReport'): void;
}>();
</script>

<template>
    <div class="space-y-2.5">
        <!-- Top bar: Breadcrumb & Badges & Action Buttons -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <!-- Left: Breadcrumbs & Badges -->
            <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 border-slate-300 bg-white text-xs font-semibold text-slate-900 shadow-2xs hover:bg-slate-50 shrink-0"
                    as-child
                >
                    <Link :href="`/applicant/dokumen/${report.id}`">
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Kembali ke Detail Dokumen</span>
                        <span class="sm:hidden">Kembali</span>
                    </Link>
                </Button>
                <span class="text-xs text-slate-300 shrink-0">/</span>
                <span
                    class="rounded bg-[#02549a] px-2 py-0.5 font-mono text-xs font-bold text-white shadow-2xs shrink-0 whitespace-nowrap"
                >
                    {{ report.docCode }}
                </span>
                <span class="font-mono text-xs font-semibold text-slate-500 shrink-0 whitespace-nowrap">
                    Versi: {{ report.versi }}
                </span>
                <span class="rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-xs font-semibold text-slate-700 shadow-2xs">
                    Skor: {{ report.skorKepatuhan }}%
                </span>
                <!-- Status Badge -->
                <span
                    class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold shadow-2xs shrink-0"
                    :class="
                        report.status === 'Selesai'
                            ? 'bg-emerald-50 text-emerald-800 border-emerald-200/80'
                            : 'bg-rose-50 text-rose-800 border-rose-200/80'
                    "
                >
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="
                            report.status === 'Selesai'
                                ? 'bg-emerald-500'
                                : 'bg-rose-500'
                        "
                    />
                    {{
                        report.status === 'Selesai'
                            ? 'Lolos Standar BPS'
                            : 'Perlu Revisi Format'
                    }}
                </span>
            </div>

            <!-- Right: Action Buttons & Navigation -->
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 border-slate-300 bg-white text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50"
                    @click="emit('scrollToTable')"
                >
                    <ArrowDown class="h-3.5 w-3.5 text-slate-600" />
                    <span>Tabel Rincian</span>
                </Button>

                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 gap-1.5 border-slate-300 bg-white text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 cursor-pointer"
                    @click="emit('printReport')"
                >
                    <Printer class="h-3.5 w-3.5 text-slate-600" />
                    <span class="hidden sm:inline">Cetak</span>
                </Button>
            </div>
        </div>

        <!-- Judul Dokumen -->
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-snug tracking-tight">
            {{ report.judul }}
        </h1>

        <!-- Catatan Petugas Pemeriksa (Hanya ditampilkan jika ada) -->
        <div
            v-if="report.catatanPetugas"
            class="rounded-xl border border-slate-200/90 bg-white p-3 sm:p-3.5 shadow-2xs space-y-1"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-900">
                    <FileText class="h-3.5 w-3.5 text-slate-700 shrink-0" />
                    <span>Catatan Petugas Pemeriksa:</span>
                </div>
                <span class="text-[11px] font-medium text-slate-500 truncate" :title="report.petugas">
                    {{ report.petugas }}
                </span>
            </div>
            <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed pl-3 border-l-2 border-slate-900">
                {{ report.catatanPetugas }}
            </p>
        </div>
    </div>
</template>
