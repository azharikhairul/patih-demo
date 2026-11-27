<script setup lang="ts">
import { AlertTriangle, Loader2 } from '@lucide/vue';
import WorkspaceEvidenceOverlay from './WorkspaceEvidenceOverlay.vue';
import type { FindingOccurrence, TemuanPemeriksaan } from '@/types/workspace';

export interface PageFindingEntry {
    rule: TemuanPemeriksaan;
    finding: FindingOccurrence;
}

const props = defineProps<{
    pdfDoc: any;
    isLoadingPdf: boolean;
    pdfLoadError: string | null;
    totalPages: number;
    currentPage: number;
    zoomLevel: number;
    pageWidth: number;
    pageHeight: number;
    showOverlays: boolean;
    renderedPages: Set<number>;
    findingsByPage: Record<number, PageFindingEntry[]>;
    selectedItem: TemuanPemeriksaan | null;
    activeFinding: FindingOccurrence | null;
    activePopoverFindingId: string | number | null;
    getSentenceForFinding: (item: any, pageNumber: number) => {
        left: number;
        top: number;
        width: number;
        height: number;
        text: string;
    };
    isWholePageFinding: (finding: any, rule?: any) => boolean;
    previewUrl: string;
}>();

const emit = defineEmits<{
    (e: 'setContainerRef', el: HTMLElement | null): void;
    (e: 'setPageContainerRef', el: HTMLElement | null, pageNum: number): void;
    (e: 'setCanvasRef', el: HTMLCanvasElement | null, pageNum: number): void;
    (e: 'handleScroll'): void;
    (e: 'selectRuleAndFinding', rule: TemuanPemeriksaan, finding: FindingOccurrence): void;
    (e: 'toggleFindingPopover', rule: TemuanPemeriksaan, finding: FindingOccurrence): void;
    (e: 'closePopover'): void;
}>();
</script>

<template>
    <div
        :ref="(el) => emit('setContainerRef', el as HTMLElement)"
        @scroll="emit('handleScroll')"
        class="relative flex-1 overflow-auto py-5 px-3 sm:px-6 bg-[#f2f4f7] flex flex-col items-center select-none"
        id="pdf-scroll-container"
    >
        <!-- Loading State Skeleton -->
        <div
            v-if="isLoadingPdf"
            class="flex min-h-[480px] flex-col items-center justify-center gap-3 text-neutral-400 my-auto"
        >
            <Loader2 class="h-8 w-8 animate-spin text-blue-600" />
            <div class="text-center">
                <p class="font-mono text-xs font-semibold text-neutral-700">
                    Memuat Dokumen Publikasi...
                </p>
                <p class="mt-0.5 text-[11px] text-neutral-400">
                    Mempersiapkan halaman dan rendering teks
                </p>
            </div>
        </div>

        <!-- Error State Fallback -->
        <div
            v-else-if="pdfLoadError"
            class="flex min-h-[480px] flex-col items-center justify-center gap-3 text-center p-6 my-auto"
        >
            <div class="rounded-full bg-rose-50 p-3 text-rose-600">
                <AlertTriangle class="h-6 w-6" />
            </div>
            <div>
                <p class="text-sm font-semibold text-neutral-800">
                    Gagal memuat dokumen publikasi
                </p>
                <p class="mt-1 text-xs text-neutral-500 max-w-sm">
                    {{ pdfLoadError }}
                </p>
            </div>
            <div class="mt-2 flex gap-2">
                <a
                    :href="previewUrl"
                    target="_blank"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline"
                >
                    Buka di Tab Baru
                </a>
            </div>
        </div>

        <!-- Single Page View: Mode 1 Halaman Saja (Section 7) -->
        <div v-else class="flex flex-col items-center my-auto transition-all">
            <!-- Single Page Container Box -->
            <div
                :ref="(el) => emit('setPageContainerRef', el as HTMLElement, currentPage)"
                :data-page-num="currentPage"
                :id="`pdf-page-${currentPage}`"
                class="pdf-page-container relative flex flex-col items-center transition-all"
            >
                <!-- Page Top Header Info & Findings Pill -->
                <div
                    class="mb-2 flex flex-wrap items-center justify-between gap-1.5 px-1"
                    :style="{ width: pageWidth + 'px', maxWidth: '100%' }"
                >
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-mono text-xs font-bold text-neutral-800 shrink-0">
                            Halaman {{ currentPage }}
                        </span>
                        <span class="text-[10px] text-neutral-500 font-medium shrink-0">
                            / {{ totalPages }} hal
                        </span>
                    </div>

                    <!-- Indikator Catatan Temuan Pada Halaman Ini -->
                    <div
                        v-if="findingsByPage[currentPage]?.length"
                        class="flex items-center gap-1.5 shrink-0"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9.5px] font-bold cursor-pointer transition-all border"
                            :class="selectedItem?.halaman === currentPage ? 'bg-blue-600 text-white shadow-xs border-blue-600' : 'bg-rose-100 text-rose-700 border-rose-200 hover:bg-rose-200'"
                            @click="emit('selectRuleAndFinding', findingsByPage[currentPage][0].rule, findingsByPage[currentPage][0].finding)"
                            title="Klik untuk memilih temuan di halaman ini"
                        >
                            <AlertTriangle class="h-3 w-3 shrink-0" />
                            <span>{{ findingsByPage[currentPage].length }} Temuan</span>
                        </button>
                    </div>
                </div>

                <!-- Single Sheet Canvas Box with Original PDF Aspect Ratio -->
                <div
                    class="relative bg-white shadow-xl border border-neutral-300/80 rounded-xs transition-all overflow-hidden"
                    :class="[
                        (selectedItem?.halaman === currentPage || activeFinding?.halaman === currentPage)
                            ? 'ring-2 ring-blue-500 shadow-2xl'
                            : ''
                    ]"
                    :style="{ width: pageWidth + 'px', minHeight: pageHeight + 'px' }"
                    @click="emit('closePopover')"
                >
                    <!-- 1. The Real Canvas of the Original Uploaded PDF File -->
                    <canvas
                        :ref="(el) => emit('setCanvasRef', el as HTMLCanvasElement, currentPage)"
                        class="block w-full h-full bg-white rounded-xs"
                    />

                    <!-- Page Placeholder / Loading Skeleton -->
                    <div
                        v-if="!renderedPages.has(currentPage)"
                        class="absolute inset-0 flex flex-col items-center justify-center bg-neutral-50/90 text-neutral-400"
                    >
                        <Loader2 class="h-7 w-7 animate-spin text-blue-500 mb-2" />
                        <span class="font-mono text-xs text-neutral-600 font-semibold">
                            Merender Halaman {{ currentPage }}...
                        </span>
                    </div>

                    <!-- 2. EVIDENCE HIGHLIGHT OVERLAYS (Turnitin Style) -->
                    <WorkspaceEvidenceOverlay
                        v-if="showOverlays && renderedPages.has(currentPage) && findingsByPage[currentPage]?.length"
                        :page-number="currentPage"
                        :findings="findingsByPage[currentPage]"
                        :selected-item="selectedItem"
                        :active-finding="activeFinding"
                        :active-popover-finding-id="activePopoverFindingId"
                        :get-sentence-for-finding="getSentenceForFinding"
                        :is-whole-page-finding="isWholePageFinding"
                        @toggle-finding-popover="(rule, finding) => emit('toggleFindingPopover', rule, finding)"
                        @close-popover="emit('closePopover')"
                        @select-rule-and-finding="(rule, finding) => emit('selectRuleAndFinding', rule, finding)"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
