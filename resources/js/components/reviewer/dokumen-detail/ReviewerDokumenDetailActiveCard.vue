<script setup lang="ts">
import {
    Download,
    FileCheck2,
    FileText,
    MessageSquare,
    UserCheck,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { VersiDokumen } from '@/types/documentDetail';

defineProps<{
    currentVersion: VersiDokumen;
    getStatusBadge: (status: string) => {
        badgeClass: string;
        dotClass: string;
        badgeText: string;
    };
    getDownloadUrl: (ver: VersiDokumen) => string;
}>();
</script>

<template>
    <!-- File Detail Body -->
    <div class="p-3.5 sm:p-5 md:p-6 lg:p-7 space-y-4 sm:space-y-5 bg-white">
            <!-- Top Subheader & Status Badge -->
            <div class="flex items-center justify-between pb-1">
                <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <FileText class="h-3.5 w-3.5 text-slate-600" />
                    <span>Berkas Naskah Terpilih</span>
                </h2>
                <span
                    class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 font-mono text-xs font-semibold shadow-2xs"
                    :class="getStatusBadge(currentVersion.status).badgeClass"
                >
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="getStatusBadge(currentVersion.status).dotClass"
                    />
                    {{ getStatusBadge(currentVersion.status).badgeText }}
                </span>
            </div>

            <!-- File Information Header & Download Button -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 sm:pb-3.5 border-b border-slate-200/90">
                <div class="flex items-center gap-3 sm:gap-3.5 min-w-0">
                    <div
                        class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-blue-100 bg-blue-50 text-[#02549a] shadow-2xs"
                    >
                        <FileText class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h3 class="truncate text-xs sm:text-base font-bold text-slate-900 leading-snug">
                            {{ currentVersion.nama_file }}
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                            Versi Terpilih:
                            <span class="font-bold text-slate-800 font-mono">{{ currentVersion.versi }}</span>
                            • Diunggah {{ currentVersion.waktu_upload }}
                        </p>
                    </div>
                </div>

                <!-- Action Button: Unduh PDF -->
                <div class="shrink-0 self-start sm:self-auto">
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 rounded-lg border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-2xs"
                        as-child
                    >
                        <a
                            :href="getDownloadUrl(currentVersion)"
                            target="_blank"
                            download
                        >
                            <Download class="h-3.5 w-3.5 text-slate-500" />
                            <span>Unduh PDF</span>
                        </a>
                    </Button>
                </div>
            </div>

            <!-- Spesifikasi Teknis Berkas & Status Persiapan -->
            <div class="grid grid-cols-2 sm:grid-cols-6 gap-2.5 sm:gap-3.5 py-2.5 sm:py-3.5 border-b border-slate-200/90 text-xs">
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Format</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5 uppercase">
                        {{ currentVersion.tipe }}
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Ukuran Berkas</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">
                        {{ currentVersion.ukuran }}
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Jumlah Halaman</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">
                        {{ currentVersion.halaman }}
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Status Persiapan</span>
                    <p class="font-bold text-xs sm:text-sm mt-0.5 flex items-center gap-1">
                        <span
                            v-if="currentVersion.preprocessing_status === 'ready'"
                            class="text-emerald-700 font-semibold"
                        >
                            Siap diperiksa
                        </span>
                        <span
                            v-else-if="currentVersion.preprocessing_status === 'processing'"
                            class="text-blue-700 font-semibold"
                        >
                            Menyiapkan ({{ currentVersion.preprocessing_progress ?? 0 }}%)
                        </span>
                        <span
                            v-else-if="currentVersion.preprocessing_status === 'pending'"
                            class="text-amber-700 font-semibold"
                        >
                            Menunggu persiapan
                        </span>
                        <span
                            v-else-if="currentVersion.preprocessing_status === 'failed'"
                            class="text-rose-700 font-semibold"
                        >
                            Persiapan gagal
                        </span>
                        <span
                            v-else-if="currentVersion.preprocessing_status === 'cancelled'"
                            class="text-slate-600 font-semibold"
                        >
                            Dibatalkan
                        </span>
                        <span v-else class="text-slate-700 font-semibold">
                            -
                        </span>
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Pemeriksa</span>
                    <p
                        class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5 truncate flex items-center gap-1"
                        :title="currentVersion.pemeriksa || 'Belum diperiksa'"
                    >
                        <UserCheck class="h-3.5 w-3.5 text-sky-600 shrink-0" />
                        <span :class="!currentVersion.pemeriksa || currentVersion.pemeriksa === 'Belum diperiksa' ? 'text-slate-400 font-normal italic' : 'text-slate-900'">
                            {{ currentVersion.pemeriksa || 'Belum diperiksa' }}
                        </span>
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Pengunggah</span>
                    <p
                        class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5 truncate"
                        :title="currentVersion.pengunggah"
                    >
                        {{ currentVersion.pengunggah }}
                    </p>
                </div>
            </div>

            <!-- Statistik Hasil Temuan Pemeriksaan (Jika Ada) -->
            <div
                v-if="currentVersion.stats && (currentVersion.stats.total > 0 || (currentVersion.stats.kritis ?? 0) + (currentVersion.stats.mayor ?? 0) + (currentVersion.stats.minor ?? 0) > 0)"
                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 sm:p-4 space-y-2.5"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <FileCheck2 class="h-3.5 w-3.5 text-slate-600" />
                        <span>Hasil Evaluasi Aturan ({{ currentVersion.versi }})</span>
                    </span>
                    <span
                        v-if="currentVersion.stats.score !== undefined"
                        class="rounded-md bg-white border border-slate-200 px-2.5 py-1 font-mono text-xs font-bold text-slate-800 shadow-2xs flex items-center gap-1.5"
                    >
                        <span class="text-[10px] text-slate-500 font-sans uppercase font-semibold">Observed Compliant Rate:</span>
                        <span class="text-emerald-700 text-sm font-black">{{ currentVersion.stats.score }}%</span>
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-center text-xs">
                    <div class="rounded-lg bg-rose-50/80 border border-rose-200/80 p-2 text-rose-800">
                        <span class="block text-base font-bold text-rose-700">{{ currentVersion.stats.kritis ?? 0 }}</span>
                        <span class="text-[10px] uppercase font-semibold">Kritis</span>
                    </div>
                    <div class="rounded-lg bg-amber-50/80 border border-amber-200/80 p-2 text-amber-800">
                        <span class="block text-base font-bold text-amber-700">{{ currentVersion.stats.mayor ?? 0 }}</span>
                        <span class="text-[10px] uppercase font-semibold">Mayor</span>
                    </div>
                    <div class="rounded-lg bg-blue-50/80 border border-blue-200/80 p-2 text-blue-800">
                        <span class="block text-base font-bold text-blue-700">{{ currentVersion.stats.minor ?? 0 }}</span>
                        <span class="text-[10px] uppercase font-semibold">Minor</span>
                    </div>
                </div>
            </div>

            <!-- Keterangan dari Pengaju -->
            <div
                v-if="currentVersion.keterangan && currentVersion.keterangan !== '-'"
                class="space-y-1 pt-0.5"
            >
                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wider">
                    <MessageSquare class="h-3.5 w-3.5 text-slate-400" />
                    <span>Keterangan dari Pengaju:</span>
                </div>
                <div class="border-l-2 border-slate-300 pl-3 py-0.5">
                    <p class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed italic">
                        "{{ currentVersion.keterangan }}"
                    </p>
                </div>
            </div>
        </div>
</template>
