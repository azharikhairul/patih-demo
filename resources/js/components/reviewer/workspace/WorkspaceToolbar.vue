<script setup lang="ts">
import { computed, ref } from 'vue';
import { useElementSize } from '@vueuse/core';
import {
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    Eye,
    Maximize2,
    X,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';

const props = defineProps<{
    zoomLevel: number;
    currentPage: number;
    totalPages: number;
    findingsByPage: Record<number, any[]>;
    showOverlays: boolean;
    previewUrl: string;
}>();

const emit = defineEmits<{
    (e: 'zoomOut'): void;
    (e: 'zoomIn'): void;
    (e: 'fitToPage'): void;
    (e: 'prevPage'): void;
    (e: 'nextPage'): void;
    (e: 'jumpToPage', page: number): void;
    (e: 'toggleShowOverlays'): void;
    (e: 'close'): void;
}>();

const toolbarRef = ref<HTMLElement | null>(null);
const { width: toolbarWidth } = useElementSize(toolbarRef);

// Adaptive responsiveness based on the actual sub-panel container width
const isNarrow = computed(() => toolbarWidth.value > 0 && toolbarWidth.value < 560);
const isUltraNarrow = computed(() => toolbarWidth.value > 0 && toolbarWidth.value < 430);
</script>

<template>
    <!-- Dedicated Adaptive Toolbar for PDF Viewer dengan Tinggi Nyaman & Bebas Scrollbar Terjepit -->
    <div
        ref="toolbarRef"
        class="no-scrollbar z-10 flex min-h-12 h-12 w-full shrink-0 items-center justify-between border-b border-neutral-200 bg-white px-2 sm:px-3 text-xs shadow-2xs whitespace-nowrap select-none overflow-x-auto gap-1 sm:gap-2 transition-all"
        style="scrollbar-width: none; -ms-overflow-style: none;"
    >
        <!-- Left Section: Page Navigation & Jump Dropdown -->
        <div class="flex items-center gap-1 shrink-0">
            <button
                type="button"
                @click="emit('prevPage')"
                :disabled="currentPage <= 1"
                class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 bg-neutral-50 text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer shrink-0"
                title="Halaman Sebelumnya"
            >
                <ChevronLeft class="h-4 w-4" />
            </button>

            <!-- Page Selector Dropdown -->
            <div class="flex items-center gap-1">
                <span v-if="!isNarrow" class="text-neutral-500 text-[11px] font-medium shrink-0">
                    Halaman
                </span>
                <select
                    :value="currentPage"
                    @change="emit('jumpToPage', Number(($event.target as HTMLSelectElement).value))"
                    class="h-8 rounded-md border border-neutral-300 bg-neutral-50 px-2 font-mono text-xs font-semibold text-neutral-800 focus:border-blue-500 focus:bg-white focus:outline-hidden cursor-pointer shrink-0"
                    :class="isUltraNarrow ? 'max-w-[70px]' : isNarrow ? 'max-w-[100px]' : 'max-w-[160px]'"
                    :title="`Pilih Halaman (Aktif: Hal ${currentPage})`"
                >
                    <option v-for="pg in totalPages" :key="pg" :value="pg">
                        {{ pg }}{{ findingsByPage[pg]?.length ? (isUltraNarrow ? ` (${findingsByPage[pg].length})` : ` (${findingsByPage[pg].length} Temuan)`) : '' }}
                    </option>
                </select>
                <span class="text-neutral-500 font-mono text-[11px] select-none shrink-0">
                    / {{ totalPages }}
                </span>
            </div>

            <button
                type="button"
                @click="emit('nextPage')"
                :disabled="currentPage >= totalPages"
                class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 bg-neutral-50 text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer shrink-0"
                title="Halaman Berikutnya"
            >
                <ChevronRight class="h-4 w-4" />
            </button>
        </div>

        <!-- Center Section: Zoom Controls -->
        <div class="flex items-center gap-0.5 sm:gap-1 shrink-0">
            <button
                type="button"
                @click="emit('zoomOut')"
                :disabled="zoomLevel <= 35"
                class="flex h-8 w-8 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 disabled:opacity-30 cursor-pointer shrink-0"
                title="Perkecil (Zoom Out)"
            >
                <ZoomOut class="h-4 w-4" />
            </button>
            <button
                type="button"
                @click="emit('fitToPage')"
                class="h-8 min-w-[42px] px-1.5 flex items-center justify-center rounded hover:bg-neutral-100 text-center font-mono text-xs font-semibold text-neutral-700 select-none cursor-pointer transition-colors shrink-0 border border-transparent hover:border-neutral-200"
                title="Klik untuk Pas 1 Halaman Penuh (Fit Page)"
            >
                {{ zoomLevel }}%
            </button>
            <button
                type="button"
                @click="emit('zoomIn')"
                :disabled="zoomLevel >= 180"
                class="flex h-8 w-8 items-center justify-center rounded-md text-neutral-600 transition-colors hover:bg-neutral-100 disabled:opacity-30 cursor-pointer shrink-0"
                title="Perbesar (Zoom In)"
            >
                <ZoomIn class="h-4 w-4" />
            </button>

            <!-- Pas Layar Button -->
            <button
                v-if="!isUltraNarrow"
                type="button"
                @click="emit('fitToPage')"
                class="flex h-8 items-center gap-1 rounded-md px-2 text-[11px] font-semibold text-neutral-600 hover:text-blue-700 hover:bg-blue-50 transition-colors cursor-pointer border border-neutral-200 shrink-0"
                title="Pas 1 Halaman Penuh di Layar (Fit Page)"
            >
                <Maximize2 class="h-3.5 w-3.5 text-blue-600" />
                <span v-if="!isNarrow">Pas Layar</span>
            </button>
        </div>

        <!-- Right Section: Highlights & External Tab -->
        <div class="flex items-center gap-1 sm:gap-1.5 shrink-0">
            <!-- Toggle Highlight Overlays -->
            <button
                type="button"
                @click="emit('toggleShowOverlays')"
                class="flex h-8 items-center gap-1 rounded-md px-2 text-[11px] font-medium transition-all cursor-pointer shrink-0 border"
                :class="showOverlays ? 'bg-rose-50 text-rose-700 border-rose-200 font-semibold' : 'text-neutral-500 hover:bg-neutral-100 hover:text-neutral-700 border-neutral-200'"
                :title="showOverlays ? 'Sembunyikan Sorotan Temuan' : 'Tampilkan Sorotan Temuan'"
            >
                <Eye class="h-3.5 w-3.5 shrink-0" />
                <span v-if="!isNarrow">Sorotan Temuan</span>
                <span v-else-if="!isUltraNarrow">Sorotan</span>
            </button>

            <!-- External PDF Tab -->
            <a
                :href="previewUrl"
                target="_blank"
                rel="noopener"
                class="flex h-8 items-center gap-1 rounded-md border border-neutral-200 px-2 text-[11px] font-medium text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 shrink-0"
                title="Buka PDF Asli di Tab Baru"
            >
                <ExternalLink class="h-3.5 w-3.5 shrink-0" />
                <span v-if="!isNarrow">Tab Baru</span>
            </a>

            <!-- Tombol X: Tutup Tampilan Preview PDF -->
            <button
                type="button"
                @click="emit('close')"
                class="flex h-8 w-8 items-center justify-center rounded-md border border-neutral-200 bg-neutral-50 text-neutral-500 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0 ml-0.5"
                title="Tutup Preview PDF (Perlebar Tabel ke Layar Penuh)"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>

<style scoped>
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.no-scrollbar::-webkit-scrollbar {
    display: none;
    width: 0;
    height: 0;
}
</style>
