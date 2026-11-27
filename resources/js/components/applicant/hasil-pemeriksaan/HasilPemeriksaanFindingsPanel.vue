<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    MapPin,
    SlidersHorizontal,
} from '@lucide/vue';
import type { FindingOccurrence, LaporanHasil } from '@/data/mockHasilPemeriksaan';

defineProps<{
    isOpen: boolean;
    report: LaporanHasil;
    turnitinItems: any[];
    filteredTurnitinItems: any[];
    activeFilterStatus: string;
    selectedFindingKode: string;
    activeOccurrenceId: string;
    activeExpandedKode: string | null;
    getItemStatusBadge: (status: string) => {
        badgeClass: string;
        dotClass: string;
        icon: any;
        label: string;
    };
    isCardExpanded: (kode: string) => boolean;
}>();

const emit = defineEmits<{
    (e: 'togglePanel'): void;
    (e: 'cycleFilterStatus'): void;
    (e: 'selectTurnitinFinding', item: any): void;
    (e: 'toggleExpandCard', kode: string): void;
    (e: 'goToOccurrence', item: any, occ: FindingOccurrence): void;
}>();
</script>

<template>
    <!-- Tombol Toggle Collapse Panel Kanan Turnitin (|->) -->
    <button
        type="button"
        @click="emit('togglePanel')"
        class="hidden lg:flex items-center justify-center h-9 w-6 bg-white border border-slate-200 text-slate-600 hover:text-slate-900 rounded-l shadow-xs my-auto -mr-3 z-30 cursor-pointer"
        :title="isOpen ? 'Tutup Panel Temuan' : 'Buka Panel Temuan'"
    >
        <ChevronRight v-if="isOpen" class="h-4 w-4" />
        <ChevronLeft v-else class="h-4 w-4" />
    </button>

    <!-- Panel Kanan: Daftar Temuan & Kriteria (Ramping & Kompak Persis Turnitin) -->
    <aside
        v-show="isOpen"
        class="w-full lg:w-[285px] shrink-0 border-t lg:border-t-0 lg:border-l border-slate-200 bg-slate-50/70 flex flex-col"
    >
        <!-- Header Panel Kanan: Skor Kepatuhan & Tombol Filter -->
        <div class="p-3 border-b border-slate-200/80 bg-white space-y-2">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-lg font-black text-slate-900 font-mono tracking-tight">
                            {{ report.skorKepatuhan }}%
                        </span>
                        <span class="text-xs font-bold text-slate-800 leading-tight">
                            Kepatuhan Standar
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-500 mt-0.5">
                        {{ turnitinItems.length }} catatan evaluasi naskah
                    </p>
                </div>

                <!-- Tombol Filters Bergilir -->
                <button
                    type="button"
                    @click="emit('cycleFilterStatus')"
                    class="cursor-pointer inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100 shadow-2xs shrink-0"
                    :class="activeFilterStatus !== 'Semua' ? 'border-[#02549a] bg-[#02549a] text-white' : ''"
                    :title="'Filter saat ini: ' + activeFilterStatus"
                >
                    <SlidersHorizontal class="h-3 w-3" :class="activeFilterStatus !== 'Semua' ? 'text-white' : 'text-slate-500'" />
                    <span>{{ activeFilterStatus === 'Semua' ? 'Filters' : activeFilterStatus }}</span>
                </button>
            </div>

            <!-- Judul Panel -->
            <div class="flex items-center justify-between pt-0.5 text-xs">
                <span class="font-bold text-slate-800 text-[11px] flex items-center gap-1.5">
                    <AlertCircle class="h-3.5 w-3.5 text-rose-500" />
                    <span>Catatan Evaluasi ({{ filteredTurnitinItems.length }})</span>
                </span>
                <span class="text-[10px] font-medium text-rose-600 bg-rose-50 border border-rose-200/80 px-2 py-0.5 rounded-full">
                    Perlu Tindakan
                </span>
            </div>
        </div>

        <!-- Daftar Kartu Temuan Turnitin -->
        <div class="flex-1 overflow-y-auto p-2.5 space-y-2 max-h-[720px]">
            <!-- Empty State jika tidak ada catatan perbaikan -->
            <div
                v-if="filteredTurnitinItems.length === 0"
                class="p-5 text-center space-y-2 bg-white rounded-lg border border-slate-200 shadow-2xs"
            >
                <div class="h-9 w-9 mx-auto rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <CheckCircle2 class="h-5 w-5" />
                </div>
                <div class="text-xs font-bold text-slate-800">
                    {{ activeFilterStatus !== 'Semua' ? 'Tidak Ada Catatan' : 'Semua Standar Terpenuhi' }}
                </div>
                <p class="text-[10px] text-slate-500 leading-relaxed">
                    {{ activeFilterStatus !== 'Semua' ? 'Tidak ada catatan dengan status ' + activeFilterStatus + '.' : 'Tidak ada temuan yang memerlukan perbaikan pada naskah ini.' }}
                </p>
            </div>

            <div
                v-for="item in filteredTurnitinItems"
                :key="item.kode"
                @click="emit('selectTurnitinFinding', item)"
                class="cursor-pointer rounded-lg border p-2.5 transition-all text-xs space-y-1.5 shadow-2xs"
                :class="[
                    selectedFindingKode === item.kode
                        ? 'border-[#02549a] bg-white ring-2 ring-[#02549a]/20 shadow-xs'
                        : 'border-slate-200/90 bg-white hover:border-slate-300 hover:bg-slate-50/80',
                ]"
            >
                <div class="flex items-center justify-between gap-1.5">
                    <div class="flex items-center gap-1.5">
                        <span
                            class="h-4.5 w-4.5 rounded flex items-center justify-center font-mono font-bold text-[10px] border shrink-0"
                            :class="item.badgeColor"
                        >
                            {{ item.number }}
                        </span>
                        <span class="rounded px-1.5 py-0.2 text-[9px] font-semibold bg-slate-100 text-slate-600 font-mono">
                            {{ item.bab.split(' ')[0] }}
                        </span>
                    </div>

                    <span
                        class="text-[9px] font-semibold px-1.5 py-0.5 rounded border shrink-0"
                        :class="getItemStatusBadge(item.status).badgeClass"
                    >
                        {{ item.status }}
                    </span>
                </div>

                <div class="font-bold text-slate-900 text-[11px] leading-snug">
                    {{ item.nama }}
                </div>

                <p class="text-[10px] text-slate-600 leading-relaxed">
                    {{ item.temuan }}
                </p>

                <!-- Accordion Melebar: Rincian Halaman Bermasalah -->
                <div class="pt-1.5 border-t border-slate-100 space-y-1.5">
                    <button
                        type="button"
                        @click.stop="emit('toggleExpandCard', item.kode)"
                        class="w-full flex items-center justify-between gap-1.5 px-2 py-1.5 rounded-md border text-[10px] font-medium transition-all cursor-pointer group shadow-2xs"
                        :class="[
                            isCardExpanded(item.kode)
                                ? 'border-[#01417a] bg-[#02549a] text-white shadow-xs'
                                : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-white',
                        ]"
                        :title="isCardExpanded(item.kode) ? 'Sembunyikan rincian halaman' : 'Klik untuk melebar dan melihat rincian halaman'"
                    >
                        <div class="flex items-center gap-1.5 min-w-0 truncate">
                            <MapPin
                                class="h-3 w-3 shrink-0"
                                :class="isCardExpanded(item.kode) ? 'text-rose-400' : 'text-rose-500'"
                            />
                            <span class="truncate font-mono text-[9.5px] font-bold">
                                {{ item.occurrences.length }} Halaman Terdeteksi
                            </span>
                            <span
                                class="text-[9px] font-sans truncate"
                                :class="isCardExpanded(item.kode) ? 'text-slate-300' : 'text-slate-400'"
                            >
                                ({{ item.occurrences.map((o: any) => 'Hal ' + o.page).join(', ') }})
                            </span>
                        </div>

                        <div
                            class="flex items-center gap-0.5 shrink-0 text-[9px]"
                            :class="isCardExpanded(item.kode) ? 'text-slate-200' : 'text-slate-500 group-hover:text-slate-800'"
                        >
                            <span class="font-sans font-medium">
                                {{ isCardExpanded(item.kode) ? 'Tutup' : 'Rincian' }}
                            </span>
                            <ChevronDown
                                class="h-3 w-3 transition-transform duration-200"
                                :class="isCardExpanded(item.kode) ? 'rotate-180 text-white' : 'text-slate-400'"
                            />
                        </div>
                    </button>

                    <!-- Daftar Rincian Halaman -->
                    <div
                        v-if="isCardExpanded(item.kode)"
                        class="space-y-1 rounded-lg bg-slate-50/90 p-1.5 border border-slate-200/80 transition-all duration-200"
                    >
                        <div class="px-1 py-0.5 text-[8.5px] font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                            <span>Pilih Halaman Untuk Menuju Lokasi:</span>
                            <span class="font-mono text-rose-600 font-semibold">{{ item.occurrences.length }} Lokasi</span>
                        </div>

                        <div class="space-y-1">
                            <button
                                v-for="occ in item.occurrences"
                                :key="occ.id"
                                type="button"
                                @click.stop="emit('goToOccurrence', item, occ)"
                                class="w-full text-left p-1.5 rounded-md transition-all flex items-start gap-1.5 cursor-pointer border text-xs group"
                                :class="[
                                    selectedFindingKode === item.kode && activeOccurrenceId === occ.id
                                        ? 'border-rose-400 bg-white text-rose-950 shadow-xs ring-1 ring-rose-300 font-semibold'
                                        : 'border-slate-200/70 bg-white hover:border-slate-300 hover:bg-slate-100/70 text-slate-700',
                                ]"
                            >
                                <div
                                    class="h-4.5 px-1 rounded flex items-center justify-center font-mono text-[9px] font-bold shrink-0 mt-0.5"
                                    :class="selectedFindingKode === item.kode && activeOccurrenceId === occ.id ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700 group-hover:bg-rose-100 group-hover:text-rose-700'"
                                >
                                    Hal {{ occ.page }}
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="text-[9.5px] font-bold leading-snug flex items-center justify-between gap-1">
                                        <span class="truncate">{{ occ.title }}</span>
                                        <span
                                            v-if="selectedFindingKode === item.kode && activeOccurrenceId === occ.id"
                                            class="text-[8px] font-mono text-rose-600 font-bold bg-rose-50 px-1 rounded shrink-0 border border-rose-200"
                                        >
                                            ● Aktif di Kanvas
                                        </span>
                                        <span
                                            v-else
                                            class="text-[8px] font-sans text-slate-400 group-hover:text-rose-600 shrink-0"
                                        >
                                            Lompat →
                                        </span>
                                    </div>
                                    <div class="text-[8.5px] text-slate-500 leading-tight mt-0.5 truncate">
                                        {{ occ.detail }}
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</template>
