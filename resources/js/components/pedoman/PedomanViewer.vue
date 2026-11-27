<script setup lang="ts">
import {
    BookOpen,
    CheckCircle2,
    ChevronRight,
    Copy,
    Eye,
    FileText,
    Info,
    Layers,
    RotateCcw,
    Search,
    SearchX,
    Sparkles,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

export interface RuleItem {
    id: number;
    code: string;
    name?: string;
    title: string;
    category?: string;
    module_id?: string;
    module_code?: string;
    module_title?: string;
    req?: string;
    ketentuan?: string;
    tolerance?: string | null;
    detail?: string;
    evaluation_mode?: string;
    evaluation_type?: string;
    scope?: string;
    active?: boolean;
}

export interface ModuleItem {
    id: string;
    code: string;
    title: string;
    desc?: string;
    rules_count: number;
    rules: RuleItem[];
}

export interface SectionItem {
    id: string;
    section_id?: string;
    code: string;
    title: string;
    raw_title?: string;
    summary?: string;
    badge?: string;
    filename?: string;
    doc_content?: string;
    modules_count: number;
    rules_count: number;
    modules: ModuleItem[];
    items: RuleItem[];
}

export interface ChapterItem {
    id: string;
    number: string;
    title: string;
    description: string;
    sections: SectionItem[];
}

export interface PedomanPayload {
    sopTitle: string;
    title: string;
    description: string;
    effectiveDate: string;
    authority: string;
    status: string;
    code: string;
    version: string;
    total_rules?: number;
    chapters: ChapterItem[];
}

const props = defineProps<{
    pedoman?: PedomanPayload;
    sections?: SectionItem[];
    total_rules?: number;
    roleLabel?: string;
}>();

// Default fallback jika data database belum ter-inject
const defaultPedomanData: PedomanPayload = {
    sopTitle: 'STANDARD OPERATING PROCEDURE',
    title: 'Buku Panduan Standar Publikasi & Inspeksi Visual',
    description:
        'Dokumen ini mengatur ketentuan struktur, format visual, tata letak, dan tipografi publikasi buku statistik resmi BPS sebelum proses finalisasi digital dan publikasi.',
    effectiveDate: '20 Agu 2026',
    authority: 'Quality Control Div. (BPS)',
    status: 'Active',
    code: 'PED-BPS-2026',
    version: 'v2.1',
    total_rules: 167,
    chapters: [],
};

const pedomanData = computed(() => {
    if (props.pedoman && props.pedoman.chapters && props.pedoman.chapters.length > 0) {
        return props.pedoman;
    }
    return defaultPedomanData;
});

// State Tab / Subbab Aktif
const activeSectionId = ref<string>('4.1');
const selectedModuleId = ref<string>('all');
const searchQuery = ref<string>('');

// Inisialisasi section aktif saat data tersedia
watch(
    () => pedomanData.value,
    (newData) => {
        if (newData?.chapters?.[0]?.sections?.[0]) {
            const exists = newData.chapters.some((ch) =>
                ch.sections.some((s) => s.id === activeSectionId.value || s.code === activeSectionId.value),
            );
            if (!exists) {
                activeSectionId.value = newData.chapters[0].sections[0].id || newData.chapters[0].sections[0].code;
            }
        }
    },
    { immediate: true },
);

// Reset filter ketika ganti subbab
watch(activeSectionId, () => {
    selectedModuleId.value = 'all';
    searchQuery.value = '';
});

// Subbab aktif saat ini
const currentSection = computed<SectionItem | null>(() => {
    for (const ch of pedomanData.value.chapters) {
        const sec = ch.sections.find(
            (s) => s.id === activeSectionId.value || s.code === activeSectionId.value,
        );
        if (sec) return sec;
    }
    return pedomanData.value.chapters[0]?.sections[0] || null;
});

// Filter aturan berdasarkan modul dan kata kunci pencarian
const filteredItems = computed<RuleItem[]>(() => {
    if (!currentSection.value) return [];
    let list = currentSection.value.items || [];

    if (selectedModuleId.value !== 'all') {
        list = list.filter((r) => r.module_id === selectedModuleId.value);
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (r) =>
                (r.code && r.code.toLowerCase().includes(q)) ||
                (r.title && r.title.toLowerCase().includes(q)) ||
                (r.name && r.name.toLowerCase().includes(q)) ||
                (r.req && r.req.toLowerCase().includes(q)) ||
                (r.ketentuan && r.ketentuan.toLowerCase().includes(q)) ||
                (r.tolerance && r.tolerance.toLowerCase().includes(q)) ||
                (r.detail && r.detail.toLowerCase().includes(q)) ||
                (r.module_title && r.module_title.toLowerCase().includes(q)),
        );
    }

    return list;
});

const resetSearch = () => {
    searchQuery.value = '';
    selectedModuleId.value = 'all';
};

const copyDocContent = async (text?: string) => {
    if (!text) return;
    try {
        await navigator.clipboard.writeText(text);
        toast.success('Isi dokumen pedoman berhasil disalin ke papan klip.');
    } catch {
        toast.error('Gagal menyalin teks dokumen.');
    }
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6 w-full max-w-[1600px] mx-auto">
        <!-- 1. SOP Header Card (Sesuai Desain Standar Sistem BPS) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-5 sm:p-6 shadow-2xs">
            <div class="flex flex-col-reverse justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <span
                        class="inline-flex items-center rounded-md bg-[#02549a] px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-white uppercase shadow-2xs"
                    >
                        {{ pedomanData.sopTitle }}
                    </span>
                    <h1
                        class="mt-2 text-xl font-extrabold tracking-tight text-neutral-900 sm:text-2xl"
                    >
                        {{ pedomanData.title }}
                    </h1>
                    <p
                        class="mt-1.5 max-w-3xl text-xs leading-relaxed font-medium text-neutral-600 sm:text-sm"
                    >
                        {{ pedomanData.description }}
                    </p>
                </div>

                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#02549a] text-white shadow-sm ring-4 ring-neutral-100"
                >
                    <BookOpen class="h-6 w-6" />
                </div>
            </div>

            <!-- Metadata Row -->
            <div
                class="mt-6 flex flex-wrap items-center gap-6 sm:gap-8 border-t border-neutral-200/80 pt-4 text-xs"
            >
                <div>
                    <span
                        class="block text-[10px] font-bold tracking-wider text-neutral-400 uppercase"
                    >
                        Effective Date
                    </span>
                    <span class="mt-0.5 block font-bold text-neutral-900">
                        {{ pedomanData.effectiveDate }}
                    </span>
                </div>
                <div>
                    <span
                        class="block text-[10px] font-bold tracking-wider text-neutral-400 uppercase"
                    >
                        Authority
                    </span>
                    <span class="mt-0.5 block font-bold text-neutral-900">
                        {{ pedomanData.authority }}
                    </span>
                </div>
                <div>
                    <span
                        class="block text-[10px] font-bold tracking-wider text-neutral-400 uppercase"
                    >
                        Status
                    </span>
                    <span
                        class="mt-0.5 inline-flex items-center gap-1 rounded-md bg-[#02549a] px-2.5 py-0.5 text-xs font-bold text-white shadow-2xs"
                    >
                        <CheckCircle2 class="h-3 w-3 text-emerald-400" />
                        {{ pedomanData.status }}
                    </span>
                </div>
                <div v-if="pedomanData.total_rules || total_rules">
                    <span
                        class="block text-[10px] font-bold tracking-wider text-neutral-400 uppercase"
                    >
                        Total Aturan Database
                    </span>
                    <span
                        class="mt-0.5 inline-flex items-center gap-1 rounded-md border border-neutral-200 bg-neutral-50 px-2.5 py-0.5 text-xs font-bold text-neutral-800"
                    >
                        {{ pedomanData.total_rules || total_rules }} Aturan BPS
                    </span>
                </div>
            </div>
        </div>

        <!-- 2. Main Content Grid (Left Navigation & Right Detail) -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Left Card: Daftar BAB & Subbab Pedoman (4 Cols) -->
            <div class="space-y-4 lg:sticky lg:top-[5.5rem] lg:self-start lg:col-span-4">
                <div
                    v-for="chapter in pedomanData.chapters"
                    :key="chapter.id"
                    class="space-y-3"
                >
                    <Card class="border-neutral-200/90 bg-white shadow-2xs">
                        <CardHeader class="pb-3">
                            <div class="flex items-center justify-between">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#02549a] font-mono text-sm font-bold text-white shadow-2xs"
                                >
                                    {{ chapter.number }}
                                </div>
                                <span
                                    class="text-[11px] font-medium text-neutral-500"
                                >
                                    {{ chapter.sections.length }} Subbab
                                </span>
                            </div>
                            <CardTitle
                                class="mt-3 text-sm leading-snug font-bold text-neutral-900"
                            >
                                {{ chapter.title }}
                            </CardTitle>
                            <CardDescription
                                class="mt-1 text-xs leading-relaxed text-neutral-500"
                            >
                                {{ chapter.description }}
                            </CardDescription>
                        </CardHeader>

                        <CardContent class="space-y-1.5 pt-0">
                            <button
                                v-for="sec in chapter.sections"
                                :key="sec.id"
                                type="button"
                                @click="activeSectionId = sec.id"
                                class="flex w-full cursor-pointer items-center justify-between rounded-lg px-3 py-2.5 text-left text-xs font-medium transition-all"
                                :class="
                                    activeSectionId === sec.id || activeSectionId === sec.code
                                        ? 'bg-[#02549a] font-semibold text-white shadow-2xs'
                                        : 'text-neutral-700 hover:bg-neutral-100'
                                "
                            >
                                <div class="min-w-0 pr-2">
                                    <span class="block truncate">{{ sec.title }}</span>
                                    <span
                                        class="text-[10px] opacity-75 font-normal"
                                        :class="activeSectionId === sec.id || activeSectionId === sec.code ? 'text-sky-100' : 'text-neutral-400'"
                                    >
                                        <template v-if="(sec.rules_count || (sec.items && sec.items.length) || 0) > 0">
                                            {{ sec.rules_count || sec.items.length }} Aturan
                                        </template>
                                        <template v-else>
                                            {{ sec.badge || 'Kerangka Acuan' }}
                                        </template>
                                    </span>
                                </div>
                                <ChevronRight class="h-3.5 w-3.5 shrink-0" />
                            </button>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <!-- Right Card: Detail View (8 Cols) -->
            <div class="space-y-4 lg:col-span-8">
                <Card
                    v-if="currentSection"
                    class="border-neutral-200/90 bg-white shadow-2xs"
                >
                    <CardHeader class="border-b border-neutral-100 pb-4">
                        <div class="mb-2 flex items-center justify-between">
                            <span
                                class="rounded-md border border-neutral-200 bg-neutral-100 px-2 py-0.5 font-mono text-xs font-bold text-neutral-800"
                            >
                                Subbab {{ currentSection.code || currentSection.id }}
                            </span>
                            <span
                                v-if="(currentSection.rules_count || (currentSection.items && currentSection.items.length) || 0) > 0"
                                class="text-xs font-semibold text-neutral-500"
                            >
                                {{ filteredItems.length }} Aturan Terdaftar
                            </span>
                            <span
                                v-else
                                class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-[#02549a]"
                            >
                                {{ currentSection.badge || 'Pedoman & Rubrik Acuan' }}
                            </span>
                        </div>
                        <CardTitle
                            class="text-base font-bold text-neutral-900 sm:text-lg"
                        >
                            {{ currentSection.title }}
                        </CardTitle>
                        <CardDescription class="mt-1 text-xs text-neutral-500">
                            {{ currentSection.summary }}
                        </CardDescription>

                        <!-- Search & Module Filter Toolbar (Hanya untuk tahapan yang memiliki butir aturan) -->
                        <div
                            v-if="(currentSection.rules_count || (currentSection.items && currentSection.items.length) || 0) > 0"
                            class="mt-4 space-y-3 pt-2"
                        >
                            <!-- Search Input -->
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                                />
                                <Input
                                    v-model="searchQuery"
                                    placeholder="Cari kode aturan (misal 4.1.1) atau kata kunci pedoman..."
                                    class="h-9 rounded-lg border-neutral-200 pr-4 pl-9 text-xs shadow-2xs focus-visible:ring-[#02549a]"
                                />
                            </div>

                            <!-- Module Pills Filter (Jika subbab memiliki beberapa modul) -->
                            <div
                                v-if="currentSection.modules && currentSection.modules.length > 1"
                                class="flex items-center gap-1.5 overflow-x-auto pb-1 pt-0.5 text-xs no-scrollbar"
                            >
                                <button
                                    type="button"
                                    @click="selectedModuleId = 'all'"
                                    class="shrink-0 cursor-pointer rounded-md border px-2.5 py-1 text-[11px] font-medium transition-all"
                                    :class="
                                        selectedModuleId === 'all'
                                            ? 'border-[#02549a] bg-[#02549a] text-white shadow-2xs font-semibold'
                                            : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'
                                    "
                                >
                                    Semua Modul ({{ currentSection.items.length }})
                                </button>
                                <button
                                    v-for="mod in currentSection.modules"
                                    :key="mod.id"
                                    type="button"
                                    @click="selectedModuleId = mod.id"
                                    class="shrink-0 cursor-pointer rounded-md border px-2.5 py-1 text-[11px] font-medium transition-all"
                                    :class="
                                        selectedModuleId === mod.id
                                            ? 'border-[#02549a] bg-[#02549a] text-white shadow-2xs font-semibold'
                                            : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50'
                                    "
                                >
                                    {{ mod.code }} ({{ mod.rules_count }})
                                </button>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="space-y-4 pt-4">
                        <!-- TAMPILAN 1: TAHAPAN PEDOMAN & DOKUMEN ACUAN RESMI (Tahapan 1 & 2) -->
                        <div
                            v-if="(currentSection.rules_count || (currentSection.items && currentSection.items.length) || 0) === 0"
                            class="space-y-4"
                        >
                            <div class="rounded-xl border border-sky-200/90 bg-sky-50/70 p-4 text-xs text-sky-950 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                                <div class="flex items-start gap-3">
                                    <Info class="h-5 w-5 text-[#02549a] shrink-0 mt-0.5" />
                                    <div class="space-y-0.5">
                                        <h4 class="font-bold text-neutral-900 text-sm">
                                            {{ currentSection.title }}
                                        </h4>
                                        <p class="text-neutral-600 text-xs leading-relaxed max-w-2xl">
                                            {{ currentSection.summary }}
                                        </p>
                                        <p v-if="currentSection.filename" class="text-[11px] text-neutral-500 font-mono pt-1">
                                            Dokumen Acuan: <span class="text-[#02549a] font-semibold">{{ currentSection.filename }}</span>
                                        </p>
                                    </div>
                                </div>

                                <Button
                                    v-if="currentSection.doc_content"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="h-8 text-xs gap-1.5 rounded-lg border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50 shrink-0 self-start sm:self-auto"
                                    @click="copyDocContent(currentSection.doc_content)"
                                >
                                    <Copy class="w-3.5 h-3.5" />
                                    <span>Salin Teks</span>
                                </Button>
                            </div>

                            <!-- Pratinjau Teks Lengkap Pedoman / Inventarisasi Struktur -->
                            <div class="rounded-xl border border-neutral-800 bg-neutral-950 p-4 sm:p-5 text-emerald-400 font-mono text-[11px] sm:text-xs leading-relaxed max-h-[620px] overflow-y-auto shadow-inner">
                                <pre v-if="currentSection.doc_content" class="whitespace-pre-wrap font-mono">{{ currentSection.doc_content }}</pre>
                                <div v-else class="text-neutral-400 py-10 text-center font-sans text-xs">
                                    Dokumentasi pedoman teknis untuk tahapan ini sedang dipersiapkan.
                                </div>
                            </div>
                        </div>

                        <!-- TAMPILAN 2: TAHAPAN CHECKLIST ATURAN PEMERIKSAAN (Tahap 3 s.d. 9) -->
                        <div v-else class="space-y-4">
                            <div class="flex items-center justify-between">
                                <h3
                                    class="flex items-center gap-2 text-xs font-bold tracking-wider text-neutral-700 uppercase"
                                >
                                    <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                                    Detail Standar & Ketentuan
                                </h3>
                                <span class="text-[11px] text-neutral-400 font-mono">
                                    Menampilkan {{ filteredItems.length }} aturan
                                </span>
                            </div>

                            <!-- Rule Cards List -->
                            <div class="space-y-3">
                                <div
                                    v-for="item in filteredItems"
                                    :key="item.code"
                                    class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50/50 p-4 transition-colors hover:bg-neutral-50"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="rounded border border-neutral-200 bg-white px-2 py-0.5 font-mono text-xs font-bold text-neutral-900 shadow-2xs"
                                        >
                                            Kode {{ item.code }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-neutral-500 truncate">
                                            {{ item.module_title || item.category || 'BAB 4 Standar BPS' }}
                                        </span>
                                    </div>

                                    <h4
                                        class="text-xs font-bold text-neutral-900 sm:text-sm"
                                    >
                                        {{ item.name || item.title }}
                                    </h4>

                                    <div
                                        class="rounded-lg border border-neutral-200/80 bg-white p-3 text-xs leading-relaxed text-neutral-700 shadow-2xs"
                                    >
                                        <strong
                                            class="mb-1 block text-[10px] font-bold tracking-wider text-neutral-500 uppercase"
                                        >
                                            Ketentuan Resmi:
                                        </strong>
                                        <p class="font-medium text-neutral-800">
                                            {{ item.req || item.ketentuan }}
                                        </p>

                                        <div
                                            v-if="item.tolerance || (item.detail && item.detail !== (item.req || item.ketentuan))"
                                            class="mt-2 border-t border-neutral-100 pt-1.5 text-[11px] text-neutral-500"
                                        >
                                            <span class="font-semibold text-neutral-700"
                                                >Penjelasan / Toleransi:</span
                                            >
                                            {{ item.tolerance || item.detail }}
                                        </div>
                                    </div>

                                    <!-- Evaluation Metadata Tags -->
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                        <span
                                            v-if="item.evaluation_mode"
                                            class="inline-flex items-center gap-1 rounded bg-neutral-100 border border-neutral-200/60 px-2 py-0.5 text-[10px] font-medium text-neutral-600"
                                        >
                                            <Eye v-if="item.evaluation_mode === 'vision'" class="h-3 w-3 text-indigo-500" />
                                            <FileText v-else class="h-3 w-3 text-sky-500" />
                                            Mode: {{ item.evaluation_mode === 'vision' ? 'Visual / Layout AI' : 'Teks & Redaksional' }}
                                        </span>
                                        <span
                                            v-if="item.scope"
                                            class="inline-flex items-center gap-1 rounded bg-neutral-100 border border-neutral-200/60 px-2 py-0.5 text-[10px] font-medium text-neutral-600"
                                        >
                                            <Layers class="h-3 w-3 text-emerald-500" />
                                            Cakupan: {{ item.scope === 'document' ? 'Seluruh Dokumen' : 'Per Halaman' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Empty Search Result -->
                            <div
                                v-if="filteredItems.length === 0"
                                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-neutral-200 py-12 text-center"
                            >
                                <SearchX class="h-10 w-10 text-neutral-300" />
                                <h4 class="mt-3 text-sm font-bold text-neutral-800">
                                    Tidak ada aturan yang sesuai
                                </h4>
                                <p class="mt-1 text-xs text-neutral-500 max-w-sm">
                                    Tidak ditemukan aturan dengan kata kunci "{{ searchQuery }}" pada subbab ini.
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="mt-4 h-8 text-xs"
                                    @click="resetSearch"
                                >
                                    <RotateCcw class="mr-1.5 h-3.5 w-3.5" />
                                    Reset Pencarian
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
