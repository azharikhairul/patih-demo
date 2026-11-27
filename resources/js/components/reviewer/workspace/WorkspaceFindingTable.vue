<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    AlertCircle,
    AlertTriangle,
    CheckCircle2,
    Eye,
    FileText,
    HelpCircle,
    Info,
    Loader2,
    Search,
    Sparkles,
    X,
    XCircle,
} from '@lucide/vue';
import type { FindingOccurrence, TemuanPemeriksaan } from '@/types/workspace';

export interface LogicalFindingGroup {
    id: string;
    ruleCode: string;
    title: string;
    category: string;
    status: 'Kritis' | 'Mayor' | 'Minor' | 'Tidak Sesuai' | 'Verifikasi' | 'Belum Dievaluasi' | 'Sesuai' | 'Tidak Berlaku';
    severity?: 'kritis' | 'mayor' | 'minor' | 'sesuai';
    ketentuanStandard: string;
    temuanSistem: string;
    catatanAI: string;
    catatanPetugas?: string;
    pages: number[];
    primaryPage: number | null;
    ruleItem: TemuanPemeriksaan;
    primaryFinding?: FindingOccurrence;
    findings: FindingOccurrence[];
    isDocumentWide?: boolean;
}

const props = withDefaults(
    defineProps<{
        findings: LogicalFindingGroup[];
        selectedItem: TemuanPemeriksaan | null;
        activeFinding: FindingOccurrence | null;
        currentPage: number;
        isPdfVisible?: boolean;
        inspectionStatus?: string;
        totalEvaluatedRules?: number;
        isAiAnalyzing?: boolean;
        errorMessage?: string | null;
    }>(),
    {
        isPdfVisible: true,
        inspectionStatus: 'COMPLETE',
        totalEvaluatedRules: 0,
        isAiAnalyzing: false,
        errorMessage: null,
    }
);

const emit = defineEmits<{
    (e: 'selectFindingGroup', group: LogicalFindingGroup): void;
    (e: 'selectPage', group: LogicalFindingGroup, page: number): void;
    (e: 'openDetail', group: LogicalFindingGroup): void;
    (e: 'openNote', group: LogicalFindingGroup): void;
    (e: 'openPdf'): void;
}>();

const searchQuery = ref('');

const filteredList = computed(() => {
    if (!searchQuery.value.trim()) {
        return props.findings;
    }
    const q = searchQuery.value.toLowerCase().trim();
    return props.findings.filter((group) => {
        const matchesDocWide = group.pages.length === 0 && 'seluruh dokumen'.includes(q);
        return (
            matchesDocWide ||
            group.ruleCode.toLowerCase().includes(q) ||
            group.title.toLowerCase().includes(q) ||
            group.category.toLowerCase().includes(q) ||
            group.ketentuanStandard.toLowerCase().includes(q) ||
            group.temuanSistem.toLowerCase().includes(q) ||
            (group.catatanAI && group.catatanAI.toLowerCase().includes(q)) ||
            group.pages.some((p) => `hal ${p}`.includes(q) || `hal. ${p}`.includes(q) || `${p}` === q)
        );
    });
});

const isGroupSelected = (group: LogicalFindingGroup) => {
    if (!props.selectedItem) return false;
    return props.selectedItem.id === group.ruleItem.id || props.selectedItem.ruleCode === group.ruleCode;
};

const isPageActive = (group: LogicalFindingGroup, page: number) => {
    return isGroupSelected(group) && props.currentPage === page;
};

const handleRowClick = (group: LogicalFindingGroup) => {
    emit('selectFindingGroup', group);
};

const handlePageClick = (e: Event, group: LogicalFindingGroup, page: number) => {
    e.stopPropagation();
    emit('selectPage', group, page);
};

const handleViewClick = (e: Event, group: LogicalFindingGroup) => {
    e.stopPropagation();
    if (group.pages.length === 0 || group.primaryPage === null) {
        return;
    }
    emit('selectFindingGroup', group);
};

const handleDetailClick = (e: Event, group: LogicalFindingGroup) => {
    e.stopPropagation();
    emit('openDetail', group);
};
</script>

<template>
    <div class="flex h-full w-full flex-col overflow-y-auto p-3 sm:p-4 space-y-3 sm:space-y-4 bg-neutral-100/60 select-text">
        <!-- Floating Controls Card (Tampilan modern ber-radius & berbayang lembut seperti Gambar 2) -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-neutral-200 bg-white p-3 shadow-2xs shrink-0">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-[220px] max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-neutral-400" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari kode aturan, nama standar, atau temuan..."
                    class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 pl-9 pr-8 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-blue-500 focus:bg-white focus:outline-hidden transition-all"
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''"
                    type="button"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600 cursor-pointer"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>

            <!-- Status Count Badge & Buka Preview PDF -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- Tombol Buka Preview PDF jika sedang disembunyikan -->
                <button
                    v-if="!isPdfVisible"
                    type="button"
                    @click="emit('openPdf')"
                    class="h-8 inline-flex items-center gap-1.5 rounded-lg border border-blue-600 bg-blue-50 px-2.5 text-xs font-semibold text-blue-700 hover:bg-blue-600 hover:text-white transition-colors cursor-pointer shadow-2xs"
                    title="Buka kembali tampilan PDF Viewer di sebelah kanan"
                >
                    <FileText class="h-3.5 w-3.5" />
                    <span>Buka Preview PDF</span>
                </button>

                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-neutral-700 shadow-2xs">
                    <span class="inline-block h-2 w-2 rounded-full bg-rose-500"></span>
                    {{ filteredList.length }} Temuan Memerlukan Perhatian
                </span>
            </div>
        </div>

        <!-- Table Card Container (Desain rounded-2xl & tabel berbatas lembut seperti Gambar 2) -->
        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xs flex-1 flex flex-col min-h-0">
            <div class="overflow-x-auto overflow-y-auto flex-1 min-h-0">
                <table class="w-full text-left text-xs border-collapse">
                    <!-- Table Head (6 Kolom Orisinal dengan Estetika Gambar 2) -->
                    <thead class="sticky top-0 z-10 border-b border-neutral-200 bg-neutral-50/95 text-[10px] font-bold uppercase tracking-wider text-neutral-500 backdrop-blur-xs select-none">
                        <tr>
                            <th class="py-3 px-3 w-12 text-center border-r border-neutral-200/60 font-bold">
                                NO.
                            </th>
                            <th class="py-3 px-4 min-w-[240px] max-w-sm border-r border-neutral-200/60 font-bold">
                                KETENTUAN STANDAR BPS
                            </th>
                            <th class="py-3 px-4 min-w-[250px] border-r border-neutral-200/60 font-bold">
                                TEMUAN
                            </th>
                            <th class="py-3 px-4 min-w-[210px] border-r border-neutral-200/60 font-bold">
                                CATATAN / SARAN PERBAIKAN
                            </th>
                            <th class="py-3 px-3.5 min-w-[130px] border-r border-neutral-200/60 font-bold text-center">
                                HALAMAN TEMUAN
                            </th>
                            <th class="py-3 px-3 w-24 text-center font-bold">
                                AKSI
                            </th>
                        </tr>
                    </thead>

                    <!-- Table Body -->
                    <tbody class="divide-y divide-neutral-200/80 text-neutral-800 bg-white">
                        <!-- Empty State (Kondisional Berbasis Status Aktual Inspeksi & Hasil) -->
                        <tr v-if="filteredList.length === 0">
                            <td colspan="6" class="py-16 px-4 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center justify-center text-center">
                                    <!-- 1. Kondisi Pencarian Kosong -->
                                    <template v-if="searchQuery">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 ring-8 ring-neutral-50 mb-3">
                                            <Search class="h-6 w-6" />
                                        </div>
                                        <h3 class="text-sm font-bold text-neutral-800">
                                            Tidak ada temuan yang cocok dengan pencarian
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Coba ubah kata kunci pencarian Anda untuk melihat aturan lainnya.
                                        </p>
                                    </template>

                                    <!-- 2. Pemeriksaan Sedang Berjalan -->
                                    <template v-else-if="isAiAnalyzing || inspectionStatus === 'PROCESSING'">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600 ring-8 ring-blue-50/50 mb-3">
                                            <Loader2 class="h-6 w-6 animate-spin text-blue-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-neutral-800">
                                            Pemeriksaan Sedang Berjalan
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Sistem sedang mengevaluasi aturan publikasi BPS. Temuan akan ditampilkan secara otomatis setelah proses selesai.
                                        </p>
                                    </template>

                                    <!-- 3. Pemeriksaan Gagal Dieksekusi -->
                                    <template v-else-if="inspectionStatus === 'FAILED'">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-600 ring-8 ring-rose-50/50 mb-3">
                                            <AlertTriangle class="h-6 w-6 text-rose-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-rose-800">
                                            Pemeriksaan Gagal Dieksekusi
                                        </h3>
                                        <p class="mt-1 text-xs text-rose-600/90 leading-relaxed">
                                            {{ errorMessage || 'Terjadi kesalahan sistem saat mengevaluasi naskah. Hasil evaluasi belum valid. Silakan jalankan ulang analisis AI.' }}
                                        </p>
                                    </template>

                                    <!-- 4. Pemeriksaan Dibatalkan -->
                                    <template v-else-if="inspectionStatus === 'CANCELLED'">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-8 ring-amber-50/50 mb-3">
                                            <AlertCircle class="h-6 w-6 text-amber-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-amber-900">
                                            Pemeriksaan Dibatalkan
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Proses evaluasi naskah sebelumnya dibatalkan. Hasil belum tersedia untuk ditelaah.
                                        </p>
                                    </template>

                                    <!-- 5. Belum Pernah Diperiksa / Tidak Ada Aturan yang Dievaluasi -->
                                    <template v-else-if="!totalEvaluatedRules || totalEvaluatedRules === 0 || inspectionStatus === 'NOT_STARTED'">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 ring-8 ring-indigo-50/50 mb-3">
                                            <Sparkles class="h-6 w-6 text-indigo-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-neutral-800">
                                            Belum Ada Hasil Pemeriksaan
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Publikasi ini belum dievaluasi secara otomatis. Klik tombol <strong>Mulai Analisis AI</strong> di pojok kanan atas untuk memulai pemeriksaan pedoman BPS.
                                        </p>
                                    </template>

                                    <!-- 6. Pemeriksaan Parsial Tanpa Temuan Pelanggaran -->
                                    <template v-else-if="inspectionStatus === 'PARTIAL'">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-8 ring-amber-50/50 mb-3">
                                            <AlertTriangle class="h-6 w-6 text-amber-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-neutral-800">
                                            Pemeriksaan Selesai (Hasil Parsial)
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Tidak ditemukan pelanggaran pada aturan yang selesai dievaluasi. Harap perhatikan aturan AI yang memerlukan verifikasi manual karena keterbatasan kuota.
                                        </p>
                                    </template>

                                    <!-- 7. Pemeriksaan Selesai Penuh dan Seluruh Aturan Sesuai -->
                                    <template v-else>
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 mb-3">
                                            <CheckCircle2 class="h-6 w-6 text-emerald-600" />
                                        </div>
                                        <h3 class="text-sm font-bold text-neutral-800">
                                            Tidak ada temuan yang memerlukan tindak lanjut
                                        </h3>
                                        <p class="mt-1 text-xs text-neutral-500 leading-relaxed">
                                            Seluruh aturan telah berstatus Sesuai atau Tidak Berlaku pada publikasi ini.
                                        </p>
                                    </template>
                                </div>
                            </td>
                        </tr>

                        <!-- Finding Rows (Prioritas: 'Tidak Sesuai' di urutan pertama, lalu 'Verifikasi') -->
                        <tr
                            v-for="(group, idx) in filteredList"
                            :key="group.id"
                            @click="handleRowClick(group)"
                            :class="[
                                'group transition-colors cursor-pointer select-text',
                                isGroupSelected(group)
                                    ? 'bg-blue-50/70 hover:bg-blue-50/90'
                                    : 'hover:bg-neutral-50/80',
                                group.status === 'Tidak Sesuai' ? 'bg-rose-50/15' : 'bg-amber-50/10'
                            ]"
                        >
                            <!-- 1. No. -->
                            <td
                                class="py-3.5 px-3 text-center align-top border-r border-neutral-200/60 font-mono text-neutral-400 text-[11px]"
                                :class="{ 'font-bold text-blue-700': isGroupSelected(group) }"
                            >
                                {{ idx + 1 }}
                            </td>

                            <!-- 2. Ketentuan Standar BPS -->
                            <td class="py-3.5 px-4 align-top border-r border-neutral-200/60 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-mono text-xs font-bold text-blue-600">
                                        {{ (group.ruleCode || '').replace(/^PUP-/i, '') }}
                                    </span>
                                    <span v-if="group.category" class="rounded bg-neutral-100 px-1.5 py-0.2 text-[9px] font-medium text-neutral-600">
                                        {{ group.category }}
                                    </span>
                                </div>
                                <div class="font-bold text-neutral-900 leading-snug">
                                    {{ group.title }}
                                </div>
                                <div
                                    v-if="group.ketentuanStandard"
                                    class="text-[11px] text-neutral-600 leading-relaxed pt-0.5"
                                >
                                    {{ group.ketentuanStandard }}
                                </div>
                            </td>

                            <!-- 3. Temuan -->
                            <td class="py-3.5 px-4 align-top border-r border-neutral-200/60 space-y-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold border shadow-2xs uppercase',
                                            group.status === 'Kritis' || (group.ruleItem as any)?.severity === 'kritis'
                                                ? 'bg-rose-50 text-rose-700 border-rose-200/90'
                                                : group.status === 'Mayor' || group.status === 'Tidak Sesuai' || (group.ruleItem as any)?.severity === 'mayor'
                                                    ? 'bg-amber-50 text-amber-700 border-amber-200/90'
                                                    : group.status === 'Minor' || group.status === 'Verifikasi' || (group.ruleItem as any)?.severity === 'minor'
                                                        ? 'bg-blue-50 text-blue-700 border-blue-200/90'
                                                        : 'bg-slate-100 text-slate-700 border-slate-200'
                                        ]"
                                    >
                                        <AlertTriangle v-if="group.status === 'Kritis' || (group.ruleItem as any)?.severity === 'kritis'" class="h-3 w-3 shrink-0 text-rose-600" />
                                        <AlertCircle v-else-if="group.status === 'Mayor' || group.status === 'Tidak Sesuai' || (group.ruleItem as any)?.severity === 'mayor'" class="h-3 w-3 shrink-0 text-amber-600" />
                                        <Info v-else-if="group.status === 'Minor' || group.status === 'Verifikasi' || (group.ruleItem as any)?.severity === 'minor'" class="h-3 w-3 shrink-0 text-blue-600" />
                                        <HelpCircle v-else class="h-3 w-3 shrink-0 text-slate-400" />
                                        <span>{{
                                            group.status === 'Kritis' || (group.ruleItem as any)?.severity === 'kritis' ? 'Kritis' :
                                            group.status === 'Mayor' || (group.ruleItem as any)?.severity === 'mayor' ? 'Mayor' :
                                            group.status === 'Minor' || (group.ruleItem as any)?.severity === 'minor' ? 'Minor' :
                                            group.status === 'Tidak Sesuai' ? 'Mayor' :
                                            group.status === 'Verifikasi' ? 'Minor' : group.status
                                        }}</span>
                                    </span>

                                    <span
                                        v-if="group.findings.length > 1"
                                        class="rounded bg-rose-100/70 text-rose-800 font-mono text-[9.5px] font-bold px-1.5 py-0.5 border border-rose-200"
                                    >
                                        {{ group.findings.length }} lokasi
                                    </span>
                                </div>

                                <p class="text-[11px] text-neutral-800 leading-relaxed font-medium">
                                    {{ group.temuanSistem || 'Perlu pemeriksaan kesesuaian lebih lanjut.' }}
                                </p>
                            </td>

                            <!-- 4. Catatan / Saran Perbaikan -->
                            <td class="py-3.5 px-4 align-top border-r border-neutral-200/60 space-y-1.5">
                                <p v-if="group.catatanAI" class="text-[11px] text-neutral-600 leading-relaxed">
                                    {{ group.catatanAI }}
                                </p>
                                <p v-else class="text-[11px] italic text-neutral-400">
                                    Belum ada catatan perbaikan
                                </p>

                                <div
                                    v-if="group.catatanPetugas"
                                    class="mt-1.5 rounded-lg bg-amber-50/80 border border-amber-200/70 p-2 text-[10px] text-amber-900"
                                >
                                    <span class="font-bold">Catatan Petugas:</span> {{ group.catatanPetugas }}
                                </div>
                            </td>

                            <!-- 5. Halaman Temuan (Clickable Chip Buttons atau Badge Seluruh Dokumen) -->
                            <td class="py-3.5 px-3.5 align-top border-r border-neutral-200/60 text-center">
                                <div class="flex flex-wrap items-center justify-center gap-1.5">
                                    <button
                                        v-for="pg in group.pages"
                                        :key="pg"
                                        type="button"
                                        @click="handlePageClick($event, group, pg)"
                                        :class="[
                                            'inline-flex items-center justify-center rounded-md px-2 py-0.5 text-[10.5px] font-mono transition-all cursor-pointer border shadow-2xs',
                                            isPageActive(group, pg)
                                                ? 'bg-blue-600 text-white font-bold border-blue-600 ring-2 ring-blue-300'
                                                : 'bg-neutral-50 text-neutral-700 border-neutral-200/90 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 font-medium'
                                        ]"
                                        :title="`Buka Halaman ${pg} pada PDF Viewer`"
                                    >
                                        Hal. {{ pg }}
                                    </button>
                                    <span
                                        v-if="group.pages.length === 0"
                                        class="inline-flex items-center justify-center rounded-md px-2 py-0.5 text-[10px] font-semibold bg-neutral-100 text-neutral-600 border border-neutral-200 select-none"
                                        title="Temuan mencakup seluruh dokumen publikasi (tidak terikat pada halaman tertentu)"
                                    >
                                        Seluruh Dokumen
                                    </span>
                                </div>
                            </td>

                            <!-- 6. Aksi (Tombol Lihat & Detail) -->
                            <td class="py-3.5 px-3 align-top text-center space-y-1.5">
                                <button
                                    type="button"
                                    @click="handleViewClick($event, group)"
                                    :disabled="group.pages.length === 0 || group.primaryPage === null"
                                    :class="[
                                        'inline-flex w-full items-center justify-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors shadow-2xs',
                                        group.pages.length === 0 || group.primaryPage === null
                                            ? 'border-neutral-200 bg-neutral-50 text-neutral-400 cursor-not-allowed opacity-60'
                                            : 'border-blue-600 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white cursor-pointer'
                                    ]"
                                    :title="group.pages.length === 0 || group.primaryPage === null ? 'Temuan mencakup seluruh dokumen (navigasi halaman dinonaktifkan)' : 'Buka lokasi temuan di PDF viewer'"
                                >
                                    <Eye class="h-3 w-3 shrink-0" />
                                    <span>Lihat</span>
                                </button>

                                <button
                                    type="button"
                                    @click="handleDetailClick($event, group)"
                                    class="inline-flex w-full items-center justify-center gap-1 rounded-lg border border-neutral-200 bg-white px-2 py-0.5 text-[10.5px] font-medium text-neutral-600 transition-colors hover:bg-neutral-100 hover:text-neutral-900 cursor-pointer shadow-2xs"
                                    title="Buka modal detail pemeriksaan & catatan"
                                >
                                    <FileText class="h-2.5 w-2.5 shrink-0" />
                                    <span>Detail</span>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
