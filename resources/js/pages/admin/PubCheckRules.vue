<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, onMounted } from 'vue';
import {
    AlertCircle,
    AlertTriangle,
    BookOpen,
    CheckCircle2,
    ChevronRight,
    Copy,
    Download,
    ExternalLink,
    Eye,
    FileCode,
    FileText,
    Filter,
    Layers,
    ListFilter,
    RotateCcw,
    Search,
    Shield,
    Sparkles,
    X,
} from '@lucide/vue';
import { toast } from 'vue-sonner';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface PubCheckRule {
    id: string;
    code: string;
    mapped_bps_code?: string;
    stage: number;
    dimension: string;
    title: string;
    severity: 'kritis' | 'mayor' | 'minor';
    inspection_type: string;
    reference: string;
    description: string;
    violation_criteria: string;
    recommendation: string;
    is_blocker?: boolean;
}

interface PubCheckStage {
    id: number;
    title: string;
    short_title: string;
    badge: string;
    filename: string;
    summary: string;
}

interface PubCheckDimension {
    code: string;
    name: string;
    description: string;
}

const props = defineProps<{
    catalog: {
        system?: string;
        version?: string;
        pedoman_reference?: string;
        total_stages?: number;
    };
    stages: PubCheckStage[];
    dimensions: PubCheckDimension[];
    rules: PubCheckRule[];
    initialStageDoc?: string;
}>();

// Active tab: 'rules' | 'tahapan' | 'dimensions'
const activeMainTab = ref<'rules' | 'tahapan' | 'dimensions'>('rules');

// Search & Filter State
const searchQuery = ref('');
const selectedStageFilter = ref<string>('all');
const selectedDimensionFilter = ref<string>('all');
const selectedSeverityFilter = ref<string>('all');
const selectedTypeFilter = ref<string>('all');

// Tahapan Reader State
const selectedStageForDoc = ref<number>(1);
const stageDocContent = ref<string>(props.initialStageDoc || '');
const isStageDocLoading = ref<boolean>(false);

// Modal Detail State
const selectedRuleDetail = ref<PubCheckRule | null>(null);
const isDetailModalOpen = ref(false);

const openDetailModal = (rule: PubCheckRule) => {
    selectedRuleDetail.value = rule;
    isDetailModalOpen.value = true;
};

const closeDetailModal = () => {
    selectedRuleDetail.value = null;
    isDetailModalOpen.value = false;
};

const formatRuleCode = (code?: string): string => {
    if (!code) return '';
    return code.replace(/^PUP-/i, '');
};

// Filtered Rules
const filteredRules = computed(() => {
    return props.rules.filter((rule) => {
        // Stage filter
        if (selectedStageFilter.value !== 'all') {
            if (rule.stage !== parseInt(selectedStageFilter.value)) return false;
        }

        // Dimension filter
        if (selectedDimensionFilter.value !== 'all') {
            if (rule.dimension !== selectedDimensionFilter.value) return false;
        }

        // Severity filter
        if (selectedSeverityFilter.value !== 'all') {
            if (rule.severity !== selectedSeverityFilter.value) return false;
        }

        // Inspection type filter
        if (selectedTypeFilter.value !== 'all') {
            if (!rule.inspection_type.toLowerCase().includes(selectedTypeFilter.value.toLowerCase())) return false;
        }

        // Search text
        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase();
            const cleanCode = formatRuleCode(rule.code).toLowerCase();
            const rawCode = (rule.code || '').toLowerCase();
            const matchCode = cleanCode.includes(q) || rawCode.includes(q);
            const matchTitle = rule.title.toLowerCase().includes(q);
            const matchDesc = rule.description.toLowerCase().includes(q);
            const matchRef = rule.reference.toLowerCase().includes(q);
            if (!matchCode && !matchTitle && !matchDesc && !matchRef) return false;
        }

        return true;
    });
});

// Summary Counts
const totalKritis = computed(() => props.rules.filter((r) => r.severity === 'kritis').length);
const totalMayor = computed(() => props.rules.filter((r) => r.severity === 'mayor').length);
const totalMinor = computed(() => props.rules.filter((r) => r.severity === 'minor').length);

// Reset Filters
const resetFilters = () => {
    searchQuery.value = '';
    selectedStageFilter.value = 'all';
    selectedDimensionFilter.value = 'all';
    selectedSeverityFilter.value = 'all';
    selectedTypeFilter.value = 'all';
};

// Fetch Documentation for Stage
const loadStageDoc = async (stageId: number) => {
    selectedStageForDoc.value = stageId;
    isStageDocLoading.value = true;
    try {
        const res = await fetch(`/admin/pubcheck-rules/tahapan/${stageId}`);
        if (!res.ok) throw new Error('Gagal memuat dokumen');
        const data = await res.json();
        stageDocContent.value = data.content || '';
    } catch (e) {
        console.error(e);
        toast.error('Gagal memuat isi teks dokumentasi tahapan.');
    } finally {
        isStageDocLoading.value = false;
    }
};

const copyStageDoc = async () => {
    if (!stageDocContent.value) return;
    try {
        await navigator.clipboard.writeText(stageDocContent.value);
        toast.success('Isi pedoman tahapan disalin ke papan klip.');
    } catch {
        toast.error('Gagal menyalin teks.');
    }
};

const exportCatalogJson = () => {
    const dataStr = 'data:text/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(props.catalog, null, 2));
    const dlAnchorElem = document.createElement('a');
    dlAnchorElem.setAttribute('href', dataStr);
    dlAnchorElem.setAttribute('download', 'katalog_aturan_pubcheck_bps_2023.json');
    dlAnchorElem.click();
    toast.success('Katalog aturan PubCheck berhasil diunduh.');
};

const getSeverityClass = (sev: string) => {
    switch (sev) {
        case 'kritis':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'mayor':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'minor':
            return 'bg-sky-50 text-sky-700 border-sky-200';
        default:
            return 'bg-neutral-50 text-neutral-700 border-neutral-200';
    }
};

const getStageBadge = (stageId: number) => {
    const stage = props.stages.find((s) => s.id === stageId);
    return stage ? stage.badge : `Tahapan ${stageId}`;
};

const getDimensionName = (dimCode: string) => {
    const dim = props.dimensions.find((d) => d.code === dimCode);
    return dim ? dim.name : dimCode;
};
</script>

<template>
    <Head title="Aturan Pemeriksaan (Standar BPS 2023)" />

    <div class="flex flex-col gap-6 p-4 md:p-6 w-full mx-auto max-w-7xl">
        <!-- 1. Header Halaman -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-neutral-200">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                    Katalog Aturan Pemeriksaan
                </h1>
                <p class="text-xs sm:text-sm text-neutral-500 max-w-3xl">
                    Halaman ini menampilkan seluruh aturan baku, formula validasi silang, dan rubrik evaluasi 9 tahapan yang diimplementasikan pada proyek untuk pemeriksaan publikasi BPS.
                </p>
            </div>
        </div>

        <!-- 2. Ringkasan Metrik Cepat -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs">
                <div class="text-[11px] font-semibold text-neutral-500">Total Aturan</div>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold text-neutral-900">{{ rules.length }}</span>
                    <span class="text-[10px] font-medium text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded">Aktif</span>
                </div>
                <div class="text-[10px] text-neutral-400 mt-1">9 Tahapan & 5 Dimensi</div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs">
                <div class="text-[11px] font-semibold text-neutral-500">Tahapan Pemeriksaan</div>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold text-indigo-700">9</span>
                    <span class="text-[10px] text-indigo-600 font-semibold">Tahap</span>
                </div>
                <div class="text-[10px] text-neutral-400 mt-1">Alur verifikasi baku</div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs">
                <div class="text-[11px] font-semibold text-rose-600">Pelanggaran Kritis</div>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold text-rose-600">{{ totalKritis }}</span>
                    <span class="text-[10px] text-rose-600 font-medium bg-rose-50 px-1.5 py-0.5 rounded">Blocker</span>
                </div>
                <div class="text-[10px] text-neutral-400 mt-1">Wajib tuntas sebelum rilis</div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs">
                <div class="text-[11px] font-semibold text-amber-600">Pelanggaran Mayor</div>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold text-amber-600">{{ totalMayor }}</span>
                    <span class="text-[10px] text-amber-600 font-medium bg-amber-50 px-1.5 py-0.5 rounded">Revisi</span>
                </div>
                <div class="text-[10px] text-neutral-400 mt-1">Struktur & format tabel</div>
            </div>

            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs">
                <div class="text-[11px] font-semibold text-sky-600">Pelanggaran Minor</div>
                <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-2xl font-bold text-sky-600">{{ totalMinor }}</span>
                    <span class="text-[10px] text-sky-600 font-medium bg-sky-50 px-1.5 py-0.5 rounded">Saran</span>
                </div>
                <div class="text-[10px] text-neutral-400 mt-1">Ejaan PUEBI & tipografi</div>
            </div>
        </div>

        <!-- 3. Tab Navigasi Utama -->
        <div class="flex items-center gap-2 border-b border-neutral-200">
            <button
                type="button"
                @click="activeMainTab = 'rules'"
                :class="[
                    'px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all flex items-center gap-2',
                    activeMainTab === 'rules'
                        ? 'border-[#02549a] text-[#02549a]'
                        : 'border-transparent text-neutral-500 hover:text-neutral-700'
                ]"
            >
                <Layers class="w-4 h-4" />
                <span>Katalog Aturan ({{ filteredRules.length }})</span>
            </button>
            <button
                type="button"
                @click="activeMainTab = 'tahapan'"
                :class="[
                    'px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all flex items-center gap-2',
                    activeMainTab === 'tahapan'
                        ? 'border-[#02549a] text-[#02549a]'
                        : 'border-transparent text-neutral-500 hover:text-neutral-700'
                ]"
            >
                <BookOpen class="w-4 h-4" />
                <span>Dokumentasi 9 Tahapan Pedoman</span>
            </button>
            <!-- <button
                type="button"
                @click="activeMainTab = 'dimensions'"
                :class="[
                    'px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition-all flex items-center gap-2',
                    activeMainTab === 'dimensions'
                        ? 'border-[#02549a] text-[#02549a]'
                        : 'border-transparent text-neutral-500 hover:text-neutral-700'
                ]"
            >
                <Shield class="w-4 h-4" />
                <span>5 Dimensi Mutu BPS</span>
            </button> -->
        </div>

        <!-- TAB 1: DAFTAR ATURAN & FILTER -->
        <div v-if="activeMainTab === 'rules'" class="space-y-4">
            <!-- Filter Bar -->
            <div class="bg-white p-3.5 rounded-2xl border border-neutral-200/80 shadow-2xs space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                    <!-- Search Input -->
                    <div class="relative lg:col-span-2">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-400" />
                        <Input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Cari kode aturan (K01, D01, dll), judul, kata kunci..."
                            class="pl-9 h-9 text-xs rounded-xl border-neutral-200"
                        />
                    </div>

                    <!-- Stage Filter -->
                    <div>
                        <select
                            v-model="selectedStageFilter"
                            class="w-full h-9 text-xs rounded-xl border border-neutral-200 px-3 bg-white text-neutral-700 focus:outline-none focus:ring-1 focus:ring-[#02549a]"
                        >
                            <option value="all">Semua Tahapan (1 s.d. {{ stages.length }})</option>
                            <option v-for="st in stages" :key="st.id" :value="st.id">
                                Tahapan {{ st.id }}: {{ st.short_title }}
                            </option>
                        </select>
                    </div>

                    <!-- Severity Filter -->
                    <div>
                        <select
                            v-model="selectedSeverityFilter"
                            class="w-full h-9 text-xs rounded-xl border border-neutral-200 px-3 bg-white text-neutral-700 focus:outline-none focus:ring-1 focus:ring-[#02549a]"
                        >
                            <option value="all">Semua Keparahan</option>
                            <option value="kritis">Kritis (Blocker)</option>
                            <option value="mayor">Mayor (Revisi Wajib)</option>
                            <option value="minor">Minor (Penyempurnaan)</option>
                        </select>
                    </div>

                    <!-- Dimension Filter -->
                    <div>
                        <select
                            v-model="selectedDimensionFilter"
                            class="w-full h-9 text-xs rounded-xl border border-neutral-200 px-3 bg-white text-neutral-700 focus:outline-none focus:ring-1 focus:ring-[#02549a]"
                        >
                            <option value="all">Semua Dimensi</option>
                            <option v-for="d in dimensions" :key="d.code" :value="d.code">
                                {{ d.code }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Active Filters Count & Reset -->
                <div class="flex items-center justify-between text-xs text-neutral-500 pt-1 border-t border-neutral-100">
                    <div>
                        Menampilkan <span class="font-bold text-neutral-800">{{ filteredRules.length }}</span> dari {{ rules.length }} aturan
                    </div>
                    <button
                        v-if="searchQuery || selectedStageFilter !== 'all' || selectedSeverityFilter !== 'all' || selectedDimensionFilter !== 'all'"
                        type="button"
                        class="text-xs text-[#02549a] font-bold hover:underline flex items-center gap-1"
                        @click="resetFilters"
                    >
                        <RotateCcw class="w-3.5 h-3.5" />
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- Table Card -->
            <div class="bg-white rounded-2xl border border-neutral-200/80 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-neutral-50/80 border-b border-neutral-200 text-neutral-600 font-bold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-3.5">Kode Aturan</th>
                                <th class="py-3 px-3.5">Tahapan & Dimensi</th>
                                <th class="py-3 px-3.5">Unsur Pemeriksaan & Ketentuan</th>
                                <th class="py-3 px-3.5">Keparahan</th>
                                <th class="py-3 px-3.5">Metode Audit</th>
                                <th class="py-3 px-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-neutral-800">
                            <tr
                                v-for="r in filteredRules"
                                :key="r.id"
                                class="hover:bg-neutral-50/70 transition-colors"
                            >
                                <!-- Kode Aturan -->
                                <td class="py-3 px-3.5 align-top whitespace-nowrap">
                                    <div class="font-bold font-mono text-[#02549a] text-[13px]">{{ formatRuleCode(r.code) }}</div>
                                </td>

                                <!-- Tahapan & Dimensi -->
                                <td class="py-3 px-3.5 align-top whitespace-nowrap">
                                    <div class="font-semibold text-neutral-900">
                                        {{ getStageBadge(r.stage) }}
                                    </div>
                                    <div class="text-[10px] text-neutral-400 mt-0.5">
                                        {{ r.dimension }}
                                    </div>
                                </td>

                                <!-- Judul & Ketentuan -->
                                <td class="py-3 px-3.5 align-top max-w-md">
                                    <div class="font-bold text-neutral-900 text-xs sm:text-[13px] leading-snug">
                                        {{ r.title }}
                                    </div>
                                    <div class="text-neutral-500 text-[11px] mt-1 line-clamp-2 leading-relaxed">
                                        {{ r.description }}
                                    </div>
                                    <div class="text-[10px] text-neutral-400 font-medium mt-1 flex items-center gap-1">
                                        <BookOpen class="w-3 h-3 text-neutral-400" />
                                        <span>{{ r.reference }}</span>
                                    </div>
                                </td>

                                <!-- Keparahan -->
                                <td class="py-3 px-3.5 align-top whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border',
                                            getSeverityClass(r.severity)
                                        ]"
                                    >
                                        <AlertTriangle v-if="r.severity === 'kritis'" class="w-3 h-3 text-rose-600" />
                                        <AlertCircle v-else-if="r.severity === 'mayor'" class="w-3 h-3 text-amber-600" />
                                        <CheckCircle2 v-else class="w-3 h-3 text-sky-600" />
                                        {{ r.severity }}
                                    </span>
                                    <div v-if="r.is_blocker" class="text-[9px] font-bold text-rose-600 mt-0.5">
                                        *BLOCKER RILIS
                                    </div>
                                </td>

                                <!-- Metode Audit -->
                                <td class="py-3 px-3.5 align-top whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-neutral-100 text-neutral-700">
                                        <FileCode class="w-3 h-3 text-neutral-500" />
                                        {{ r.inspection_type }}
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3 px-3.5 align-top text-right whitespace-nowrap">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="h-7 text-xs px-2.5 rounded-lg border-neutral-200 text-neutral-700 hover:bg-neutral-100"
                                        @click="openDetailModal(r)"
                                    >
                                        <Eye class="w-3.5 h-3.5 mr-1" />
                                        Detail
                                    </Button>
                                </td>
                            </tr>

                            <tr v-if="filteredRules.length === 0">
                                <td colspan="6" class="text-center py-10 text-neutral-400">
                                    Tidak ada aturan yang cocok dengan kriteria pencarian Anda.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: DOKUMENTASI LENGKAP 9 TAHAPAN PEDOMAN -->
        <div v-else-if="activeMainTab === 'tahapan'" class="grid grid-cols-1 lg:grid-cols-4 gap-4">
            <!-- Stage Selector List -->
            <div class="lg:col-span-1 space-y-2">
                <div class="text-xs font-bold uppercase tracking-wider text-neutral-400 px-1">
                    9 Tahapan Pemeriksaan
                </div>
                <div class="space-y-1.5">
                    <button
                        v-for="st in stages"
                        :key="st.id"
                        type="button"
                        @click="loadStageDoc(st.id)"
                        :class="[
                            'w-full text-left p-3 rounded-xl border text-xs transition-all flex flex-col gap-1',
                            selectedStageForDoc === st.id
                                ? 'bg-indigo-50/80 border-indigo-200 text-indigo-900 shadow-2xs font-semibold'
                                : 'bg-white border-neutral-200/80 text-neutral-600 hover:bg-neutral-50'
                        ]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-bold">Tahap {{ st.id }}</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-white text-neutral-600 border border-neutral-200 font-mono">
                                {{ st.badge }}
                            </span>
                        </div>
                        <div class="text-[11px] leading-tight line-clamp-2" :class="selectedStageForDoc === st.id ? 'text-indigo-950 font-bold' : 'text-neutral-500'">
                            {{ st.short_title }}
                        </div>
                    </button>
                </div>
            </div>

            <!-- Stage Content Reader -->
            <div class="lg:col-span-3 bg-white rounded-2xl border border-neutral-200/80 shadow-2xs p-4 sm:p-5 flex flex-col h-[750px]">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100 shrink-0">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-neutral-900">
                            {{ stages.find(s => s.id === selectedStageForDoc)?.title }}
                        </h2>
                        <p class="text-xs text-neutral-400 mt-0.5">
                            Berkas: <span class="font-mono text-neutral-600">{{ stages.find(s => s.id === selectedStageForDoc)?.filename }}</span>
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 text-xs gap-1.5 rounded-xl border-neutral-200 text-neutral-700 hover:bg-neutral-50"
                        @click="copyStageDoc"
                    >
                        <Copy class="w-3.5 h-3.5" />
                        <span>Salin Teks</span>
                    </Button>
                </div>

                <!-- Content Area -->
                <div class="mt-3 flex-1 overflow-y-auto bg-neutral-900 rounded-xl p-4 text-emerald-400 font-mono text-[11px] sm:text-xs leading-relaxed">
                    <div v-if="isStageDocLoading" class="flex items-center justify-center h-full text-neutral-400">
                        Memuat dokumentasi tahapan...
                    </div>
                    <pre v-else class="whitespace-pre-wrap font-mono">{{ stageDocContent }}</pre>
                </div>
            </div>
        </div>

        <!-- TAB 3: 5 DIMENSI STANDAR BPS -->
        <div v-else-if="activeMainTab === 'dimensions'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="(dim, idx) in dimensions"
                    :key="dim.code"
                    class="bg-white p-5 rounded-2xl border border-neutral-200/80 shadow-2xs space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-neutral-100 text-neutral-800">
                            {{ dim.code }}
                        </span>
                        <span class="text-xs font-semibold text-neutral-400">Dimensi #{{ idx + 1 }}</span>
                    </div>

                    <h3 class="text-base font-bold text-neutral-900 leading-snug">
                        {{ dim.name }}
                    </h3>

                    <p class="text-xs text-neutral-600 leading-relaxed">
                        {{ dim.description }}
                    </p>

                    <!-- Related Rules Count -->
                    <div class="pt-2 border-t border-neutral-100 flex items-center justify-between text-xs">
                        <span class="text-neutral-500 font-medium">Jumlah Aturan Terkait:</span>
                        <span class="font-bold text-[#02549a]">
                            {{ rules.filter(r => r.dimension === dim.code).length }} Aturan
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL DETAIL ATURAN -->
        <div
            v-if="isDetailModalOpen && selectedRuleDetail"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <div class="bg-white rounded-2xl border border-neutral-200 shadow-xl w-full max-w-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
                <!-- Modal Header -->
                <div class="px-5 py-4 border-b border-neutral-100 flex items-center justify-between bg-neutral-50/70">
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold text-base text-[#02549a]">
                            {{ formatRuleCode(selectedRuleDetail.code) }}
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border',
                                getSeverityClass(selectedRuleDetail.severity)
                            ]"
                        >
                            {{ selectedRuleDetail.severity }}
                        </span>
                    </div>

                    <button
                        type="button"
                        class="p-1 rounded-lg text-neutral-400 hover:text-neutral-600 hover:bg-neutral-100"
                        @click="closeDetailModal"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs sm:text-[13px]">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Unsur Pemeriksaan</div>
                        <div class="text-base font-bold text-neutral-900 mt-0.5">
                            {{ selectedRuleDetail.title }}
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 bg-neutral-50 rounded-xl border border-neutral-100">
                        <div>
                            <span class="text-[11px] text-neutral-400 block font-medium">Tahapan Audit:</span>
                            <span class="font-bold text-neutral-800">{{ getStageBadge(selectedRuleDetail.stage) }}</span>
                        </div>
                        <div>
                            <span class="text-[11px] text-neutral-400 block font-medium">Metode Evaluasi:</span>
                            <span class="font-bold text-neutral-800">{{ selectedRuleDetail.inspection_type }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-[11px] text-neutral-400 block font-medium">Standar Acuan BPS:</span>
                            <span class="font-bold text-neutral-800">{{ selectedRuleDetail.reference }}</span>
                        </div>
                    </div>

                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">Deskripsi & Ketentuan Standar</div>
                        <p class="text-neutral-700 leading-relaxed mt-1">
                            {{ selectedRuleDetail.description }}
                        </p>
                    </div>

                    <div class="p-3 bg-rose-50/70 border border-rose-200/80 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700 flex items-center gap-1.5">
                            <AlertTriangle class="w-3.5 h-3.5" />
                            Kriteria Pelanggaran / Galat
                        </div>
                        <p class="text-rose-900 text-xs leading-relaxed">
                            {{ selectedRuleDetail.violation_criteria }}
                        </p>
                    </div>

                    <div class="p-3 bg-emerald-50/70 border border-emerald-200/80 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            Rekomendasi Tindak Lanjut
                        </div>
                        <p class="text-emerald-900 text-xs leading-relaxed">
                            {{ selectedRuleDetail.recommendation }}
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-5 py-3 border-t border-neutral-100 bg-neutral-50/70 flex justify-end">
                    <Button
                        type="button"
                        class="h-8 px-4 text-xs font-bold bg-neutral-800 hover:bg-neutral-900 text-white rounded-xl"
                        @click="closeDetailModal"
                    >
                        Tutup
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
