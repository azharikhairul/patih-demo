<script setup lang="ts">
import {
    Download,
    FileText,
    MessageSquare,
    Pencil,
    Trash2,
    UserCheck,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { DetailDokumenData, VersiDokumen } from '@/types/documentDetail';

defineProps<{
    docData: DetailDokumenData;
    currentVersion: VersiDokumen;
    getStatusBadge: (status: string) => {
        badgeClass: string;
        dotClass: string;
        label: string;
        badgeText?: string;
        icon?: any;
    };
    canEditOrDelete: (ver: VersiDokumen) => boolean;
    getVersionNumber: (ver: VersiDokumen) => string | number;
}>();

const emit = defineEmits<{
    (e: 'openEditModal', ver: VersiDokumen): void;
    (e: 'confirmDeleteVersion', ver: VersiDokumen): void;
}>();
</script>

<template>
    <!-- Kolom Kiri: Berkas Naskah Terpilih -->
    <div class="p-3.5 sm:p-5 md:p-6 lg:p-7 space-y-4 sm:space-y-5 bg-white">
            <!-- Top Title & Status Badge -->
            <div class="flex items-center justify-between pb-1">
                <h2
                    class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5"
                >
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
                    {{ currentVersion.status }}
                </span>
            </div>

            <!-- File Information Header & Action Buttons -->
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 sm:pb-3.5 border-b border-slate-200/90"
            >
                <div class="flex items-center gap-3 sm:gap-3.5 min-w-0">
                    <div
                        class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl border border-blue-100 bg-blue-50 text-blue-600 shadow-2xs"
                    >
                        <FileText class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h3
                            class="truncate text-xs sm:text-base font-bold text-slate-900 leading-snug"
                        >
                            {{ currentVersion.nama_file }}
                        </h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                            Versi Aktif:
                            <span class="font-bold text-slate-800 font-mono">{{ currentVersion.versi }}</span>
                            • Diunggah {{ currentVersion.waktu_upload }}
                        </p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div
                    class="flex items-center gap-1.5 shrink-0 self-start sm:self-auto"
                >
                    <Button
                        v-if="canEditOrDelete(currentVersion)"
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 rounded-lg border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 hover:bg-slate-50 shadow-2xs"
                        @click="emit('openEditModal', currentVersion)"
                    >
                        <Pencil class="h-3 w-3 text-slate-500" />
                        <span>Ubah</span>
                    </Button>
                    <Button
                        v-if="canEditOrDelete(currentVersion)"
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 rounded-lg border-rose-200 bg-white px-2.5 text-xs font-medium text-rose-700 hover:bg-rose-50 shadow-2xs"
                        @click="emit('confirmDeleteVersion', currentVersion)"
                    >
                        <Trash2 class="h-3 w-3 text-rose-500" />
                        <span>Hapus</span>
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 rounded-lg border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-2xs"
                        as-child
                    >
                        <a :href="`/applicant/dokumen/${docData.id}/versi/${getVersionNumber(currentVersion)}/download`" target="_blank" download>
                            <Download class="h-3.5 w-3.5 text-slate-500" />
                            <span>Unduh Berkas</span>
                        </a>
                    </Button>
                </div>
            </div>

            <!-- Spesifikasi Teknis Berkas -->
            <div
                class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 sm:gap-4 py-2.5 sm:py-3.5 border-b border-slate-200/90 text-xs"
            >
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Format</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">{{ currentVersion.tipe }}</p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Ukuran File</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">{{ currentVersion.ukuran }}</p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Jumlah Halaman</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">{{ currentVersion.halaman }}</p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Petugas Pemeriksa</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5 flex items-center gap-1 truncate" :title="currentVersion.pemeriksa || 'Belum diperiksa'">
                        <UserCheck class="h-3.5 w-3.5 text-sky-600 shrink-0" />
                        <span :class="!currentVersion.pemeriksa || currentVersion.pemeriksa === 'Belum diperiksa' ? 'text-slate-400 font-normal italic' : 'text-slate-900'">
                            {{ currentVersion.pemeriksa || 'Belum diperiksa' }}
                        </span>
                    </p>
                </div>
                <div>
                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Unit Verifikasi</span>
                    <p class="font-bold text-slate-800 text-xs sm:text-sm mt-0.5">Subdit Publikasi BPS</p>
                </div>
            </div>

            <!-- Keterangan dari Pengaju -->
            <div
                v-if="currentVersion.keterangan"
                class="space-y-1 pt-0.5"
            >
                <div
                    class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wider"
                >
                    <MessageSquare class="h-3.5 w-3.5 text-slate-400" />
                    <span>Keterangan dari Pengaju:</span>
                </div>
                <div class="border-l-2 border-slate-300 pl-3 py-0.5">
                    <p
                        class="text-xs sm:text-sm text-slate-600 font-normal leading-relaxed italic"
                    >
                        "{{ currentVersion.keterangan }}"
                    </p>
                </div>
            </div>

            <!-- Pengunggah Info -->
            <div class="text-[11px] sm:text-xs text-slate-500 pt-0.5">
                Pengunggah Berkas:
                <strong class="text-slate-800 font-semibold">{{ currentVersion.pengunggah }}</strong>
            </div>
        </div>
</template>
