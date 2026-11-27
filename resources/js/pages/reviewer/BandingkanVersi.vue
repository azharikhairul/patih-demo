<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import BandingkanHeader from '@/components/reviewer/bandingkan-versi/BandingkanHeader.vue';
import BandingkanSelectorCard from '@/components/reviewer/bandingkan-versi/BandingkanSelectorCard.vue';
import BandingkanDiffTable from '@/components/reviewer/bandingkan-versi/BandingkanDiffTable.vue';

export interface VersionFinding {
    id?: string;
    ruleCode: string;
    title: string;
    category: string;
    status: string;
    ruleDetail?: string;
    halaman?: number;
    ketentuanStandard?: string;
    temuanSistem?: string;
    catatanAI?: string;
    evidenceType?: string;
    evidenceData?: any;
    isVerified?: boolean;
    catatanPetugas?: string;
}

export interface AvailableVersion {
    id: number;
    versi: number;
    versiLabel: string;
    nama_file: string;
    status: string;
    status_raw: string;
    jumlah_halaman?: number;
    created_at: string;
    keterangan: string;
    preview_url: string;
    download_url: string;
    workspace_url: string;
    stats: {
        total: number;
        sesuai: number;
        tidakSesuai: number;
        verifikasi: number;
        score: number;
    };
    findings: VersionFinding[];
}

export interface DiffRuleItem {
    ruleCode: string;
    title: string;
    category: string;
    ketentuanStandard: string;
    evidenceType?: string;
    itemA?: VersionFinding;
    itemB?: VersionFinding;
    statusA: 'Kritis' | 'Mayor' | 'Minor' | 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi' | 'Tidak Berlaku' | 'Belum Dievaluasi' | 'Tidak Ada';
    statusB: 'Kritis' | 'Mayor' | 'Minor' | 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi' | 'Tidak Berlaku' | 'Belum Dievaluasi' | 'Tidak Ada';
    halamanA?: number;
    halamanB?: number;
    temuanA?: string;
    temuanB?: string;
    catatanAIA?: string;
    catatanAIB?: string;
    catatanPetugasA?: string;
    catatanPetugasB?: string;
    diffStatus: 'kritis' | 'mayor' | 'minor' | 'resolved' | 'unresolved' | 'verification' | 'consistent' | 'regression' | 'unimplemented' | 'not_applicable';
    diffLabel: string;
}

const props = defineProps<{
    document: {
        id: number;
        docCode: string;
        judul: string;
        versi: string;
        detail_url: string;
        workspace_url: string;
    };
    available_versions: AvailableVersion[];
}>();

const availableVersions = computed(() => props.available_versions || []);

// Version Selection: Default Versi A = v1, Versi B = latest version
const selectedVersionA = ref<number>(availableVersions.value[0]?.versi || 1);
const selectedVersionB = ref<number>(
    availableVersions.value[availableVersions.value.length - 1]?.versi ||
    (availableVersions.value[1]?.versi || 2)
);

// Filters & Search
const searchQuery = ref('');
const diffFilter = ref<'semua' | 'resolved' | 'unresolved' | 'berubah' | 'consistent' | 'unimplemented'>('semua');
const categoryFilter = ref('semua');
const expandedRowCodes = ref<Set<string>>(new Set());

const toggleExpandRow = (ruleCode: string) => {
    if (expandedRowCodes.value.has(ruleCode)) {
        expandedRowCodes.value.delete(ruleCode);
    } else {
        expandedRowCodes.value.add(ruleCode);
    }
};

const expandAllRows = () => {
    diffRules.value.forEach((r) => expandedRowCodes.value.add(r.ruleCode));
};

const collapseAllRows = () => {
    expandedRowCodes.value.clear();
};

const versionAData = computed(() =>
    availableVersions.value.find((v) => v.versi === selectedVersionA.value)
);
const versionBData = computed(() =>
    availableVersions.value.find((v) => v.versi === selectedVersionB.value)
);

// Calculation of Diff between Versi A and Versi B
const diffRules = computed<DiffRuleItem[]>(() => {
    const listA = versionAData.value?.findings || [];
    const listB = versionBData.value?.findings || [];

    const mapA = new Map<string, VersionFinding>();
    listA.forEach((item) => mapA.set(item.ruleCode, item));

    const mapB = new Map<string, VersionFinding>();
    listB.forEach((item) => mapB.set(item.ruleCode, item));

    const allRuleCodes = Array.from(
        new Set([...Array.from(mapA.keys()), ...Array.from(mapB.keys())])
    ).sort();

    return allRuleCodes.map((code) => {
        const itemA = mapA.get(code);
        const itemB = mapB.get(code);

        const normalizeStatus = (item?: VersionFinding) => {
            if (!item) return 'Tidak Ada';
            const sev = (item as any)?.severity;
            if (sev === 'kritis') return 'Kritis';
            if (sev === 'mayor') return 'Mayor';
            if (sev === 'minor') return 'Minor';
            if (item.status === 'Kritis' || item.status === 'Mayor' || item.status === 'Minor' || item.status === 'Sesuai' || item.status === 'Tidak Berlaku' || item.status === 'Belum Dievaluasi') {
                return item.status;
            }
            if (item.status === 'Tidak Sesuai') return 'Mayor';
            if (item.status === 'Verifikasi') return 'Minor';
            return item.status || 'Tidak Ada';
        };

        const statusA = normalizeStatus(itemA);
        const statusB = normalizeStatus(itemB);

        const isProblemA = ['Kritis', 'Mayor', 'Minor', 'Tidak Sesuai', 'Verifikasi'].includes(statusA);
        const isProblemB = ['Kritis', 'Mayor', 'Minor', 'Tidak Sesuai', 'Verifikasi'].includes(statusB);

        let diffStatus: DiffRuleItem['diffStatus'] = 'consistent';
        let diffLabel = 'Tetap Sesuai';

        if (statusA === 'Belum Dievaluasi' && statusB === 'Belum Dievaluasi') {
            diffStatus = 'unimplemented';
            diffLabel = 'Belum Dievaluasi';
        } else if (statusA === 'Tidak Berlaku' && statusB === 'Tidak Berlaku') {
            diffStatus = 'not_applicable';
            diffLabel = 'Tidak Berlaku';
        } else if (isProblemA && statusB === 'Sesuai') {
            diffStatus = 'resolved';
            diffLabel = 'Sudah Diperbaiki';
        } else if (isProblemB) {
            if (statusB === 'Kritis') {
                diffStatus = 'kritis';
                diffLabel = 'Kritis';
            } else if (statusB === 'Mayor') {
                diffStatus = 'mayor';
                diffLabel = 'Mayor';
            } else if (statusB === 'Minor') {
                diffStatus = 'minor';
                diffLabel = 'Minor';
            } else {
                diffStatus = 'unresolved';
                diffLabel = 'Belum Diperbaiki';
            }
        } else if (!isProblemA && isProblemB) {
            diffStatus = 'regression';
            diffLabel = 'Regresi (Baru Muncul)';
        } else if (statusA === 'Sesuai' && statusB === 'Sesuai') {
            diffStatus = 'consistent';
            diffLabel = 'Tetap Sesuai';
        }

        return {
            ruleCode: code,
            title: itemB?.title || itemA?.title || `Aturan ${code}`,
            category: itemB?.category || itemA?.category || 'Umum',
            ketentuanStandard: itemB?.ketentuanStandard || itemA?.ketentuanStandard || '-',
            evidenceType: itemB?.evidenceType || itemA?.evidenceType,
            itemA,
            itemB,
            statusA,
            statusB,
            halamanA: itemA?.halaman,
            halamanB: itemB?.halaman,
            temuanA: itemA?.temuanSistem,
            temuanB: itemB?.temuanSistem,
            catatanAIA: itemA?.catatanAI,
            catatanAIB: itemB?.catatanAI,
            catatanPetugasA: itemA?.catatanPetugas,
            catatanPetugasB: itemB?.catatanPetugas,
            diffStatus,
            diffLabel,
        };
    });
});

// Categories for filter dropdown
const availableCategories = computed(() => {
    const set = new Set<string>();
    diffRules.value.forEach((r) => {
        if (r.category) set.add(r.category);
    });
    return Array.from(set).sort();
});

// Diff stats summary
const diffStats = computed(() => {
    const rules = diffRules.value;
    const kritis = rules.filter((r) => r.statusB === 'Kritis').length;
    const mayor = rules.filter((r) => r.statusB === 'Mayor').length;
    const minor = rules.filter((r) => r.statusB === 'Minor').length;
    const resolved = rules.filter((r) => r.diffStatus === 'resolved').length;
    const unresolved = rules.filter((r) => ['kritis', 'mayor', 'minor', 'unresolved'].includes(r.diffStatus)).length;
    const verification = rules.filter((r) => r.diffStatus === 'verification' || r.statusB === 'Minor').length;
    const consistent = rules.filter((r) => r.diffStatus === 'consistent').length;
    const regression = rules.filter((r) => r.diffStatus === 'regression').length;
    const totalChanged = rules.filter((r) => r.statusA !== r.statusB).length;

    return {
        total: rules.length,
        kritis,
        mayor,
        minor,
        resolved,
        unresolved,
        verification,
        consistent,
        regression,
        totalChanged,
    };
});

// Filtered diff rules based on search, status filter, and category filter
const filteredDiffRules = computed(() => {
    return diffRules.value.filter((item) => {
        if (diffFilter.value === 'kritis' && item.statusB !== 'Kritis') return false;
        if (diffFilter.value === 'mayor' && item.statusB !== 'Mayor') return false;
        if (diffFilter.value === 'minor' && item.statusB !== 'Minor') return false;
        if (diffFilter.value === 'resolved' && item.diffStatus !== 'resolved') return false;
        if (diffFilter.value === 'unresolved' && !['kritis', 'mayor', 'minor', 'unresolved'].includes(item.diffStatus)) return false;
        if (diffFilter.value === 'consistent' && item.diffStatus !== 'consistent') return false;
        if (diffFilter.value === 'berubah' && item.statusA === item.statusB) return false;
        if (diffFilter.value === 'unimplemented' && item.diffStatus !== 'unimplemented') return false;

        if (categoryFilter.value !== 'semua' && item.category !== categoryFilter.value) return false;

        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase();
            const matchCode = item.ruleCode.toLowerCase().includes(q);
            const matchTitle = item.title.toLowerCase().includes(q);
            const matchStandard = item.ketentuanStandard.toLowerCase().includes(q);
            const matchTemuanA = (item.temuanA || '').toLowerCase().includes(q);
            const matchTemuanB = (item.temuanB || '').toLowerCase().includes(q);
            if (!matchCode && !matchTitle && !matchStandard && !matchTemuanA && !matchTemuanB) {
                return false;
            }
        }

        return true;
    });
});
</script>

<template>
    <Head :title="`Tabel Perbandingan Revisi - ${document.judul}`" />

    <div class="min-h-screen bg-neutral-100 font-sans text-neutral-900 antialiased selection:bg-blue-100 selection:text-blue-900">
        <!-- Top Navbar & Breadcrumbs -->
        <BandingkanHeader
            :document="document"
            :available-versions-count="availableVersions.length"
        />

        <!-- Main Content Container -->
        <main class="mx-auto max-w-7xl px-4 py-6 md:px-6 space-y-5">
            <!-- Version Selectors & Progression Cards -->
            <BandingkanSelectorCard
                :available-versions="availableVersions"
                :selected-version-a="selectedVersionA"
                :selected-version-b="selectedVersionB"
                :version-a-data="versionAData"
                :version-b-data="versionBData"
                :diff-stats="diffStats"
                @update:selected-version-a="selectedVersionA = $event"
                @update:selected-version-b="selectedVersionB = $event"
            />

            <!-- Comparison Table Component -->
            <BandingkanDiffTable
                :search-query="searchQuery"
                :diff-filter="diffFilter"
                :category-filter="categoryFilter"
                :available-categories="availableCategories"
                :diff-rules="diffRules"
                :filtered-diff-rules="filteredDiffRules"
                :expanded-row-codes="expandedRowCodes"
                :diff-stats="diffStats"
                :selected-version-a="selectedVersionA"
                :selected-version-b="selectedVersionB"
                @update:search-query="searchQuery = $event"
                @update:diff-filter="diffFilter = $event"
                @update:category-filter="categoryFilter = $event"
                @toggle-expand-row="toggleExpandRow"
                @expand-all="expandAllRows"
                @collapse-all="collapseAllRows"
            />
        </main>
    </div>
</template>

<style scoped>
@media print {
    body {
        background-color: white !important;
    }
}
</style>
