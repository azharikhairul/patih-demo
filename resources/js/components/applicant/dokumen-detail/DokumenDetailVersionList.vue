<script setup lang="ts">
import { Layers, Upload, UserCheck } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { DetailDokumenData } from '@/types/documentDetail';

defineProps<{
    docData: DetailDokumenData;
    selectedVersionIndex: number;
    canUploadRevision?: boolean;
    getStatusBadge: (status: string) => {
        badgeClass: string;
        dotClass: string;
        badgeText: string;
    };
}>();

const emit = defineEmits<{
    (e: 'update:selectedVersionIndex', index: number): void;
    (e: 'openUploadModal'): void;
}>();
</script>

<template>
    <div
        class="p-3.5 sm:p-5 md:p-6 lg:p-7 space-y-3.5 sm:space-y-4 border-t lg:border-t-0 lg:border-l border-slate-200 bg-slate-50/50"
    >
        <div class="flex items-center justify-between pb-1">
            <h2
                class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5"
            >
                <Layers class="h-3.5 w-3.5 text-slate-600" />
                <span>Riwayat Versi ({{ docData.riwayat_versi.length }})</span>
            </h2>
            <span class="text-xs text-slate-400">Klik untuk meninjau</span>
        </div>

        <!-- Version List -->
        <div class="space-y-2">
            <div
                v-for="(ver, index) in docData.riwayat_versi"
                :key="ver.id"
                @click="emit('update:selectedVersionIndex', index)"
                class="cursor-pointer rounded-xl border p-3 transition-all flex items-center justify-between gap-3"
                :class="[
                    selectedVersionIndex === index
                        ? 'border-slate-900 bg-slate-50 text-slate-900 font-medium shadow-2xs ring-1 ring-slate-900/10'
                        : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50 text-slate-700',
                ]"
            >
                <div class="min-w-0 flex items-center gap-2.5">
                    <span
                        class="rounded-md px-2 py-0.5 font-mono text-xs font-bold"
                        :class="
                            selectedVersionIndex === index
                                ? 'bg-[#02549a] text-white'
                                : 'bg-slate-100 text-slate-700'
                        "
                    >
                        {{ ver.versi }}
                    </span>
                    <div class="min-w-0">
                        <p
                            class="truncate text-xs sm:text-sm font-semibold text-slate-900 leading-snug"
                        >
                            {{ ver.nama_file }}
                        </p>
                        <p class="mt-1.5 text-xs sm:text-[13px] text-slate-600 flex items-center gap-1.5">
                            <UserCheck class="h-4 w-4 text-sky-600 shrink-0" />
                            <span>Pemeriksa: <strong class="font-semibold text-slate-800">{{ ver.pemeriksa || 'Belum diperiksa' }}</strong></span>
                        </p>
                    </div>
                </div>

                <span
                    class="rounded-full px-2 py-0.5 text-xs font-medium border shrink-0 shadow-2xs"
                    :class="getStatusBadge(ver.status).badgeClass"
                >
                    {{ getStatusBadge(ver.status).badgeText }}
                </span>
            </div>
        </div>

        <!-- Quick Upload Button if revision needed -->
        <div v-if="canUploadRevision" class="pt-1.5">
            <Button
                size="sm"
                class="w-full h-8.5 gap-1.5 rounded-lg bg-[#02549a] text-xs font-semibold text-white hover:bg-[#01417a] shadow-xs cursor-pointer"
                @click="emit('openUploadModal')"
            >
                <Upload class="h-3.5 w-3.5" />
                <span>Unggah Versi Revisi Baru</span>
            </Button>
        </div>
    </div>
</template>
