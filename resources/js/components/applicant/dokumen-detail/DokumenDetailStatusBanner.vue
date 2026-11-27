<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    Clock,
} from '@lucide/vue';
import type { VersiDokumen } from '@/types/documentDetail';

defineProps<{
    currentVersion: VersiDokumen;
}>();
</script>

<template>
    <!-- 2. APPLICANT DIRECTIVE STATUS BANNER (Full width spanning across the entire card container) -->
    <!-- Kondisi: Menunggu Pemeriksaan (Amber / Yellow) -->
    <div
        v-if="currentVersion.status === 'Menunggu Pemeriksaan'"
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
                    Naskah Berada Dalam Antrean Pemeriksaan
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Naskah tersimpan aman di sistem. Anda masih dapat memperbarui berkas sebelum giliran verifikasi oleh petugas BPS.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-amber-800 bg-amber-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Sedang Diperiksa (Blue) -->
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
                    Petugas BPS sedang meninjau kelayakan tata letak, margin, font, dan pedoman publikasi BPS.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-blue-800 bg-blue-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Perlu Perbaikan (Rose) -->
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
                    Dokumen Memerlukan Perbaikan / Revisi Format
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Ditemukan catatan ketidaksesuaian pedoman publikasi BPS. Silakan tinjau hasil evaluasi dan ajukan berkas revisi.
                </p>
            </div>
        </div>

        <span
            class="text-xs font-mono font-medium text-rose-800 bg-rose-100/80 px-2.5 py-1 rounded-md self-start sm:self-auto shrink-0"
        >
            Versi {{ currentVersion.versi }}
        </span>
    </div>

    <!-- Kondisi: Selesai Disetujui (Emerald) -->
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
                    Dokumen Telah Lolos Pemeriksaan & Disetujui 100%
                </p>
                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                    Naskah publikasi Anda telah memenuhi seluruh ketentuan Standar Publikasi BPS dan siap untuk dirilis resmi.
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
