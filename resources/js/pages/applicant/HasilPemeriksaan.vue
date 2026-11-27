<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    BookOpen,
    CheckCircle2,
    ChevronRight,
    Clock,
    Copy,
    Download,
    ExternalLink,
    Eye,
    FileCheck2,
    FileDown,
    FileText,
    Filter,
    HelpCircle,
    Layers,
    ListFilter,
    Printer,
    RefreshCw,
    Search,
    Shield,
    Sparkles,
    UploadCloud,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface DocumentVersionItem {
    versi: string;
    versi_number: number;
    created_at: string;
    status: string;
}

interface DocumentDetail {
    id: number;
    docCode: string;
    judul: string;
    nama_file: string;
    jumlah_halaman: number;
    ukuran_file: string;
    status: string;
    status_raw: string;
    versi: string;
    versi_number: number;
    waktu_pengajuan: string;
    waktu_pemeriksaan: string;
    reviewer_nama: string;
    catatan_reviewer: string;
    all_versions: DocumentVersionItem[];
}

interface SummaryData {
    skor_kepatuhan: number;
    total_indikator: number;
    sesuai: number;
    kritis: number;
    mayor: number;
    minor: number;
    total_temuan: number;
}

interface StageItem {
    stage: number;
    title: string;
    total: number;
    sesuai: number;
    kritis: number;
    mayor: number;
    minor: number;
    status: string;
    summary: string;
}

interface FindingItem {
    id: string;
    stage: number;
    stage_title: string;
    section?: string;
    severity: 'kritis' | 'mayor' | 'minor';
    rule_code: string;
    category: string;
    title: string;
    description: string;
    recommendation: string;
    page_pdf: number;
    page_book?: string | null;
    evidence_snippet?: string | null;
}

interface RuleEvaluationItem {
    rule_code: string;
    title: string;
    category: string;
    status: string;
    standard: string;
    finding: string;
    recommendation: string;
}

const props = defineProps<{
    document?: DocumentDetail;
    summary?: SummaryData;
    stages?: StageItem[];
    findings?: FindingItem[];
    rule_evaluations?: RuleEvaluationItem[];
    report_txt?: string;
    id?: number | string;
}>();

// Fallback jika dibuka dengan props minim
const doc = computed<DocumentDetail>(() => {
    if (props.document) return props.document;
    return {
        id: Number(props.id) || 1,
        docCode: 'DOC-2026-081',
        judul: 'Publikasi BPS Gorontalo Dalam Angka 2026',
        nama_file: 'naskah_publikasi_bps.pdf',
        jumlah_halaman: 104,
        ukuran_file: '14.2 MB',
        status: 'Perlu Perbaikan',
        status_raw: 'perbaikan',
        versi: 'v1',
        versi_number: 1,
        waktu_pengajuan: '19 Okt 2026 09:30',
        waktu_pemeriksaan: '19 Okt 2026 10:15',
        reviewer_nama: 'Tim Quality Control BPS',
        catatan_reviewer: 'Harap periksa catatan evaluasi format naskah dan lakukan penyesuaian pada InDesign sebelum diterbitkan.',
        all_versions: [{ versi: 'v1', versi_number: 1, created_at: '19 Okt 2026 09:30', status: 'Perlu Perbaikan' }],
    };
});

const stats = computed<SummaryData>(() => {
    if (props.summary) return props.summary;
    const f = props.findings || [];
    const kritis = f.filter((x) => x.severity === 'kritis').length;
    const mayor = f.filter((x) => x.severity === 'mayor').length;
    const minor = f.filter((x) => x.severity === 'minor').length;
    return {
        skor_kepatuhan: f.length === 0 ? 100 : Math.max(40, 100 - f.length * 2),
        total_indikator: 40,
        sesuai: Math.max(0, 40 - (kritis + mayor + minor)),
        kritis,
        mayor,
        minor,
        total_temuan: f.length,
    };
});

const stageList = computed<StageItem[]>(() => {
    if (props.stages && props.stages.length > 0) return props.stages;
    const defaultStageTitles = [
        'Tahap 1: Kerangka Acuan & Rubrik Pedoman Standar BPS 2023',
        'Tahap 2: Inventarisasi Struktur Fisik, Halaman & Anatomi Publikasi',
        'Tahap 3: Pemeriksaan Kover, Judul, Katalog, Tim & Kontributor',
        'Tahap 4: Pemeriksaan Kata Pengantar, Preface, Penjelasan Umum & Singkatan',
        'Tahap 5: Pemeriksaan Daftar Tabel, Gambar & Infografis',
        'Tahap 6: Pemeriksaan Batang Tubuh Publikasi (Seluruh Bab Sesuai Isi File)',
        'Tahap 7: Pemeriksaan Bagian Penutup & Daftar Pustaka',
        'Tahap 8: Analisis Validasi Silang Data & Deteksi Anomali',
        'Tahap 9: Rekapitulasi Evaluasi & Matriks Tindak Lanjut',
    ];
    return defaultStageTitles.map((title, idx) => ({
        stage: idx + 1,
        title,
        total: 5,
        sesuai: 5,
        kritis: 0,
        mayor: 0,
        minor: 0,
        status: 'Selesai',
        summary: 'Tahapan pemeriksaan telah dievaluasi.',
    }));
});

const findingList = computed<FindingItem[]>(() => props.findings || []);
const ruleEvalList = computed<RuleEvaluationItem[]>(() => props.rule_evaluations || []);

// Active Tab: 'temuan' | 'tahapan' | 'aturan' | 'laporan'
const activeMainTab = ref<'temuan' | 'tahapan' | 'aturan' | 'laporan'>('temuan');

// Severity Filter for Findings: 'all' | 'kritis' | 'mayor' | 'minor'
const selectedSeverity = ref<string>('all');

// Stage Filter for Findings: 'all' | 1..9
const selectedStage = ref<string>('all');

// Search Query
const searchQuery = ref<string>('');

// Filtered findings list
const filteredFindings = computed(() => {
    return findingList.value.filter((f) => {
        // Severity filter
        if (selectedSeverity.value !== 'all' && f.severity !== selectedSeverity.value) {
            return false;
        }

        // Stage filter
        if (selectedStage.value !== 'all' && f.stage.toString() !== selectedStage.value) {
            return false;
        }

        // Search filter
        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase().trim();
            const matchTitle = (f.title || '').toLowerCase().includes(q);
            const matchDesc = (f.description || '').toLowerCase().includes(q);
            const matchRec = (f.recommendation || '').toLowerCase().includes(q);
            const matchCode = (f.rule_code || '').toLowerCase().includes(q);
            const matchPage = `hal ${f.page_pdf}`.includes(q) || `halaman ${f.page_pdf}`.includes(q);
            if (!matchTitle && !matchDesc && !matchRec && !matchCode && !matchPage) {
                return false;
            }
        }

        return true;
    });
});

// Switch Version handler
const switchVersion = (versiNum: number) => {
    router.visit(`/applicant/dokumen/${doc.value.id}/hasil?versi=${versiNum}`, {
        preserveState: false,
    });
};

// Filter by clicking a specific stage card
const filterByStage = (stageNum: number) => {
    selectedStage.value = stageNum.toString();
    activeMainTab.value = 'temuan';
    window.scrollTo({ top: 500, behavior: 'smooth' });
};

// Copy & Download Report
const isCopying = ref(false);
const copyReportText = async () => {
    isCopying.value = true;
    try {
        let textToCopy = props.report_txt;
        if (!textToCopy) {
            textToCopy = `LAPORAN HASIL PEMERIKSAAN PUBLIKASI BPS\nJudul: ${doc.value.judul}\nNomor: ${doc.value.docCode}\nVersi: ${doc.value.versi}\nSkor Kepatuhan: ${stats.value.skor_kepatuhan}%\nStatus: ${doc.value.status}\n\nRINCIAN TEMUAN (${findingList.value.length} Temuan):\n` +
                findingList.value.map((f, i) => `#${i + 1} [${f.severity.toUpperCase()}] Hal. ${f.page_pdf} - ${f.title}\nMasalah: ${f.description}\nSolusi: ${f.recommendation}\n`).join('\n');
        }
        await navigator.clipboard.writeText(textToCopy);
        toast.success('Rangkuman hasil pemeriksaan berhasil disalin ke clipboard.');
    } catch {
        toast.error('Gagal menyalin rangkuman.');
    } finally {
        setTimeout(() => {
            isCopying.value = false;
        }, 1200);
    }
};

const downloadReportTxt = () => {
    let content = props.report_txt;
    if (!content) {
        content = `LAPORAN HASIL PEMERIKSAAN PUBLIKASI BPS 2023\nJudul: ${doc.value.judul}\nNomor Dokumen: ${doc.value.docCode}\nVersi: ${doc.value.versi}\nTanggal Evaluasi: ${doc.value.waktu_pemeriksaan}\nSkor Kepatuhan: ${stats.value.skor_kepatuhan}%\nStatus: ${doc.value.status}\n\nCatatan Petugas Pemeriksa:\n${doc.value.catatan_reviewer}\n\n=======================================================\nDAFTAR TEMUAN DAN REKOMENDASI PERBAIKAN\n=======================================================\n` +
            findingList.value.map((f, i) => `\n${i + 1}. [${f.severity.toUpperCase()}] [${f.rule_code}] ${f.title}\n   Halaman: PDF ${f.page_pdf}${f.page_book ? ` / Buku ${f.page_book}` : ''} (${f.stage_title})\n   Uraian Masalah : ${f.description}\n   Rekomendasi    : ${f.recommendation}\n`).join('\n');
    }
    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Hasil_Pemeriksaan_${doc.value.docCode}_${doc.value.versi}.txt`;
    a.click();
    URL.revokeObjectURL(url);
    toast.success('Berkas laporan pemeriksaan (.TXT) berhasil diunduh.');
};

const printPage = () => {
    window.print();
};
</script>

<template>
    <Head :title="`Hasil Pemeriksaan - ${doc.judul}`" />

    <div class="min-h-screen bg-neutral-50/60 pb-16 text-neutral-800">
        <!-- 1. TOP HEADER & BREADCRUMB -->
        <div class="sticky top-0 z-30 border-b border-neutral-200/90 bg-white/95 backdrop-blur-md px-4 py-3 sm:px-6 shadow-2xs print:hidden">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <Link
                        :href="`/applicant/dokumen/${doc.id}`"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs hover:bg-neutral-50 transition-colors"
                    >
                        <ArrowLeft class="h-3.5 w-3.5 text-neutral-500" />
                        <span>Kembali ke Dokumen</span>
                    </Link>

                    <div class="flex items-center gap-2 truncate">
                        <span class="rounded font-mono text-[11px] font-bold px-2 py-0.5 bg-neutral-100 text-[#02549a] border border-neutral-200">
                            {{ doc.docCode }}
                        </span>
                        <span class="font-bold text-xs sm:text-sm text-neutral-900 truncate max-w-xs sm:max-w-md">
                            {{ doc.judul }}
                        </span>
                    </div>
                </div>

                <!-- Tombol Tindakan Cepat -->
                <div class="flex items-center gap-2">
                    <!-- Tombol Ajukan Revisi jika Perlu Perbaikan -->
                    <Link
                        v-if="doc.status_raw === 'perbaikan' || stats.kritis > 0 || stats.mayor > 0"
                        :href="`/applicant/dokumen/${doc.id}?upload=true`"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#02549a] px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-[#02447d] transition-all"
                    >
                        <UploadCloud class="h-3.5 w-3.5" />
                        <span>Ajukan Revisi</span>
                    </Link>

                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs border-neutral-200 bg-white hover:bg-neutral-50 font-medium"
                        @click="copyReportText"
                        :disabled="isCopying"
                    >
                        <Copy class="h-3.5 w-3.5 text-neutral-500" />
                        <span class="hidden sm:inline">{{ isCopying ? 'Tersalin' : 'Salin Hasil' }}</span>
                    </Button>

                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs border-neutral-200 bg-white hover:bg-neutral-50 font-medium"
                        @click="downloadReportTxt"
                    >
                        <Download class="h-3.5 w-3.5 text-neutral-500" />
                        <span class="hidden sm:inline">Unduh .TXT</span>
                    </Button>
                </div>
            </div>
        </div>

        <!-- 2. MAIN CONTAINER -->
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 space-y-6">
            <!-- 2.1 BANNER IDENTITAS PUBLIKASI & STATUS -->
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6 shadow-2xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="space-y-2 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-xs font-bold text-[#02549a] border border-blue-200">
                                Versi {{ doc.versi }}
                            </span>
                            <span
                                v-if="doc.status_raw === 'selesai' || stats.kritis === 0 && stats.mayor === 0"
                                class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200 inline-flex items-center gap-1"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                <span>Publikasi Sesuai Standar</span>
                            </span>
                            <span
                                v-else
                                class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700 border border-rose-200 inline-flex items-center gap-1"
                            >
                                <AlertTriangle class="h-3.5 w-3.5" />
                                <span>Memerlukan Perbaikan Naskah</span>
                            </span>
                        </div>

                        <h1 class="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight leading-snug">
                            {{ doc.judul }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-y-1 gap-x-4 text-xs text-neutral-500 pt-1">
                            <div class="flex items-center gap-1">
                                <FileText class="h-3.5 w-3.5 text-neutral-400" />
                                <span>{{ doc.nama_file }}</span>
                            </div>
                            <div class="flex items-center gap-1 font-mono">
                                <span>{{ doc.jumlah_halaman }} Halaman</span>
                                <span>•</span>
                                <span>{{ doc.ukuran_file }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <Clock class="h-3.5 w-3.5 text-neutral-400" />
                                <span>Diajukan: {{ doc.waktu_pengajuan }}</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <UserCheck class="h-3.5 w-3.5 text-neutral-400" />
                                <span>Pemeriksa: <strong class="text-neutral-700">{{ doc.reviewer_nama }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Version Switcher jika ada versi lain -->
                    <div v-if="doc.all_versions.length > 1" class="flex items-center gap-2 shrink-0 bg-neutral-50 p-2 rounded-xl border border-neutral-200">
                        <span class="text-xs font-semibold text-neutral-500">Pilih Versi:</span>
                        <div class="flex items-center gap-1">
                            <button
                                v-for="ver in doc.all_versions"
                                :key="ver.versi_number"
                                type="button"
                                @click="switchVersion(ver.versi_number)"
                                :class="[
                                    'px-2.5 py-1 rounded-lg text-xs font-bold transition-all',
                                    ver.versi_number === doc.versi_number
                                        ? 'bg-[#02549a] text-white shadow-2xs'
                                        : 'bg-white text-neutral-600 hover:bg-neutral-100 border border-neutral-200'
                                ]"
                            >
                                {{ ver.versi }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Catatan Petugas Reviewer -->
                <div class="mt-4 pt-4 border-t border-neutral-100">
                    <div class="rounded-xl border border-neutral-200/80 bg-neutral-50/70 p-3.5 sm:p-4">
                        <div class="flex items-start gap-3">
                            <div class="rounded-full bg-blue-100 p-1.5 text-[#02549a] shrink-0 mt-0.5">
                                <FileCheck2 class="h-4 w-4" />
                            </div>
                            <div class="min-w-0 space-y-1">
                                <h4 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">
                                    Catatan Resmi Tim Quality Control BPS:
                                </h4>
                                <p class="text-xs sm:text-[13px] text-neutral-700 leading-relaxed font-sans">
                                    {{ doc.catatan_reviewer }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2.2 KARTU METRIK & SKOR KEPATUHAN (HERO SCORECARD) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <!-- Skor Kepatuhan -->
                <div class="col-span-2 sm:col-span-2 lg:col-span-1 rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xs flex flex-col justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-neutral-500">
                        Skor Kepatuhan
                    </span>
                    <div class="my-2 flex items-baseline gap-1.5">
                        <span class="text-3xl sm:text-4xl font-black font-mono tracking-tight" :class="stats.skor_kepatuhan >= 85 ? 'text-emerald-600' : 'text-amber-600'">
                            {{ stats.skor_kepatuhan }}%
                        </span>
                        <span class="text-xs text-neutral-400 font-medium">Standar BPS</span>
                    </div>
                    <!-- Mini progress bar -->
                    <div class="h-1.5 w-full bg-neutral-100 rounded-full overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="stats.skor_kepatuhan >= 85 ? 'bg-emerald-500' : 'bg-amber-500'"
                            :style="{ width: `${stats.skor_kepatuhan}%` }"
                        ></div>
                    </div>
                </div>

                <!-- Temuan Kritis -->
                <div class="rounded-2xl border border-rose-200 bg-rose-50/30 p-4 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-rose-800 uppercase tracking-wider">Kritis</span>
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">!</span>
                    </div>
                    <div class="my-1">
                        <span class="text-2xl sm:text-3xl font-black font-mono text-rose-700">
                            {{ stats.kritis }}
                        </span>
                        <span class="text-xs text-rose-600/80 block font-medium">Blocker Rilis</span>
                    </div>
                    <p class="text-[11px] text-rose-600/70 line-clamp-1">Wajib diperbaiki</p>
                </div>

                <!-- Temuan Mayor -->
                <div class="rounded-2xl border border-amber-200 bg-amber-50/30 p-4 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-800 uppercase tracking-wider">Mayor</span>
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold">▲</span>
                    </div>
                    <div class="my-1">
                        <span class="text-2xl sm:text-3xl font-black font-mono text-amber-700">
                            {{ stats.mayor }}
                        </span>
                        <span class="text-xs text-amber-600/80 block font-medium">Deviasi Format</span>
                    </div>
                    <p class="text-[11px] text-amber-600/70 line-clamp-1">Perlu penyesuaian</p>
                </div>

                <!-- Temuan Minor -->
                <div class="rounded-2xl border border-blue-200 bg-blue-50/30 p-4 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-blue-800 uppercase tracking-wider">Minor</span>
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-100 text-blue-700 text-[10px] font-bold">●</span>
                    </div>
                    <div class="my-1">
                        <span class="text-2xl sm:text-3xl font-black font-mono text-blue-700">
                            {{ stats.minor }}
                        </span>
                        <span class="text-xs text-blue-600/80 block font-medium">Saran Format</span>
                    </div>
                    <p class="text-[11px] text-blue-600/70 line-clamp-1">Tipografi & kelengkapan</p>
                </div>

                <!-- Indikator Sesuai -->
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/30 p-4 shadow-2xs flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Sesuai</span>
                        <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div class="my-1">
                        <span class="text-2xl sm:text-3xl font-black font-mono text-emerald-700">
                            {{ stats.sesuai }}
                        </span>
                        <span class="text-xs text-emerald-600/80 block font-medium">Indikator Lolos</span>
                    </div>
                    <p class="text-[11px] text-emerald-600/70 line-clamp-1">Memenuhi pedoman</p>
                </div>
            </div>

            <!-- 2.3 NAVIGASI TAB UTAMA -->
            <div class="border-b border-neutral-200 bg-white rounded-xl shadow-2xs overflow-hidden">
                <div class="flex items-center gap-1 p-2 overflow-x-auto no-scrollbar">
                    <button
                        type="button"
                        @click="activeMainTab = 'temuan'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 cursor-pointer',
                            activeMainTab === 'temuan'
                                ? 'bg-[#02549a] text-white shadow-2xs'
                                : 'text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100'
                        ]"
                    >
                        <AlertTriangle class="h-3.5 w-3.5" />
                        <span>Rincian Temuan & Solusi</span>
                        <span class="rounded-full bg-white/20 px-1.5 py-0.2 text-[10px] font-mono">
                            {{ findingList.length }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="activeMainTab = 'tahapan'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 cursor-pointer',
                            activeMainTab === 'tahapan'
                                ? 'bg-[#02549a] text-white shadow-2xs'
                                : 'text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100'
                        ]"
                    >
                        <Layers class="h-3.5 w-3.5" />
                        <span>Evaluasi {{ stageList.length }} Tahapan Publikasi</span>
                    </button>

                    <button
                        type="button"
                        @click="activeMainTab = 'aturan'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 cursor-pointer',
                            activeMainTab === 'aturan'
                                ? 'bg-[#02549a] text-white shadow-2xs'
                                : 'text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100'
                        ]"
                    >
                        <Shield class="h-3.5 w-3.5" />
                        <span>Daftar Seluruh Aturan Yang Dinilai</span>
                        <span v-if="ruleEvalList.length" class="rounded-full bg-neutral-200 text-neutral-700 px-1.5 py-0.2 text-[10px] font-mono">
                            {{ ruleEvalList.length }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="activeMainTab = 'laporan'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-2 cursor-pointer',
                            activeMainTab === 'laporan'
                                ? 'bg-[#02549a] text-white shadow-2xs'
                                : 'text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100'
                        ]"
                    >
                        <FileText class="h-3.5 w-3.5" />
                        <span>Laporan Teks Baku (.TXT)</span>
                    </button>
                </div>
            </div>

            <!-- 2.4 KONTEN TAB 1: RINCIAN TEMUAN & SOLUSI PERBAIKAN -->
            <div v-if="activeMainTab === 'temuan'" class="space-y-4">
                <!-- Filter Bar & Search -->
                <div class="rounded-2xl border border-neutral-200 bg-white p-3.5 sm:p-4 shadow-2xs space-y-3">
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-12">
                        <!-- Search Box -->
                        <div class="relative lg:col-span-5">
                            <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-neutral-400" />
                            <Input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari masalah, nomor halaman, atau kata kunci..."
                                class="pl-9 h-9 text-xs rounded-xl border-neutral-200 bg-neutral-50/50 focus:bg-white"
                            />
                        </div>

                        <!-- Severity Filter Tabs -->
                        <div class="flex items-center gap-1 overflow-x-auto no-scrollbar lg:col-span-4">
                            <button
                                type="button"
                                @click="selectedSeverity = 'all'"
                                :class="[
                                    'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all shrink-0 cursor-pointer',
                                    selectedSeverity === 'all'
                                        ? 'bg-neutral-900 text-white'
                                        : 'bg-neutral-100 text-neutral-600 hover:bg-neutral-200'
                                ]"
                            >
                                Semua ({{ findingList.length }})
                            </button>
                            <button
                                type="button"
                                @click="selectedSeverity = 'kritis'"
                                :class="[
                                    'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all shrink-0 cursor-pointer',
                                    selectedSeverity === 'kritis'
                                        ? 'bg-rose-600 text-white'
                                        : 'bg-rose-50 text-rose-700 hover:bg-rose-100'
                                ]"
                            >
                                Kritis ({{ stats.kritis }})
                            </button>
                            <button
                                type="button"
                                @click="selectedSeverity = 'mayor'"
                                :class="[
                                    'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all shrink-0 cursor-pointer',
                                    selectedSeverity === 'mayor'
                                        ? 'bg-amber-600 text-white'
                                        : 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                                ]"
                            >
                                Mayor ({{ stats.mayor }})
                            </button>
                            <button
                                type="button"
                                @click="selectedSeverity = 'minor'"
                                :class="[
                                    'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all shrink-0 cursor-pointer',
                                    selectedSeverity === 'minor'
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-blue-50 text-blue-700 hover:bg-blue-100'
                                ]"
                            >
                                Minor ({{ stats.minor }})
                            </button>
                        </div>

                        <!-- Stage Dropdown Filter -->
                        <div class="lg:col-span-3">
                            <select
                                v-model="selectedStage"
                                class="w-full h-9 text-xs rounded-xl border border-neutral-200 px-3 bg-white text-neutral-700 focus:outline-none focus:ring-1 focus:ring-[#02549a]"
                            >
                                <option value="all">Semua Tahapan (1 s.d. {{ stageList.length }})</option>
                                <option v-for="stg in stageList" :key="stg.stage" :value="stg.stage.toString()">
                                    Tahapan {{ stg.stage }}: {{ stg.title.replace(/^Tahap\s+\d+:\s*/i, '').slice(0, 34) }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Empty State jika tidak ada temuan -->
                <div
                    v-if="filteredFindings.length === 0"
                    class="rounded-2xl border border-neutral-200 bg-white p-12 text-center shadow-2xs space-y-3"
                >
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <CheckCircle2 class="h-8 w-8" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-base font-bold text-neutral-900">
                            {{ searchQuery || selectedSeverity !== 'all' || selectedStage !== 'all' ? 'Tidak Ada Temuan Sesuai Filter' : 'Publikasi Anda Bebas Temuan!' }}
                        </h3>
                        <p class="text-xs text-neutral-500 max-w-md mx-auto">
                            {{
                                searchQuery || selectedSeverity !== 'all' || selectedStage !== 'all'
                                    ? 'Coba reset kata kunci pencarian atau ubah kategori filter Anda.'
                                    : 'Selamat! Naskah publikasi ini telah memenuhi seluruh kriteria Pedoman Pembuatan Publikasi BPS 2023.'
                            }}
                        </p>
                    </div>
                    <Button
                        v-if="searchQuery || selectedSeverity !== 'all' || selectedStage !== 'all'"
                        variant="outline"
                        size="sm"
                        class="text-xs"
                        @click="() => { searchQuery = ''; selectedSeverity = 'all'; selectedStage = 'all'; }"
                    >
                        Reset Semua Filter
                    </Button>
                </div>

                <!-- DAFTAR KARTU TEMUAN (USER FRIENDLY CARDS) -->
                <div v-else class="space-y-3.5">
                    <div
                        v-for="(f, idx) in filteredFindings"
                        :key="f.id || idx"
                        class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5 shadow-2xs transition-all hover:border-blue-300 hover:shadow-xs space-y-3.5"
                    >
                        <!-- Baris Atas Kartu: Nomor, Tingkat Keparahan, Posisi Halaman, & Kode Aturan -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 pb-2.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 border border-neutral-200">
                                    #{{ idx + 1 }}
                                </span>

                                <!-- Badge Keparahan -->
                                <span
                                    v-if="f.severity === 'kritis'"
                                    class="rounded-full bg-rose-600 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-white"
                                >
                                    KRITIS (WAJIB DIPERBAIKI)
                                </span>
                                <span
                                    v-else-if="f.severity === 'mayor'"
                                    class="rounded-full bg-amber-500 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-white"
                                >
                                    MAYOR (STANDAR BPS)
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-blue-800 border border-blue-200"
                                >
                                    MINOR (SARAN FORMAT)
                                </span>

                                <!-- Kode Aturan Bersih -->
                                <span class="font-mono text-xs font-bold text-[#02549a]">
                                    Aturan {{ f.rule_code }}
                                </span>
                            </div>

                            <!-- Posisi Halaman PDF & Halaman Buku -->
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    v-if="(f as any).occurrence_count && (f as any).occurrence_count > 1"
                                    class="font-mono text-[11px] font-bold text-blue-700 bg-blue-50 px-2 py-1 rounded-lg border border-blue-200"
                                >
                                    {{ (f as any).occurrence_count }} Kemunculan
                                </span>
                                <div class="flex items-center gap-1.5 font-mono text-xs font-bold text-neutral-700 bg-neutral-100 px-2.5 py-1 rounded-lg border border-neutral-200">
                                    <span>PDF Hal. {{ f.page_pdf }}</span>
                                    <span v-if="f.page_book" class="text-neutral-400 font-normal">
                                        (Buku: Hal. {{ f.page_book }})
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Halaman Terkelompok jika ada > 1 kemunculan -->
                        <div
                            v-if="(f as any).pages_list && (f as any).pages_list.length > 1"
                            class="flex flex-wrap items-center gap-1 text-[11px] text-neutral-600"
                        >
                            <span class="font-semibold text-neutral-700 mr-1">Ditemukan pada halaman PDF:</span>
                            <span
                                v-for="pg in (f as any).pages_list"
                                :key="`${f.id}-pg-${pg}`"
                                class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono border border-blue-200"
                            >
                                Hal. {{ pg }}
                            </span>
                        </div>

                        <!-- Judul Temuan & Kategori -->
                        <div class="space-y-1">
                            <h3 class="text-sm sm:text-base font-bold text-neutral-900 leading-snug">
                                {{ f.title }}
                            </h3>
                            <div class="text-[11px] font-medium text-neutral-500">
                                Tahapan {{ f.stage }}: {{ f.stage_title }} • {{ f.category }}
                            </div>
                        </div>

                        <!-- Kotak Uraian Masalah (Temuan) -->
                        <div class="rounded-xl border border-neutral-200 bg-neutral-50/70 p-3 sm:p-3.5 space-y-1">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-neutral-700 uppercase tracking-wider">
                                <AlertCircle class="h-3.5 w-3.5 text-neutral-500" />
                                <span>Masalah Yang Ditemukan:</span>
                            </div>
                            <p class="text-xs sm:text-[13px] text-neutral-700 leading-relaxed font-sans">
                                {{ f.description }}
                            </p>
                        </div>

                        <!-- Kotak Langkah Solusi (Rekomendasi Perbaikan) -->
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3 sm:p-3.5 space-y-1">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-800 uppercase tracking-wider">
                                <CheckCircle2 class="h-3.5 w-3.5 text-emerald-600" />
                                <span>Langkah Perbaikan Yang Dianjurkan:</span>
                            </div>
                            <p class="text-xs sm:text-[13px] text-emerald-950 font-medium leading-relaxed font-sans">
                                {{ f.recommendation }}
                            </p>
                        </div>

                        <!-- Snippet / Cuplikan Bukti jika ada -->
                        <div v-if="f.evidence_snippet" class="rounded-lg bg-neutral-100/70 p-2 text-[11px] font-mono text-neutral-600 border border-neutral-200/60">
                            <span class="font-bold text-neutral-700">Teks Terdeteksi:</span> "{{ f.evidence_snippet }}"
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2.5 KONTEN TAB 2: EVALUASI TAHAPAN DINAMIS STANDAR BPS -->
            <div v-else-if="activeMainTab === 'tahapan'" class="space-y-4">
                <div class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <h3 class="text-sm sm:text-base font-bold text-neutral-900">
                        Evaluasi {{ stageList.length }} Tahapan Audit Dinamis (Pedoman BPS 2023)
                    </h3>
                    <p class="text-xs text-neutral-500 mt-1">
                        Tahapan pemeriksaan disusun otomatis mengikuti struktur aktual bab dan anatomi naskah publikasi Anda. Klik tahapan untuk menyaring temuan.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <div
                        v-for="stg in stageList"
                        :key="stg.stage"
                        @click="filterByStage(stg.stage)"
                        class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xs hover:border-[#02549a] hover:shadow-xs transition-all cursor-pointer flex flex-col justify-between space-y-3"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-[#02549a] text-xs font-black border border-blue-200">
                                    {{ stg.stage }}
                                </div>
                                <span
                                    v-if="stg.kritis > 0 || stg.mayor > 0"
                                    class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200"
                                >
                                    Perlu Perbaikan
                                </span>
                                <span
                                    v-else-if="stg.minor > 0"
                                    class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 border border-blue-200"
                                >
                                    Catatan Minor
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200"
                                >
                                    Sesuai
                                </span>
                            </div>

                            <h4 class="text-xs sm:text-[13px] font-bold text-neutral-900 leading-snug">
                                {{ stg.title }}
                            </h4>

                            <div v-if="(stg as any).page_range" class="inline-block text-[10px] font-mono px-2 py-0.5 rounded bg-neutral-100 text-neutral-600 border border-neutral-200">
                                {{ (stg as any).page_range }}
                            </div>

                            <p class="text-xs text-neutral-600 leading-relaxed">
                                {{ stg.summary }}
                            </p>

                            <ul
                                v-if="(stg as any).details && (stg as any).details.length > 0"
                                class="rounded-lg bg-neutral-50 border border-neutral-200/70 px-2.5 py-2 space-y-0.5 text-[11px] text-neutral-600 list-disc pl-5"
                            >
                                <li v-for="(d, dIdx) in (stg as any).details" :key="`${stg.stage}-d-${dIdx}`">
                                    {{ d }}
                                </li>
                            </ul>
                        </div>

                        <div class="pt-2 border-t border-neutral-100 flex items-center justify-between text-xs">
                            <span class="text-neutral-500 font-medium">Temuan:</span>
                            <span class="font-mono font-bold" :class="stg.kritis + stg.mayor + stg.minor > 0 ? 'text-rose-600' : 'text-emerald-600'">
                                {{ stg.kritis + stg.mayor + stg.minor }} Catatan
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2.6 KONTEN TAB 3: DAFTAR SELURUH ATURAN YANG DINILAI -->
            <div v-else-if="activeMainTab === 'aturan'" class="space-y-4">
                <div class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5 shadow-2xs">
                    <h3 class="text-sm sm:text-base font-bold text-neutral-900">
                        Matriks Kepatuhan 40 Aturan Standar BPS
                    </h3>
                    <p class="text-xs text-neutral-500 mt-1">
                        Daftar lengkap ketentuan Pedoman Pembuatan Publikasi BPS 2023 yang dinilai secara otomatis pada naskah ini.
                    </p>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-2xs">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50/80 text-[11px] font-bold uppercase tracking-wider text-neutral-600">
                                <th class="py-3 px-4">Kode</th>
                                <th class="py-3 px-4">Nama Standar / Aturan</th>
                                <th class="py-3 px-4">Dimensi</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4">Keterangan Evaluasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 text-neutral-800">
                            <tr
                                v-for="r in ruleEvalList"
                                :key="r.rule_code"
                                class="hover:bg-neutral-50/60 transition-colors"
                            >
                                <td class="py-3 px-4 font-mono font-bold text-[#02549a] whitespace-nowrap">
                                    {{ r.rule_code }}
                                </td>
                                <td class="py-3 px-4 font-bold text-neutral-900">
                                    {{ r.title }}
                                </td>
                                <td class="py-3 px-4 text-neutral-500 whitespace-nowrap">
                                    {{ r.category }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span
                                        v-if="r.status === 'Sesuai'"
                                        class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200"
                                    >
                                        Sesuai
                                    </span>
                                    <span
                                        v-else-if="r.status === 'Tidak Sesuai'"
                                        class="rounded-full bg-rose-50 px-2.5 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200"
                                    >
                                        Tidak Sesuai
                                    </span>
                                    <span
                                        v-else
                                        class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200"
                                    >
                                        {{ r.status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-neutral-600 max-w-md">
                                    {{ r.finding || r.standard }}
                                </td>
                            </tr>
                            <tr v-if="ruleEvalList.length === 0">
                                <td colspan="5" class="py-8 text-center text-neutral-400">
                                    Tidak ada data matriks aturan yang tersedia.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2.7 KONTEN TAB 4: LAPORAN TEKS BAKU (.TXT) -->
            <div v-else-if="activeMainTab === 'laporan'" class="space-y-4">
                <div class="rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-neutral-900">
                            Catatan Resmi Pemeriksaan Publikasi Format Baku (.TXT)
                        </h3>
                        <p class="text-xs text-neutral-500 mt-0.5">
                            Format teks laporan 14-seksi baku standar Quality Control Publikasi BPS.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-8 gap-1.5 text-xs font-semibold"
                            @click="copyReportText"
                        >
                            <Copy class="h-3.5 w-3.5" />
                            <span>Salin Teks</span>
                        </Button>
                        <Button
                            size="sm"
                            class="h-8 gap-1.5 text-xs font-bold bg-[#02549a] hover:bg-[#02447d] text-white"
                            @click="downloadReportTxt"
                        >
                            <Download class="h-3.5 w-3.5" />
                            <span>Unduh .TXT</span>
                        </Button>
                    </div>
                </div>

                <div class="rounded-2xl border border-neutral-800 bg-neutral-900 p-4 sm:p-5 text-neutral-100 font-mono text-xs overflow-x-auto whitespace-pre leading-relaxed shadow-xs">
                    {{ report_txt || 'Laporan teks baku sedang disusun oleh sistem evaluasi...' }}
                </div>
            </div>
        </main>
    </div>
</template>
