<script setup lang="ts">
import {
    AlertTriangle,
    Ban,
    CheckCircle2,
    ChevronDown,
    ChevronsUpDown,
    Clock,
    HelpCircle,
    ListChecks,
    PanelLeftClose,
    Search,
    X,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';

export interface RuleCategory {
    id: string;
    name: string;
    isOpen: boolean;
    parent_rule_results?: number;
    items: any[];
}

export type WorkspaceFilterStatus =
    | 'Semua'
    | 'Sesuai'
    | 'Tidak Sesuai'
    | 'Verifikasi'
    | 'Belum Dievaluasi'
    | 'Tidak Berlaku';

const props = defineProps<{
    isOpen: boolean;
    filterStatus: WorkspaceFilterStatus;
    totalItemsCount: number;
    tidakSesuaiCount: number;
    verifikasiCount: number;
    sesuaiCount: number;
    belumDievaluasiCount: number;
    tidakBerlakuCount: number;
    filteredCategories: RuleCategory[];
    selectedItem: any;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'update:filterStatus', status: WorkspaceFilterStatus): void;
    (e: 'toggleCategory', categoryId: string): void;
    (e: 'toggleAll', open?: boolean): void;
    (e: 'selectItem', item: any): void;
}>();

const searchQuery = ref('');
const showSearch = ref(false);

const areAllOpen = computed(() => {
    return (
        props.filteredCategories.length > 0 &&
        props.filteredCategories.every((c) => c.isOpen)
    );
});

const handleToggleAll = () => {
    emit('toggleAll', !areAllOpen.value);
};

const setFilter = (status: WorkspaceFilterStatus) => {
    if (props.filterStatus === status && status !== 'Semua') {
        emit('update:filterStatus', 'Semua');
    } else {
        emit('update:filterStatus', status);
    }
};

const displayedCategories = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.filteredCategories;

    return props.filteredCategories
        .map((cat) => {
            const matchesCatName = cat.name.toLowerCase().includes(q);
            const matchingItems = cat.items.filter((item) => {
                const code = item.ruleCode?.toLowerCase() || '';
                const title = item.title?.toLowerCase() || '';
                const detail = item.ruleDetail?.toLowerCase() || '';
                const standard = item.ketentuanStandard?.toLowerCase() || '';
                const temuan = item.temuanSistem?.toLowerCase() || '';
                return (
                    code.includes(q) ||
                    title.includes(q) ||
                    detail.includes(q) ||
                    standard.includes(q) ||
                    temuan.includes(q)
                );
            });

            if (matchesCatName) {
                return { ...cat, items: cat.items, isOpen: true };
            }
            if (matchingItems.length > 0) {
                return { ...cat, items: matchingItems, isOpen: true };
            }
            return null;
        })
        .filter((cat): cat is RuleCategory => cat !== null);
});
</script>

<template>
    <!-- Left Panel: Checklist Pemeriksaan (Slide-over di Mobile/Tablet < xl, Ukuran Awal Tetap w-72 di Desktop xl+) -->
    <aside
        v-if="isOpen"
        class="fixed inset-y-0 left-0 z-30 flex w-[288px] max-w-[85vw] shrink-0 flex-col border-r border-neutral-200 bg-white shadow-2xl xl:static xl:z-10 xl:w-72 xl:shadow-none"
    >
        <!-- Top Action Bar (5 Status Filters & Sidebar Close Button) -->
        <div
            class="flex items-center justify-between border-b border-neutral-200 bg-neutral-50/80 px-2 py-1.5"
        >
            <div
                class="flex items-center gap-0.5 rounded-md border border-neutral-200/90 bg-white p-0.5 shadow-2xs"
            >
                <!-- 1. Filter: Semua Aturan -->
                <button
                    type="button"
                    @click="setFilter('Semua')"
                    class="flex h-6.5 items-center justify-center gap-1 rounded px-1.5 transition-colors cursor-pointer"
                    :class="filterStatus === 'Semua' ? 'bg-neutral-800 text-white font-semibold shadow-2xs' : 'text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100'"
                    :title="`Tampilkan Semua Aturan (${totalItemsCount})`"
                >
                    <ListChecks class="h-3.5 w-3.5" />
                    <span class="text-[9.5px] font-mono font-bold">{{ totalItemsCount }}</span>
                </button>

                <!-- 2. Filter: Tidak Sesuai -->
                <button
                    type="button"
                    @click="setFilter('Tidak Sesuai')"
                    class="flex h-6.5 items-center justify-center gap-1 rounded px-1.5 transition-colors cursor-pointer"
                    :class="filterStatus === 'Tidak Sesuai' ? 'bg-rose-100 text-rose-700 border border-rose-300 font-bold shadow-2xs' : 'text-rose-600 hover:bg-rose-50'"
                    :title="`Filter: Tidak Sesuai (${tidakSesuaiCount})`"
                >
                    <XCircle class="h-3.5 w-3.5" />
                    <span v-if="tidakSesuaiCount > 0" class="text-[9.5px] font-mono font-bold">{{ tidakSesuaiCount }}</span>
                </button>

                <!-- 3. Filter: Verifikasi -->
                <button
                    type="button"
                    @click="setFilter('Verifikasi')"
                    class="flex h-6.5 items-center justify-center gap-1 rounded px-1.5 transition-colors cursor-pointer"
                    :class="filterStatus === 'Verifikasi' ? 'bg-amber-100 text-amber-700 border border-amber-300 font-bold shadow-2xs' : 'text-amber-600 hover:bg-amber-50'"
                    :title="`Filter: Perlu Verifikasi (${verifikasiCount})`"
                >
                    <AlertTriangle class="h-3.5 w-3.5" />
                    <span v-if="verifikasiCount > 0" class="text-[9.5px] font-mono font-bold">{{ verifikasiCount }}</span>
                </button>

                <!-- 4. Filter: Sesuai -->
                <button
                    type="button"
                    @click="setFilter('Sesuai')"
                    class="flex h-6.5 items-center justify-center gap-1 rounded px-1.5 transition-colors cursor-pointer"
                    :class="filterStatus === 'Sesuai' ? 'bg-emerald-100 text-emerald-700 border border-emerald-300 font-bold shadow-2xs' : 'text-emerald-600 hover:bg-emerald-50'"
                    :title="`Filter: Sesuai (${sesuaiCount})`"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    <span class="text-[9.5px] font-mono font-bold">{{ sesuaiCount }}</span>
                </button>

                <!-- 5. Filter: Aturan Nonaktif -->
                <button
                    type="button"
                    @click="setFilter('Tidak Berlaku')"
                    class="flex h-6.5 items-center justify-center gap-1 rounded px-1.5 transition-colors cursor-pointer"
                    :class="filterStatus === 'Tidak Berlaku' ? 'bg-slate-200 text-slate-800 font-bold shadow-2xs' : 'text-slate-400 hover:bg-slate-100 hover:text-slate-600'"
                    :title="`Filter: Aturan Nonaktif (${tidakBerlakuCount})`"
                >
                    <Ban class="h-3.5 w-3.5" />
                    <span v-if="tidakBerlakuCount > 0" class="text-[9.5px] font-mono font-bold">{{ tidakBerlakuCount }}</span>
                </button>
            </div>

            <!-- Tombol Tutup Sidebar Kiri -->
            <button
                @click="emit('close')"
                class="flex h-6.5 w-6.5 shrink-0 cursor-pointer items-center justify-center rounded-md text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-700 ml-1"
                title="Tutup Panel Checklist"
            >
                <PanelLeftClose class="h-3.5 w-3.5" />
            </button>
        </div>

        <!-- Section Title & Action Tools (Di tempat dropdown sebelumnya) -->
        <div
            class="flex h-9 items-center justify-between border-b border-neutral-100 px-3 bg-white"
        >
            <span
                class="text-[11px] font-bold tracking-tight text-neutral-800 shrink-0"
                >Checklist Pemeriksaan</span
            >

            <div class="flex items-center gap-1.5">
                <!-- Tombol Buka / Tutup Semua Kategori Aturan -->
                <button
                    type="button"
                    @click="handleToggleAll"
                    class="flex h-6 items-center gap-1 rounded-md border border-neutral-200 bg-neutral-50 px-2 text-[10px] font-semibold text-neutral-700 transition-colors hover:bg-neutral-100 hover:text-neutral-900 cursor-pointer shadow-2xs"
                    :title="areAllOpen ? 'Tutup Semua Kategori Aturan' : 'Buka Semua Kategori Aturan'"
                >
                    <ChevronsUpDown class="h-3 w-3 text-neutral-500" />
                    <span>{{ areAllOpen ? 'Tutup' : 'Buka' }}</span>
                </button>

                <!-- Tombol Pencarian Cepat Aturan -->
                <button
                    type="button"
                    @click="showSearch = !showSearch"
                    class="flex h-6 items-center gap-1 rounded-md border px-2 text-[10px] font-semibold transition-colors cursor-pointer shadow-2xs"
                    :class="showSearch || searchQuery ? 'border-blue-300 bg-blue-50 text-blue-700' : 'border-neutral-200 bg-neutral-50 text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900'"
                    title="Cari Aturan (Berdasarkan Kode atau Kata Kunci)"
                >
                    <Search class="h-3 w-3" />
                    <span>Cari</span>
                </button>
            </div>
        </div>

        <!-- Real-time Search Input Bar -->
        <div
            v-if="showSearch || searchQuery"
            class="flex items-center gap-1.5 border-b border-neutral-200 bg-neutral-50/70 px-2.5 py-1.5"
        >
            <div class="relative flex flex-1 items-center">
                <Search class="absolute left-2 h-3 w-3 text-neutral-400 pointer-events-none" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari kode (4.1.1) atau kata kunci..."
                    class="h-7 w-full rounded-md border border-neutral-200 bg-white pl-7 pr-6 text-[10.5px] text-neutral-800 placeholder-neutral-400 focus:border-blue-500 focus:outline-hidden shadow-2xs"
                    autofocus
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''"
                    class="absolute right-1.5 flex h-4 w-4 items-center justify-center rounded text-neutral-400 hover:text-neutral-600 cursor-pointer"
                    title="Hapus pencarian"
                >
                    <X class="h-3 w-3" />
                </button>
            </div>
            <button
                @click="showSearch = false; searchQuery = ''"
                class="text-[10px] font-semibold text-neutral-500 hover:text-neutral-800 cursor-pointer px-1 py-0.5 rounded"
            >
                Batal
            </button>
        </div>

        <!-- Subtle vertical divider handle indicator -->
        <div
            class="absolute -right-1 top-1/2 -translate-y-1/2 z-20 hidden md:flex h-8 w-2 items-center justify-center pointer-events-none"
        >
            <div class="h-6 w-1 rounded-full bg-neutral-300/80"></div>
        </div>

        <!-- Checklist Pemeriksaan Aktif -->
        <div class="flex-1 space-y-2.5 overflow-y-auto p-2.5">
            <!-- Empty state when no rules match filter or search -->
            <div
                v-if="displayedCategories.length === 0"
                class="flex flex-col items-center justify-center p-6 text-center text-neutral-400"
            >
                <HelpCircle class="h-8 w-8 text-neutral-300 mb-2" />
                <span class="text-xs font-semibold text-neutral-600">Tidak ada aturan</span>
                <span class="text-[10px] text-neutral-400 mt-0.5">
                    {{ searchQuery ? `Tidak ada aturan yang cocok dengan kata kunci "${searchQuery}"` : `Tidak ditemukan aturan dengan filter "${filterStatus}"` }}
                </span>
                <button
                    v-if="searchQuery || filterStatus !== 'Semua'"
                    @click="setFilter('Semua'); searchQuery = ''; showSearch = false"
                    class="mt-2.5 inline-flex items-center gap-1 rounded border border-neutral-200 bg-white px-2 py-1 text-[10px] font-semibold text-neutral-700 hover:bg-neutral-50 cursor-pointer shadow-2xs"
                >
                    Tampilkan Semua Aturan
                </button>
            </div>

            <div
                v-for="cat in displayedCategories"
                :key="cat.id"
                class="overflow-hidden rounded-lg border border-neutral-200/90 bg-neutral-50/50"
            >
                <!-- Category Header -->
                <button
                    @click="emit('toggleCategory', cat.id)"
                    class="flex w-full items-center justify-between px-3 py-2 text-left text-[11px] font-bold text-neutral-800 transition-colors hover:bg-neutral-100/80"
                >
                    <div class="flex items-center gap-2 truncate">
                        <span>{{ cat.name }}</span>
                        <span
                            class="rounded-full bg-slate-100 px-1.5 py-0.2 text-[9px] font-bold text-slate-700 font-mono shrink-0"
                            :title="(cat.parent_rule_results || cat.items.length) + ' aturan pada subbab ini'"
                        >
                            {{ filterStatus === 'Semua' && !searchQuery ? (cat.parent_rule_results || cat.items.length) : cat.items.length }} aturan
                        </span>
                    </div>
                    <ChevronDown
                        :class="[
                            'h-3.5 w-3.5 text-neutral-400 transition-transform duration-200 shrink-0',
                            cat.isOpen ? 'rotate-180' : '',
                        ]"
                    />
                </button>

                <!-- Items List -->
                <div
                    v-show="cat.isOpen"
                    class="divide-y divide-neutral-100 border-t border-neutral-200/80 bg-white"
                >
                    <div
                        v-for="item in cat.items"
                        :key="item.id"
                        @click="emit('selectItem', item)"
                        :class="[
                            'flex cursor-pointer items-start gap-2.5 p-2.5 transition-all',
                            selectedItem?.id === item.id
                                ? 'border-l-3 border-l-blue-600 bg-blue-50/70'
                                : 'border-l-3 border-l-transparent hover:bg-neutral-50',
                        ]"
                    >
                        <!-- Status Icon -->
                        <div class="mt-0.5 shrink-0">
                            <CheckCircle2
                                v-if="item.status === 'Sesuai'"
                                class="h-3.5 w-3.5 text-emerald-500"
                            />
                            <XCircle
                                v-else-if="item.status === 'Tidak Sesuai'"
                                class="h-3.5 w-3.5 text-rose-500"
                            />
                            <AlertTriangle
                                v-else-if="item.status === 'Verifikasi'"
                                class="h-3.5 w-3.5 text-amber-500"
                            />
                            <Ban
                                v-else-if="item.status === 'Tidak Berlaku' || item.status === 'Nonaktif'"
                                class="h-3.5 w-3.5 text-slate-400"
                            />
                            <Clock
                                v-else-if="item.status === 'Belum Dievaluasi'"
                                class="h-3.5 w-3.5 text-slate-400"
                            />
                            <HelpCircle
                                v-else
                                class="h-3.5 w-3.5 text-slate-400"
                            />
                        </div>

                        <!-- Item Info -->
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <span
                                    :class="[
                                        'text-[11px] leading-snug',
                                        selectedItem?.id === item.id
                                            ? 'font-bold text-blue-900'
                                            : 'font-semibold text-neutral-900',
                                    ]"
                                >
                                    {{ item.ruleCode }} {{ item.title }}
                                </span>
                            </div>
                            <!-- Badge Jumlah Child Findings untuk Aturan Bermasalah -->
                            <div
                                v-if="item.findingsCount && item.findingsCount > 0 && (item.status === 'Tidak Sesuai' || item.status === 'Verifikasi')"
                                class="mt-1 flex items-center gap-1.5"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1 rounded px-1.5 py-0.2 font-mono text-[9px] font-bold',
                                        item.status === 'Tidak Sesuai'
                                            ? 'bg-rose-100 text-rose-700 border border-rose-200'
                                            : 'bg-amber-100 text-amber-700 border border-amber-200'
                                    ]"
                                >
                                    {{ item.findingsCount }} child findings
                                </span>
                                <span v-if="item.findings && item.findings.length > 1" class="text-[9px] text-neutral-400">
                                    ({{ item.findings.length }} lokasi)
                                </span>
                            </div>
                            <div
                                v-else-if="item.status === 'Tidak Berlaku' || item.status === 'Nonaktif' || item.status === 'Belum Dievaluasi'"
                                class="mt-1 flex items-center gap-1.5"
                            >
                                <span
                                    class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.2 font-mono text-[9px] font-bold text-slate-600 border border-slate-200"
                                >
                                    {{ (item.temuanSistem?.includes('[NONAKTIF]') || item.status === 'Nonaktif') ? 'Nonaktif' : 'Tidak Berlaku' }}
                                </span>
                            </div>
                            <p class="mt-0.5 truncate text-[10px] text-neutral-500">
                                {{ item.ruleDetail }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</template>
