<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    AlertCircle,
    AlertTriangle,
    CheckCircle2,
    Copy,
    Download,
    Eye,
    FileText,
    Layers,
    Search,
    Sparkles,
} from '@lucide/vue';
import { toast } from 'vue-sonner';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export interface PubCheckOccurrenceItem {
    page_pdf: number;
    page_book?: string;
    bbox?: { x: number; y: number; width: number; height: number } | number[] | null;
    page_width?: number;
    page_height?: number;
    matched_text?: string;
    description?: string;
}

export interface PubCheckFindingItem {
    id: string;
    stage: number;
    category: string;
    title: string;
    status?: 'Tidak Sesuai' | 'Verifikasi' | 'Sesuai';
    severity?: 'kritis' | 'mayor' | 'minor' | string;
    page_pdf: number;
    page_book: string;
    description: string;
    suggestion?: string;
    recommendation?: string;
    bbox?: { x: number; y: number; width: number; height: number } | number[] | null;
    page_width?: number;
    page_height?: number;
    matched_text?: string;
    rule_code?: string;
    rule_id?: string;
    evidence_snippet?: string;
    occurrence_count?: number;
    pages_list?: number[];
    occurrences?: PubCheckOccurrenceItem[];
}

export interface PubCheckData {
    pub_name?: string;
    filename?: string;
    total_pages?: number;
    stats?: {
        total_findings: number;
        kritis?: number;
        mayor?: number;
        minor?: number;
        sesuai?: number;
        tidak_sesuai?: number;
        verifikasi?: number;
        total_stages?: number;
    };
    findings?: PubCheckFindingItem[];
    stages?: Record<string | number, {
        id?: number;
        stage?: number;
        title: string;
        status: string;
        summary: string;
        page_range?: string;
        findings_count?: number;
        kritis?: number;
        mayor?: number;
        minor?: number;
        applicable?: boolean;
        details?: string[];
        action_plan?: string[];
    }>;
    report_txt?: string;
}

const props = defineProps<{
    pubcheckData: PubCheckData | null;
    currentPage: number;
    activeMode?: 'pubcheck' | 'katalog';
}>();

const emit = defineEmits<{
    (e: 'selectPage', page: number, bbox?: any, finding?: PubCheckFindingItem): void;
    (e: 'switchMode', mode: 'pubcheck' | 'katalog'): void;
}>();

const findingsList = computed<PubCheckFindingItem[]>(() => {
    return props.pubcheckData?.findings || [];
});

const kritisFindings = computed(() => {
    return findingsList.value.filter((f) => (f.severity || '').toLowerCase() === 'kritis');
});

const mayorFindings = computed(() => {
    return findingsList.value.filter((f) => (f.severity || '').toLowerCase() === 'mayor');
});

const minorFindings = computed(() => {
    return findingsList.value.filter(
        (f) => (f.severity || '').toLowerCase() === 'minor' || !f.severity,
    );
});

// Sub-tab selection: 'kritis' | 'mayor' | 'minor' | 'stages' | 'report'
// Defaultkan ke tab yang memiliki temuan: Kritis -> Mayor -> Minor
const activeSubTab = ref<'kritis' | 'mayor' | 'minor' | 'stages' | 'report'>('mayor');

// Set tab awal sesuai prioritas saat data termuat
watch(
    () => findingsList.value.length,
    () => {
        if (kritisFindings.value.length > 0) {
            activeSubTab.value = 'kritis';
        } else if (mayorFindings.value.length > 0) {
            activeSubTab.value = 'mayor';
        } else {
            activeSubTab.value = 'minor';
        }
    },
    { immediate: true },
);

// Search & Stage Filter
const searchQuery = ref('');
const stageFilter = ref<string>('all');

// Temuan terfilter per subtab yang sedang aktif
const currentTabFindings = computed(() => {
    let list: PubCheckFindingItem[] = [];
    if (activeSubTab.value === 'kritis') list = kritisFindings.value;
    else if (activeSubTab.value === 'mayor') list = mayorFindings.value;
    else if (activeSubTab.value === 'minor') list = minorFindings.value;
    else return [];

    return list.filter((f) => {
        // Stage filter
        if (stageFilter.value !== 'all') {
            if (f.stage !== parseInt(stageFilter.value)) return false;
        }

        // Search text
        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase();
            const matchId = (f.id || '').toLowerCase().includes(q);
            const matchTitle = (f.title || '').toLowerCase().includes(q);
            const matchDesc = (f.description || '').toLowerCase().includes(q);
            const matchSugg = (f.suggestion || f.recommendation || '').toLowerCase().includes(q);
            const matchCat = (f.category || '').toLowerCase().includes(q);
            if (!matchId && !matchTitle && !matchDesc && !matchSugg && !matchCat) return false;
        }

        return true;
    });
});

const stagesDict = computed(() => {
    return props.pubcheckData?.stages || {};
});

const orderedStages = computed(() => {
    const dict = stagesDict.value || {};
    const list = Object.entries(dict)
        .map(([k, val]) => ({
            id: Number((val as any)?.id ?? (val as any)?.stage ?? k),
            title: (val as any)?.title || `Tahapan ${k}`,
            status: (val as any)?.status || 'Selesai',
            summary: (val as any)?.summary || 'Pemeriksaan tahap ini telah dievaluasi.',
            page_range: (val as any)?.page_range || '',
            details: Array.isArray((val as any)?.details) ? (val as any).details : [],
            findings_count: (val as any)?.findings_count,
            kritis: (val as any)?.kritis,
            mayor: (val as any)?.mayor,
            minor: (val as any)?.minor,
        }))
        .filter((s) => !Number.isNaN(s.id) && s.id > 0);
    list.sort((a, b) => a.id - b.id);
    if (list.length > 0) return list;
    return Array.from({ length: 9 }, (_, i) => ({
        id: i + 1,
        title: `Tahapan ${i + 1}`,
        status: 'Selesai',
        summary: 'Pemeriksaan tahap ini telah dievaluasi.',
        page_range: '',
        details: [] as string[],
        findings_count: undefined,
        kritis: undefined,
        mayor: undefined,
        minor: undefined,
    }));
});

const reportTxt = computed(() => {
    return props.pubcheckData?.report_txt || '';
});

const copyReport = async () => {
    if (!reportTxt.value) return;
    try {
        await navigator.clipboard.writeText(reportTxt.value);
        toast.success('Laporan pemeriksaan berhasil disalin.');
    } catch {
        toast.error('Gagal menyalin laporan.');
    }
};

const downloadReport = () => {
    if (!reportTxt.value) return;
    const blob = new Blob([reportTxt.value], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `laporan_pemeriksaan_${props.pubcheckData?.pub_name || 'publikasi'}.txt`;
    a.click();
    URL.revokeObjectURL(url);
    toast.success('Berkas laporan .TXT berhasil diunduh.');
};
</script>

<template>
    <div class="flex flex-col h-full bg-white border-r border-neutral-200 select-text overflow-hidden">
        <!-- 1. Header Toolbar: PubCheck 3 Branding & Ringkasan Metrik -->
        <div class="p-3 sm:p-3.5 border-b border-neutral-200 bg-neutral-50/90 space-y-2.5 shrink-0">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#02549a] text-white font-bold text-xs shadow-xs">
                    <span>Pemeriksaan ({{ orderedStages.length }} Tahapan Dinamis)</span>
                    <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full bg-white/20 font-mono">
                        {{ findingsList.length }} Temuan
                    </span>
                </div>

                <div class="flex items-center gap-1.5 text-[11px] font-mono">
                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold border border-rose-200">
                        {{ kritisFindings.length }} Kritis
                    </span>
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold border border-amber-200">
                        {{ mayorFindings.length }} Mayor
                    </span>
                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-bold border border-blue-200">
                        {{ minorFindings.length }} Minor
                    </span>
                </div>
            </div>

            <!-- Tab Menu: Terpisah per Kritis, Mayor, Minor, 9 Tahapan, dan Laporan Baku .TXT -->
            <div class="flex items-center gap-1 border-b border-neutral-200 pt-1 overflow-x-auto no-scrollbar">
                <!-- 1. Tab Kritis -->
                <button
                    type="button"
                    @click="activeSubTab = 'kritis'"
                    :class="[
                        'px-3 py-1.5 text-xs font-bold border-b-2 transition-all flex items-center gap-1.5 shrink-0 cursor-pointer',
                        activeSubTab === 'kritis'
                            ? 'border-rose-600 text-rose-700 bg-rose-50/60 rounded-t-md'
                            : 'border-transparent text-neutral-500 hover:text-neutral-800'
                    ]"
                >
                    <AlertTriangle class="w-3.5 h-3.5 text-rose-600" />
                    <span>Kritis ({{ kritisFindings.length }})</span>
                </button>

                <!-- 2. Tab Mayor -->
                <button
                    type="button"
                    @click="activeSubTab = 'mayor'"
                    :class="[
                        'px-3 py-1.5 text-xs font-bold border-b-2 transition-all flex items-center gap-1.5 shrink-0 cursor-pointer',
                        activeSubTab === 'mayor'
                            ? 'border-amber-500 text-amber-800 bg-amber-50/60 rounded-t-md'
                            : 'border-transparent text-neutral-500 hover:text-neutral-800'
                    ]"
                >
                    <AlertCircle class="w-3.5 h-3.5 text-amber-600" />
                    <span>Mayor ({{ mayorFindings.length }})</span>
                </button>

                <!-- 3. Tab Minor -->
                <button
                    type="button"
                    @click="activeSubTab = 'minor'"
                    :class="[
                        'px-3 py-1.5 text-xs font-bold border-b-2 transition-all flex items-center gap-1.5 shrink-0 cursor-pointer',
                        activeSubTab === 'minor'
                            ? 'border-blue-600 text-blue-700 bg-blue-50/60 rounded-t-md'
                            : 'border-transparent text-neutral-500 hover:text-neutral-800'
                    ]"
                >
                    <FileText class="w-3.5 h-3.5 text-blue-600" />
                    <span>Minor ({{ minorFindings.length }})</span>
                </button>

                <!-- 4. Tab Tahapan Audit Dinamis -->
                <button
                    type="button"
                    @click="activeSubTab = 'stages'"
                    :class="[
                        'px-3 py-1.5 text-xs font-bold border-b-2 transition-all flex items-center gap-1.5 shrink-0 cursor-pointer',
                        activeSubTab === 'stages'
                            ? 'border-[#02549a] text-[#02549a] bg-blue-50/40 rounded-t-md'
                            : 'border-transparent text-neutral-500 hover:text-neutral-800'
                    ]"
                >
                    <Layers class="w-3.5 h-3.5" />
                    <span>{{ orderedStages.length }} Tahapan Audit</span>
                </button>

                <!-- 5. Tab Laporan Baku .TXT (Menampilkan Keseluruhan Temuan) -->
                <button
                    type="button"
                    @click="activeSubTab = 'report'"
                    :class="[
                        'px-3 py-1.5 text-xs font-bold border-b-2 transition-all flex items-center gap-1.5 shrink-0 cursor-pointer',
                        activeSubTab === 'report'
                            ? 'border-[#02549a] text-[#02549a] bg-blue-50/40 rounded-t-md'
                            : 'border-transparent text-neutral-500 hover:text-neutral-800'
                    ]"
                >
                    <FileText class="w-3.5 h-3.5" />
                    <span>Laporan Baku .TXT</span>
                </button>
            </div>
        </div>

        <!-- 2. KONTEN TAB TEMUAN (KRITIS, MAYOR, MINOR) - MODEL DAFTAR KARTU/ITEM (TANPA TABEL) -->
        <div
            v-if="['kritis', 'mayor', 'minor'].includes(activeSubTab)"
            class="flex flex-col flex-1 min-h-0 overflow-hidden bg-neutral-100/50"
        >
            <!-- Filter & Search Controls -->
            <div class="p-2.5 border-b border-neutral-200 bg-white grid grid-cols-1 sm:grid-cols-3 gap-2 shrink-0">
                <div class="sm:col-span-2 relative">
                    <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-neutral-400" />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        :placeholder="`Cari temuan ${activeSubTab}...`"
                        class="pl-8 h-8 text-xs rounded-lg border-neutral-200 bg-neutral-50/60 focus:bg-white"
                    />
                </div>
                <div>
                    <select
                        v-model="stageFilter"
                        class="w-full h-8 text-xs rounded-lg border border-neutral-200 px-2 bg-white text-neutral-700 focus:outline-none"
                    >
                        <option value="all">Semua Tahap (1–{{ orderedStages.length }})</option>
                        <option v-for="stg in orderedStages" :key="stg.id" :value="stg.id.toString()">
                            Tahapan {{ stg.id }}: {{ stg.title.replace(/^Tahap\s+\d+:\s*/i, '').slice(0, 28) }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Daftar Item Temuan (List Card) -->
            <div class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-3">
                <!-- Empty State jika tidak ada temuan pada kategori ini -->
                <div
                    v-if="currentTabFindings.length === 0"
                    class="flex flex-col items-center justify-center py-12 px-4 text-center bg-white rounded-xl border border-neutral-200/80 space-y-3 shadow-2xs"
                >
                    <div
                        class="h-12 w-12 rounded-full flex items-center justify-center"
                        :class="activeSubTab === 'kritis' ? 'bg-emerald-100 text-emerald-600' : 'bg-neutral-100 text-neutral-500'"
                    >
                        <CheckCircle2 v-if="activeSubTab === 'kritis'" class="w-6 h-6" />
                        <FileText v-else class="w-6 h-6" />
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                            {{ activeSubTab === 'kritis' ? 'Tidak Ditemukan Catatan Kritis' : 'Tidak Ada Temuan' }}
                        </h4>
                        <p class="text-xs text-neutral-500 mt-1 max-w-sm">
                            {{
                                activeSubTab === 'kritis'
                                    ? 'Naskah publikasi ini bebas dari pelanggaran fatal/blocker rilis sesuai Pedoman BPS 2023.'
                                    : 'Tidak ada catatan temuan yang sesuai dengan filter pencarian.'
                            }}
                        </p>
                    </div>
                </div>

                <!-- Kartu Setiap Temuan -->
                <div
                    v-for="(f, idx) in currentTabFindings"
                    :key="f.id || idx"
                    class="bg-white rounded-xl border border-neutral-200/90 p-3.5 sm:p-4 shadow-2xs hover:border-blue-300 hover:shadow-xs transition-all space-y-2.5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span class="shrink-0 px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-neutral-100 text-neutral-600 border border-neutral-200">
                                #{{ idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        v-if="f.severity === 'kritis'"
                                        class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-rose-600 text-white"
                                    >
                                        [KRITIS]
                                    </span>
                                    <span
                                        v-else-if="f.severity === 'mayor'"
                                        class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-500 text-white"
                                    >
                                        [MAYOR]
                                    </span>
                                    <span
                                        v-else
                                        class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800 border border-blue-200"
                                    >
                                        [MINOR]
                                    </span>

                                    <h4
                                        class="text-xs sm:text-sm font-bold text-neutral-900 leading-snug cursor-pointer hover:text-blue-700 transition-colors"
                                        @click="emit('selectPage', f.page_pdf, f.bbox, f)"
                                    >
                                        {{ f.title }}
                                    </h4>
                                </div>
                                <div class="text-[11px] text-neutral-500 mt-0.5">
                                    Tahapan {{ f.stage }} • {{ f.category }}
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Lompat ke Halaman PDF -->
                        <button
                            type="button"
                            @click="emit('selectPage', f.page_pdf, f.bbox, f)"
                            class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-600 hover:text-white transition-all cursor-pointer shadow-2xs"
                            :title="`Buka dan sorot Halaman ${f.page_pdf} pada PDF`"
                        >
                            <Eye class="w-3.5 h-3.5" />
                            <span>Hal. {{ f.page_pdf }}</span>
                            <span v-if="f.page_book" class="text-[10px] opacity-80">(Buku: {{ f.page_book }})</span>
                        </button>
                    </div>

                    <!-- Uraian Temuan -->
                    <div class="text-xs text-neutral-800 leading-relaxed bg-neutral-50/90 p-2.5 rounded-lg border border-neutral-200/70">
                        <span class="font-bold text-neutral-900">Temuan:</span> {{ f.description }}
                    </div>

                    <!-- Kemunculan Halaman Terkelompok (Clickable Bbox Pills) -->
                    <div
                        v-if="f.occurrences && f.occurrences.length > 1"
                        class="flex flex-wrap items-center gap-1.5 px-2.5 py-2 rounded-lg bg-blue-50/60 border border-blue-200/70"
                    >
                        <span class="text-[11px] font-bold text-blue-900 mr-1">
                            Lokasi Kemunculan ({{ f.occurrence_count || f.occurrences.length }} halaman):
                        </span>
                        <button
                            v-for="(occ, oIdx) in f.occurrences"
                            :key="`${f.id}-occ-${oIdx}`"
                            type="button"
                            @click="emit('selectPage', occ.page_pdf, occ.bbox, { ...f, page_pdf: occ.page_pdf, page_book: occ.page_book || f.page_book, bbox: occ.bbox || f.bbox, page_width: occ.page_width || f.page_width, page_height: occ.page_height || f.page_height, matched_text: occ.matched_text || f.matched_text })"
                            class="px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold border transition-all cursor-pointer"
                            :class="currentPage === occ.page_pdf
                                ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                                : 'bg-white text-blue-700 border-blue-200 hover:bg-blue-100'"
                            :title="occ.description || `Sorot kemunculan di PDF Hal. ${occ.page_pdf}`"
                        >
                            Hal. {{ occ.page_pdf }}
                        </button>
                    </div>

                    <!-- Rekomendasi / Saran Perbaikan -->
                    <div
                        v-if="f.recommendation || f.suggestion"
                        class="text-xs text-emerald-950 bg-emerald-50/90 border border-emerald-200 p-2.5 rounded-lg leading-relaxed flex items-start gap-2"
                    >
                        <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                        <div>
                            <span class="font-bold text-emerald-900">Rekomendasi / Saran:</span>
                            {{ f.recommendation || f.suggestion }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. KONTEN TAB TAHAPAN AUDIT DINAMIS -->
        <div v-else-if="activeSubTab === 'stages'" class="flex-1 overflow-y-auto p-4 space-y-3">
            <div class="rounded-xl border border-blue-200/80 bg-blue-50/70 px-3.5 py-2.5 text-[11px] text-blue-900">
                <span class="font-bold">Tahapan Adaptif Otomatis:</span> Susunan tahapan pemeriksaan dan cakupan bab menyesuaikan otomatis dengan isi Daftar Isi dan struktur halaman file ini (tidak dipatok jumlah bab tetap).
            </div>

            <div
                v-for="stg in orderedStages"
                :key="stg.id"
                class="bg-white rounded-xl border border-neutral-200 p-3.5 shadow-2xs hover:border-blue-300 transition-all space-y-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">
                            {{ stg.id }}
                        </span>
                        <h4 class="text-xs sm:text-sm font-bold text-neutral-900 truncate" :title="stg.title">
                            {{ stg.title }}
                        </h4>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span v-if="stg.page_range" class="text-[10px] px-2 py-0.5 rounded-full font-mono bg-neutral-100 text-neutral-600 border border-neutral-200">
                            {{ stg.page_range }}
                        </span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ stg.status || 'Selesai' }}
                        </span>
                    </div>
                </div>

                <p class="text-xs text-neutral-600 leading-relaxed">
                    {{ stg.summary || 'Pemeriksaan tahap ini telah dievaluasi.' }}
                </p>

                <ul
                    v-if="stg.details && stg.details.length > 0"
                    class="rounded-lg bg-neutral-50 border border-neutral-200/70 px-3 py-2 space-y-1 text-[11px] text-neutral-700 list-disc pl-6"
                >
                    <li v-for="(d, dIdx) in stg.details" :key="`${stg.id}-d-${dIdx}`">
                        {{ d }}
                    </li>
                </ul>

                <div class="text-[11px] font-semibold text-neutral-500 pt-1 flex items-center justify-between">
                    <span>Temuan Tahapan:</span>
                    <span class="font-bold text-[#02549a]">
                        {{ findingsList.filter((f) => f.stage === stg.id).length }} Catatan
                    </span>
                </div>
            </div>
        </div>

        <!-- 4. KONTEN TAB LAPORAN AKHIR CATATAN PEMERIKSAAN (.TXT) DENGAN TULISAN PUTIH SEPERTI PADA GAMBAR -->
        <div v-else-if="activeSubTab === 'report'" class="flex-1 flex flex-col p-3.5 sm:p-4 overflow-hidden bg-neutral-900">
            <!-- Header Kartu Laporan Sesuai Gambar -->
            <div class="flex items-center justify-between pb-3 border-b border-neutral-800 shrink-0">
                <div class="flex items-center gap-2">
                    <FileText class="w-4 h-4 text-blue-400" />
                    <h3 class="text-xs sm:text-sm font-bold text-white">
                        Laporan Akhir Catatan Pemeriksaan (.TXT)
                    </h3>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-7.5 text-xs gap-1.5 rounded-lg border-neutral-700 bg-neutral-800/80 text-neutral-200 hover:bg-neutral-700 hover:text-white"
                        @click="copyReport"
                    >
                        <Copy class="w-3.5 h-3.5" />
                        <span>Salin Teks</span>
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        class="h-7.5 text-xs gap-1.5 rounded-lg bg-[#0284c7] hover:bg-[#0369a1] text-white shadow-xs font-bold"
                        @click="downloadReport"
                    >
                        <Download class="w-3.5 h-3.5" />
                        <span>Unduh .TXT</span>
                    </Button>
                </div>
            </div>

            <!-- Kontainer Teks Monospace Hitam dengan Tulisan Putih (Bukan Hijau) -->
            <div class="mt-3 flex-1 overflow-y-auto bg-[#0a0f1d] rounded-xl p-4 border border-neutral-800 shadow-inner">
                <pre class="whitespace-pre-wrap font-mono text-xs leading-relaxed text-white select-text">{{ reportTxt }}</pre>
            </div>
        </div>
    </div>
</template>
