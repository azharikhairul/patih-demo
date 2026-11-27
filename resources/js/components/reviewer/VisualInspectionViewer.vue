<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    FileText,
    Info,
    RotateCcw,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';

export interface VisualIssue {
    id: string;
    page: number;
    title: string;
    description: string;
    type: 'margin' | 'table' | 'source' | 'font' | 'graphic';
    badgeLabel: string;
    standard: string;
}

const props = withDefaults(
    defineProps<{
        initialPage?: number;
        totalPages?: number;
        docTitle?: string;
        docCode?: string;
        issues?: VisualIssue[];
    }>(),
    {
        initialPage: 23,
        totalPages: 150,
        docTitle: 'Naskah Publikasi',
        docCode: 'DOC-2026-081',
        issues: () => [
            {
                id: 'ISS-1',
                page: 23,
                title: 'Margin Kanan',
                description: 'Margin kanan terdeteksi 1.5 cm pada halaman 23.',
                type: 'margin',
                badgeLabel: 'Margin Kanan: 1.5 cm (Std: 2.0 cm)',
                standard: 'Batas tepi kanan minimal 2.0 cm',
            },
            {
                id: 'ISS-2',
                page: 4,
                title: 'Format Tabel Statistik',
                description: 'Tabel 2.1 masih menggunakan garis vertikal tertutup.',
                type: 'table',
                badgeLabel: 'Format Tabel: Garis Vertikal (Std: Tabel Terbuka)',
                standard: 'Gaya tabel terbuka (hanya garis horizontal)',
            },
            {
                id: 'ISS-3',
                page: 6,
                title: 'Pencantuman Sumber Data',
                description: 'Tabel 3.2 belum mencantumkan keterangan sumber data.',
                type: 'source',
                badgeLabel: 'Sumber Data Belum Dicantumkan (Std: Wajib Baris Sumber)',
                standard: 'Setiap tabel/grafik wajib memuat baris "Sumber: ..."',
            },
        ],
    },
);

const currentPage = ref(props.initialPage);
const zoomLevel = ref(100);

watch(
    () => props.initialPage,
    (newPage) => {
        if (newPage) currentPage.value = newPage;
    },
);

const currentIssues = computed(() => {
    return props.issues.filter((issue) => issue.page === currentPage.value);
});

const activeMarginIssue = computed(() => {
    return currentIssues.value.find((i) => i.type === 'margin');
});

const activeTableIssue = computed(() => {
    return currentIssues.value.find((i) => i.type === 'table');
});

const activeSourceIssue = computed(() => {
    return currentIssues.value.find((i) => i.type === 'source');
});

const handleZoomIn = () => {
    if (zoomLevel.value < 150) {
        zoomLevel.value = Math.min(150, zoomLevel.value + 15);
    }
};

const handleZoomOut = () => {
    if (zoomLevel.value > 60) {
        zoomLevel.value = Math.max(60, zoomLevel.value - 15);
    }
};

const resetZoom = () => {
    zoomLevel.value = 100;
};

const prevPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--;
    }
};

const nextPage = () => {
    if (currentPage.value < props.totalPages) {
        currentPage.value++;
    }
};

const jumpToPage = (page: number) => {
    currentPage.value = Math.min(Math.max(1, page), props.totalPages);
};

const handlePageInput = (e: Event) => {
    const val = parseInt((e.target as HTMLInputElement).value, 10);
    if (!isNaN(val)) {
        jumpToPage(val);
    }
};
</script>

<template>
    <div class="flex flex-col w-full rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-xs">
        <!-- Quick Jump Chips (Daftar Bagian yang Perlu Diperbaiki) -->
        <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 bg-slate-50/70 px-4 py-2.5 flex-wrap">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <AlertCircle class="h-3.5 w-3.5 text-rose-500" />
                    <span>Titik Perbaikan:</span>
                </span>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button
                        v-for="iss in props.issues"
                        :key="iss.id"
                        type="button"
                        @click="jumpToPage(iss.page)"
                        class="cursor-pointer inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold border transition-all shadow-2xs"
                        :class="
                            currentPage === iss.page
                                ? 'bg-rose-600 text-white border-rose-600'
                                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'
                        "
                    >
                        <span>Hal {{ iss.page }}</span>
                        <span class="opacity-75">•</span>
                        <span>{{ iss.title }}</span>
                    </button>
                </div>
            </div>

            <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 font-mono">
                <span>{{ props.docCode }}</span>
            </div>
        </div>

        <!-- Canvas Area with Floating Zoom/Page Toolbar -->
        <div class="relative flex-1 bg-slate-100/90 min-h-[640px] sm:min-h-[760px] overflow-auto flex items-start justify-center p-4 sm:p-8 pt-18 select-none">
            <!-- 1. Floating Pill Toolbar (Persis Sesuai Referensi Gambar) -->
            <div
                class="absolute top-4 left-1/2 z-30 flex -translate-x-1/2 items-center gap-2 rounded-full border border-slate-200 bg-white/95 px-3.5 py-1.5 text-xs shadow-md backdrop-blur-md"
            >
                <!-- Zoom Out -->
                <button
                    type="button"
                    @click="handleZoomOut"
                    class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-30"
                    :disabled="zoomLevel <= 60"
                    title="Perkecil Tampilan"
                >
                    <ZoomOut class="h-3.5 w-3.5" />
                </button>

                <!-- Zoom Level Display -->
                <button
                    type="button"
                    @click="resetZoom"
                    class="cursor-pointer min-w-[45px] text-center font-mono text-xs font-semibold text-slate-700 hover:text-slate-900"
                    title="Klik untuk reset zoom 100%"
                >
                    {{ zoomLevel }}%
                </button>

                <!-- Zoom In -->
                <button
                    type="button"
                    @click="handleZoomIn"
                    class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-30"
                    :disabled="zoomLevel >= 150"
                    title="Perbesar Tampilan"
                >
                    <ZoomIn class="h-3.5 w-3.5" />
                </button>

                <div class="mx-1 h-4 w-px bg-slate-200"></div>

                <!-- Prev Page Button -->
                <button
                    type="button"
                    @click="prevPage"
                    :disabled="currentPage <= 1"
                    class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-30"
                    title="Halaman Sebelumnya"
                >
                    <ChevronLeft class="h-4 w-4" />
                </button>

                <!-- Page Input Box -->
                <div class="flex items-center gap-1 font-mono text-xs font-semibold text-slate-700">
                    <span class="text-slate-500 font-sans">Hal</span>
                    <input
                        type="number"
                        min="1"
                        :max="props.totalPages"
                        :value="currentPage"
                        @change="handlePageInput"
                        class="h-6 w-11 rounded border border-slate-300 bg-slate-50 px-1 text-center font-mono text-xs font-bold text-slate-800 focus:border-slate-900 focus:bg-white focus:outline-hidden"
                    />
                    <span class="text-slate-400">/ {{ props.totalPages }}</span>
                </div>

                <!-- Next Page Button -->
                <button
                    type="button"
                    @click="nextPage"
                    :disabled="currentPage >= props.totalPages"
                    class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-full text-slate-600 transition-colors hover:bg-slate-100 disabled:opacity-30"
                    title="Halaman Berikutnya"
                >
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>

            <!-- 2. Paper Page Simulation with Scaling -->
            <div
                :style="{
                    transform: `scale(${zoomLevel / 100})`,
                    transformOrigin: 'top center',
                }"
                class="relative min-h-[842px] w-[595px] shrink-0 overflow-hidden rounded-sm border border-slate-300 bg-white p-12 shadow-xl transition-transform duration-150"
            >
                <!-- Simulated Document Content (Placeholder Skeleton Bars) -->
                <div class="pointer-events-none space-y-6">
                    <!-- Chapter Heading -->
                    <div class="h-6 w-3/4 rounded bg-slate-300"></div>

                    <!-- Paragraph 1 -->
                    <div class="space-y-2.5 pt-2">
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-4/5 rounded bg-slate-200"></div>
                    </div>

                    <!-- Paragraph 2 -->
                    <div class="space-y-2.5 pt-4">
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-2/3 rounded bg-slate-200"></div>
                    </div>

                    <!-- Table Simulation -->
                    <div class="pt-6 relative">
                        <div class="mb-2 h-4 w-1/2 rounded bg-slate-300"></div>
                        <div class="space-y-2 rounded border border-slate-300 p-3 bg-white">
                            <div class="h-3 w-full rounded bg-slate-200"></div>
                            <div class="h-3 w-full rounded bg-slate-100"></div>
                            <div class="h-3 w-full rounded bg-slate-100"></div>
                        </div>

                        <!-- Table Error Overlay (jika halaman 4 atau ada masalah tabel) -->
                        <div
                            v-if="activeTableIssue"
                            class="absolute inset-x-0 -inset-y-1.5 rounded-lg border-2 border-dashed border-rose-500 bg-rose-500/10 p-2 z-10"
                        >
                            <div class="absolute -top-3.5 left-4 rounded-md bg-rose-600 px-2.5 py-0.5 text-[10px] font-bold text-white shadow-md">
                                {{ activeTableIssue.badgeLabel }}
                            </div>
                        </div>

                        <!-- Source Error Overlay (jika halaman 6 atau ada masalah sumber data) -->
                        <div
                            v-if="activeSourceIssue"
                            class="mt-1.5 inline-flex items-center gap-1.5 rounded-md border border-rose-300 bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                        >
                            <AlertCircle class="h-3 w-3 text-rose-600" />
                            <span>{{ activeSourceIssue.badgeLabel }}</span>
                        </div>
                    </div>

                    <!-- Paragraph 3 -->
                    <div class="space-y-2.5 pt-4">
                        <div class="h-3.5 w-full rounded bg-slate-200"></div>
                        <div class="h-3.5 w-5/6 rounded bg-slate-200"></div>
                    </div>

                    <!-- Page Number Footer Simulation -->
                    <div class="pt-12 text-center text-[11px] font-mono font-semibold text-slate-400">
                        - {{ currentPage }} -
                    </div>
                </div>

                <!-- 3. VISUAL OVERLAY: MARGIN ERROR (Persis Seperti di Gambar Referensi Pengguna) -->
                <div
                    v-if="activeMarginIssue"
                    class="absolute inset-y-0 right-0 z-20 w-[45px] border-l-2 border-dashed border-rose-500 bg-rose-500/10 transition-all"
                >
                    <!-- Red Callout Badge attached to the dashed line -->
                    <div
                        class="absolute top-12 -left-44 whitespace-nowrap rounded-md bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-md"
                    >
                        {{ activeMarginIssue.badgeLabel }}
                    </div>
                </div>

                <!-- If page has no detected issues -->
                <div
                    v-if="currentIssues.length === 0"
                    class="absolute bottom-4 right-4 z-10 inline-flex items-center gap-1.5 rounded-md bg-emerald-50 border border-emerald-200/80 px-2 py-1 text-[10px] font-semibold text-emerald-700 shadow-2xs"
                >
                    <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
                    <span>Halaman {{ currentPage }} Sesuai Standar</span>
                </div>
            </div>
        </div>

        <!-- Bottom Description Bar -->
        <div class="border-t border-slate-200/80 bg-white px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2">
                <Info class="h-4 w-4 text-slate-400 shrink-0" />
                <span v-if="currentIssues.length > 0" class="text-slate-700">
                    <strong class="text-rose-600 font-semibold">{{ currentIssues[0].title }}:</strong>
                    {{ currentIssues[0].description }}
                    <span class="text-slate-500 italic ml-1">({{ currentIssues[0].standard }})</span>
                </span>
                <span v-else class="text-slate-500">
                    Halaman {{ currentPage }} tidak memiliki catatan perbaikan.
                </span>
            </div>

            <div class="text-[11px] text-slate-400 italic shrink-0">
                Gunakan kontrol atas untuk memperbesar atau berpindah halaman.
            </div>
        </div>
    </div>
</template>
