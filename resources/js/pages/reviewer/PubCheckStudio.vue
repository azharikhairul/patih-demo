<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    Bot,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Copy,
    Download,
    ExternalLink,
    Eye,
    FileCheck2,
    FileDown,
    FileText,
    HelpCircle,
    Info,
    Layers,
    ListFilter,
    Loader2,
    Maximize2,
    MessageSquare,
    Play,
    RefreshCw,
    Search,
    Send,
    Sparkles,
    Upload,
    X,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

interface DocumentItem {
    id: number;
    judul: string;
    doc_code: string;
    nama_file: string;
    versi: number;
    halaman: number;
    ukuran: string;
    status: string;
}

interface TahapanCatalogItem {
    id: number;
    title: string;
    filename: string;
    summary: string;
    badge: string;
}

interface Finding {
    stage: number;
    section: string;
    severity: 'kritis' | 'mayor' | 'minor';
    page_pdf: number;
    page_book: string;
    category: string;
    title: string;
    description: string;
    recommendation: string;
    rule_id?: string;
    rule_code?: string;
}

interface CrossValItem {
    indikator: string;
    sumber_1: string;
    sumber_2: string;
    status: string;
    keterangan: string;
}

const props = defineProps<{
    documents: DocumentItem[];
    initialDocumentId?: number | null;
    initialVersion?: number | null;
    tahapanCatalog: TahapanCatalogItem[];
    aiConfig: {
        provider: string;
        model: string;
        tier: string;
    };
}>();

// State Pemilihan Dokumen
const selectedDocId = ref<number | null>(props.initialDocumentId || (props.documents[0]?.id ?? null));
const uploadedPdf = ref<{
    temp_path: string;
    filename: string;
    pub_name: string;
    total_pages: number;
    file_size: string;
} | null>(null);

const inputMode = ref<'select' | 'upload'>('select');
const fileInput = ref<HTMLInputElement | null>(null);
const isUploading = ref(false);

// State Hasil Audit
const isAuditing = ref(false);
const auditData = ref<any | null>(null);
const activeTab = ref<'findings' | 'stages' | 'crossval' | 'report' | 'docs'>('findings');
const findingFilter = ref<'all' | 'kritis' | 'mayor' | 'minor'>('all');
const searchQuery = ref('');

// State Visual PDF Inspector
const currentPage = ref(1);
const totalPages = ref(1);
const zoomLevel = ref(100);
const isPageLoading = ref(false);
const pdfIdentifier = ref('');

// State 9 Tahapan Dokumen Viewer
const selectedTahapanDoc = ref<number>(1);
const tahapanDocContent = ref('');
const isLoadingTahapanDoc = ref(false);

// State AI Consultation Modal
const isAiModalOpen = ref(false);
const aiQuery = ref('');
const isConsultingAi = ref(false);
const activeFindingForAi = ref<Finding | null>(null);
const aiChatHistory = ref<Array<{ role: 'user' | 'assistant'; content: string; time: string }>>([]);

// Accordion Tahapan & Daftar Tahapan Dinamis
const expandedStages = ref<Record<number, boolean>>({ 1: true, 2: true, 3: true });

const activeStageItems = computed(() => {
    const stagesObj = auditData.value?.stages;
    if (stagesObj && typeof stagesObj === 'object' && Object.keys(stagesObj).length > 0) {
        return Object.entries(stagesObj)
            .map(([k, val]: [string, any]) => {
                const id = Number(val?.id ?? val?.stage ?? k);
                return {
                    id,
                    title: val?.title || `Tahap ${id}`,
                    badge: (val?.title || `Tahap ${id}`).replace(/^Tahap\s+\d+:\s*/i, '').slice(0, 22),
                    summary: val?.summary || 'Pemeriksaan tahap ini telah dievaluasi.',
                    page_range: val?.page_range || '',
                    findings_count: val?.findings_count ?? 0,
                    details: val?.details,
                    action_plan: val?.action_plan,
                };
            })
            .filter((s) => !Number.isNaN(s.id) && s.id > 0)
            .sort((a, b) => a.id - b.id);
    }
    return props.tahapanCatalog.map((t) => ({
        ...t,
        page_range: '',
        findings_count: undefined as number | undefined,
        details: undefined as string[] | undefined,
        action_plan: undefined as string[] | undefined,
    }));
});

const selectedDocument = computed(() => {
    return props.documents.find((d) => d.id === selectedDocId.value) || null;
});

const currentDocumentName = computed(() => {
    if (inputMode.value === 'upload' && uploadedPdf.value) {
        return uploadedPdf.value.pub_name;
    }
    return selectedDocument.value?.judul || 'Pilih Dokumen';
});

// Helper CSRF
const getCsrfToken = () => {
    return (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
};

// Jalankan Pemeriksaan (Execute Audit)
const executeAudit = async () => {
    if (isAuditing.value) return;

    isAuditing.value = true;
    auditData.value = null;

    try {
        const payload: Record<string, any> = {};
        if (inputMode.value === 'upload' && uploadedPdf.value) {
            payload.temp_path = uploadedPdf.value.temp_path;
        } else if (selectedDocId.value) {
            payload.document_id = selectedDocId.value;
            payload.version = selectedDocument.value?.versi || 1;
        } else {
            alert('Silakan pilih dokumen publikasi terlebih dahulu.');
            isAuditing.value = false;
            return;
        }

        const res = await fetch('/reviewer/pubcheck/audit', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'Gagal menjalankan pemeriksaan audit.');
            isAuditing.value = false;
            return;
        }

        auditData.value = data;
        totalPages.value = data.total_pages || 1;
        currentPage.value = 1;
        pdfIdentifier.value = data.pdf_identifier || '';

        // Otomatis buka stage yang memiliki temuan terbanyak secara dinamis
        const stagesObj = data.stages || {};
        expandedStages.value = {};
        Object.entries(stagesObj).forEach(([k, val]: [string, any]) => {
            const sId = Number(val?.id ?? k);
            if (!Number.isNaN(sId) && (val?.findings_count > 0 || sId <= 3)) {
                expandedStages.value[sId] = true;
            }
        });
    } catch (err: any) {
        console.error('Error saat menjalankan audit:', err);
        alert('Terjadi kesalahan koneksi saat memproses pemeriksaan.');
    } finally {
        isAuditing.value = false;
    }
};

// Navigasi Halaman PDF Inspector
const goToPage = (page: number) => {
    if (page < 1) page = 1;
    if (page > totalPages.value) page = totalPages.value;
    currentPage.value = page;
};

const jumpToFindingPage = (page: number) => {
    goToPage(page);
    window.scrollTo({ top: 380, behavior: 'smooth' });
};

// URL Gambar Render Halaman PDF
const pageImageUrl = computed(() => {
    if (!auditData.value) return '';
    const params = new URLSearchParams({
        page: currentPage.value.toString(),
        dpi: Math.round(150 * (zoomLevel.value / 100)).toString(),
    });
    if (pdfIdentifier.value) {
        params.append('pdf_identifier', pdfIdentifier.value);
    } else if (selectedDocId.value) {
        params.append('document_id', selectedDocId.value.toString());
    }
    return `/reviewer/pubcheck/render-page?${params.toString()}`;
});

// Temuan Terfilter
const filteredFindings = computed<Finding[]>(() => {
    if (!auditData.value?.findings) return [];
    let list: Finding[] = auditData.value.findings;

    if (findingFilter.value !== 'all') {
        list = list.filter((f) => f.severity === findingFilter.value);
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (f) =>
                f.title.toLowerCase().includes(q) ||
                f.description.toLowerCase().includes(q) ||
                f.category.toLowerCase().includes(q) ||
                f.page_pdf.toString().includes(q),
        );
    }

    return list;
});

// Temuan pada Halaman Aktif
const findingsOnCurrentPage = computed<Finding[]>(() => {
    if (!auditData.value?.findings) return [];
    return auditData.value.findings.filter((f: Finding) => f.page_pdf === currentPage.value);
});

// Unggah Berkas PDF Baru
const handleFileSelect = async (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (!input.files || input.files.length === 0) return;

    const file = input.files[0];
    if (file.type !== 'application/pdf') {
        alert('Berkas harus berformat PDF');
        return;
    }

    isUploading.value = true;
    const formData = new FormData();
    formData.append('file', file);

    try {
        const res = await fetch('/reviewer/pubcheck/upload', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: formData,
        });

        const data = await res.json();
        if (data.success) {
            uploadedPdf.value = {
                temp_path: data.temp_path,
                filename: data.filename,
                pub_name: data.pub_name,
                total_pages: data.total_pages,
                file_size: data.file_size,
            };
            inputMode.value = 'upload';
            // Langsung jalankan audit otomatis
            executeAudit();
        } else {
            alert(data.message || 'Gagal mengunggah berkas PDF.');
        }
    } catch (err) {
        console.error('Upload error:', err);
        alert('Gagal mengunggah PDF ke server.');
    } finally {
        isUploading.value = false;
        if (fileInput.value) fileInput.value.value = '';
    }
};

// Muat Dokumen Tahapan
const loadTahapanDoc = async (stageId: number) => {
    selectedTahapanDoc.value = stageId;
    isLoadingTahapanDoc.value = true;
    try {
        const res = await fetch(`/reviewer/pubcheck/tahapan-doc/${stageId}`);
        const data = await res.json();
        tahapanDocContent.value = data.content || 'Dokumen belum tersedia.';
    } catch (err) {
        tahapanDocContent.value = 'Gagal memuat dokumen acuan tahapan.';
    } finally {
        isLoadingTahapanDoc.value = false;
    }
};

// Konsultasi AI
const openAiConsult = (finding?: Finding) => {
    activeFindingForAi.value = finding || null;
    isAiModalOpen.value = true;
    if (aiChatHistory.value.length === 0 && finding) {
        aiChatHistory.value.push({
            role: 'assistant',
            content: `Halo! Saya Asisten AI Publikasi BPS. Terkait temuan **"${finding.title}"** pada halaman ${finding.page_pdf}: \n\n*${finding.description}*\n\nApa yang ingin Anda tanyakan atau konsultasikan mengenai rekomendasi teknis perbaikannya di InDesign/kaidah BPS?`,
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });
    }
};

const sendAiQuestion = async () => {
    if (!aiQuery.value.trim() || isConsultingAi.value) return;

    const userText = aiQuery.value.trim();
    aiQuery.value = '';
    aiChatHistory.value.push({
        role: 'user',
        content: userText,
        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    });

    isConsultingAi.value = true;
    try {
        const res = await fetch('/reviewer/pubcheck/ai-consult', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                query: userText,
                finding_id: activeFindingForAi.value?.rule_id || activeFindingForAi.value?.category || '',
                context: activeFindingForAi.value
                    ? `Temuan: ${activeFindingForAi.value.title}. Halaman: ${activeFindingForAi.value.page_pdf}. ${activeFindingForAi.value.description}`
                    : 'Publikasi BPS 2026',
            }),
        });

        const data = await res.json();
        aiChatHistory.value.push({
            role: 'assistant',
            content: data.answer || 'Maaf, saya tidak dapat merespons saat ini.',
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });
    } catch (err) {
        aiChatHistory.value.push({
            role: 'assistant',
            content: 'Gagal menghubungi layanan konsultasi AI. Pastikan server memiliki koneksi internet aktif.',
            time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });
    } finally {
        isConsultingAi.value = false;
    }
};

// Salin Laporan TXT
const copyReportText = () => {
    if (!auditData.value?.report_txt) return;
    navigator.clipboard.writeText(auditData.value.report_txt);
    alert('Laporan baku BPS berhasil disalin ke clipboard!');
};

// Unduh Laporan TXT
const downloadReportTxt = () => {
    if (!auditData.value?.report_txt) return;
    const blob = new Blob([auditData.value.report_txt], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Catatan Pemeriksaan - ${auditData.value.pub_name || 'Publikasi'}.txt`;
    a.click();
    URL.revokeObjectURL(url);
};

onMounted(() => {
    loadTahapanDoc(1);
    // Jalankan audit langsung jika dokumen awal dipilih
    if (selectedDocId.value) {
        executeAudit();
    }
});
</script>

<template>
    <Head :title="`PubCheck Studio — ${currentDocumentName} • BPS`" />

    <!-- Container Utama: Dark Futuristic AI Studio Layout -->
    <div class="min-h-screen bg-[#070c1b] text-slate-100 flex flex-col font-sans antialiased selection:bg-cyan-500 selection:text-white">
        <!-- Top Navbar -->
        <header class="h-16 border-b border-slate-800/80 bg-[#0b1329]/90 backdrop-blur-md sticky top-0 z-40 px-4 sm:px-6 flex items-center justify-between">
            <div class="flex items-center gap-3.5">
                <Link
                    href="/reviewer/dashboard"
                    class="h-9 w-9 rounded-lg border border-slate-700/80 bg-slate-800/60 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-700 transition"
                    title="Kembali ke Dashboard PATIH"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-cyan-600 via-blue-600 to-indigo-600 flex items-center justify-center shadow-lg shadow-cyan-500/20">
                        <Sparkles class="h-5 w-5 text-white animate-pulse" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-base font-black tracking-tight bg-gradient-to-r from-white via-slate-200 to-cyan-300 bg-clip-text text-transparent">
                                Studio
                            </h1>
                            <span class="rounded-full bg-cyan-500/15 border border-cyan-500/30 px-2 py-0.5 text-[10px] font-bold text-cyan-300 uppercase tracking-widest">
                                v3.0 • Standar BPS 2023
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Mesin Audit Publikasi Cepat & Deterministik BPS
                        </p>
                    </div>
                </div>
            </div>

            <!-- Header Right: Provider status & AI Assistant Button -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2 rounded-lg border border-slate-800 bg-slate-900/60 px-3 py-1.5 text-xs text-slate-300">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span class="text-slate-400">Model:</span>
                    <span class="font-bold text-cyan-300">{{ props.aiConfig.model }}</span>
                </div>

                <button
                    type="button"
                    class="h-9 gap-1.5 rounded-lg border border-cyan-500/40 bg-cyan-500/10 px-3.5 text-xs font-bold text-cyan-300 hover:bg-cyan-500/20 hover:border-cyan-400 transition flex items-center shadow-xs"
                    @click="openAiConsult()"
                >
                    <Bot class="h-4 w-4 text-cyan-400" />
                    <span class="hidden sm:inline">Konsultasi AI</span>
                </button>
            </div>
        </header>

        <!-- Main Workspace Body -->
        <main class="flex-1 p-3 sm:p-5 max-w-[1720px] mx-auto w-full space-y-4">
            <!-- 1. Control Panel: Selector & Actions -->
            <section class="rounded-2xl border border-slate-800/90 bg-[#0d1630]/80 p-3.5 sm:p-4 shadow-xl backdrop-blur-sm">
                <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3.5">
                    <!-- Left: Selector Mode -->
                    <div class="flex flex-wrap items-center gap-2.5 flex-1">
                        <div class="inline-flex rounded-xl bg-slate-900/80 p-1 border border-slate-800">
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition"
                                :class="inputMode === 'select' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                                @click="inputMode = 'select'"
                            >
                                Arsip PATIH
                            </button>
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition"
                                :class="inputMode === 'upload' ? 'bg-cyan-600 text-white shadow-sm' : 'text-slate-400 hover:text-white'"
                                @click="inputMode = 'upload'"
                            >
                                Unggah PDF
                            </button>
                        </div>

                        <!-- Dropdown Select Dokumen Existing -->
                        <div v-if="inputMode === 'select'" class="flex-1 min-w-[260px] max-w-xl">
                            <select
                                v-model="selectedDocId"
                                class="w-full h-10 rounded-xl border border-slate-700 bg-slate-900/90 px-3 text-xs font-medium text-slate-100 focus:border-cyan-500 focus:outline-none focus:ring-1 focus:ring-cyan-500"
                                :disabled="isAuditing"
                            >
                                <option v-for="doc in props.documents" :key="doc.id" :value="doc.id">
                                    [{{ doc.doc_code }}] {{ doc.judul }} ({{ doc.halaman }} Hal • v{{ doc.versi }})
                                </option>
                            </select>
                        </div>

                        <!-- File Input / Upload Box -->
                        <div v-else class="flex items-center gap-2 flex-1">
                            <input
                                ref="fileInput"
                                type="file"
                                accept="application/pdf"
                                class="hidden"
                                @change="handleFileSelect"
                            />
                            <button
                                type="button"
                                class="h-10 px-4 rounded-xl border border-dashed border-cyan-500/50 bg-cyan-500/5 text-cyan-300 text-xs font-semibold hover:bg-cyan-500/10 hover:border-cyan-400 transition flex items-center gap-2"
                                :disabled="isUploading || isAuditing"
                                @click="fileInput?.click()"
                            >
                                <Upload class="h-4 w-4" />
                                <span>{{ isUploading ? 'Mengunggah Berkas...' : 'Pilih Berkas PDF dari Komputer' }}</span>
                            </button>
                            <span v-if="uploadedPdf" class="text-xs text-slate-300 font-mono bg-slate-900/80 px-2.5 py-1.5 rounded-lg border border-slate-800">
                                {{ uploadedPdf.filename }} ({{ uploadedPdf.total_pages }} Hal)
                            </span>
                        </div>
                    </div>

                    <!-- Right: Execute Button -->
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            class="h-10 px-5 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 text-white font-bold text-xs tracking-wide shadow-lg shadow-cyan-500/25 hover:from-cyan-400 hover:to-blue-500 transition flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="isAuditing || (!selectedDocId && !uploadedPdf)"
                            @click="executeAudit"
                        >
                            <Loader2 v-if="isAuditing" class="h-4 w-4 animate-spin text-white" />
                            <Play v-else class="h-4 w-4 fill-white" />
                            <span>{{ isAuditing ? 'Mengevaluasi Naskah...' : 'Jalankan Pemeriksaan' }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 2. Metrics Grid -->
            <section class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                <!-- Verdict Status -->
                <div class="rounded-2xl border border-slate-800 bg-[#0d1630]/90 p-4 relative overflow-hidden">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Status Kelayakan</div>
                    <div class="mt-1.5 flex items-center gap-2">
                        <span
                            v-if="!auditData"
                            class="text-sm font-semibold text-slate-400"
                        >
                            Menunggu Pemeriksaan
                        </span>
                        <span
                            v-else-if="auditData.stats.kritis === 0 && auditData.stats.mayor === 0"
                            class="text-base sm:text-lg font-black text-emerald-400 flex items-center gap-1.5"
                        >
                            <CheckCircle2 class="h-5 w-5" />
                            <span>Sesuai Standar</span>
                        </span>
                        <span
                            v-else
                            class="text-base sm:text-lg font-black text-rose-400 flex items-center gap-1.5"
                        >
                            <AlertCircle class="h-5 w-5" />
                            <span>Perlu Perbaikan</span>
                        </span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">Pedoman Pembuatan Publikasi 2023</span>
                </div>

                <!-- Total Halaman -->
                <div class="rounded-2xl border border-slate-800 bg-[#0d1630]/90 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Halaman</div>
                    <div class="mt-1 text-2xl font-black text-white font-mono">
                        {{ auditData ? auditData.total_pages : (selectedDocument?.halaman || 0) }}
                        <span class="text-xs font-sans text-slate-400 font-normal">Hal</span>
                    </div>
                    <span class="text-[10px] text-cyan-400 mt-1 block">
                        {{ auditData?.is_kda ? 'Publikasi Kecamatan (KDA)' : 'Publikasi Sektoral Umum' }}
                    </span>
                </div>

                <!-- Total Temuan -->
                <div class="rounded-2xl border border-slate-800 bg-[#0d1630]/90 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Catatan Temuan</div>
                    <div class="mt-1 text-2xl font-black text-amber-400 font-mono">
                        {{ auditData ? auditData.stats.total_findings : 0 }}
                        <span class="text-xs font-sans text-slate-400 font-normal">Isu</span>
                    </div>
                    <span class="text-[10px] text-slate-400 mt-1 block">Terdokumentasi dalam audit</span>
                </div>

                <!-- Rincian Severity -->
                <div class="rounded-2xl border border-slate-800 bg-[#0d1630]/90 p-4">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rincian Severity</div>
                    <div class="mt-1.5 flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs font-bold font-mono">
                            {{ auditData ? auditData.stats.kritis : 0 }} Kritis
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold font-mono">
                            {{ auditData ? auditData.stats.mayor : 0 }} Mayor
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/15 border border-blue-500/30 text-blue-300 text-xs font-bold font-mono">
                            {{ auditData ? auditData.stats.minor : 0 }} Minor
                        </span>
                    </div>
                    <span class="text-[10px] text-slate-500 mt-1 block">Skala prioritas tindak lanjut</span>
                </div>
            </section>

            <!-- 3. Pipeline Tahapan Dinamis Interaktif -->
            <section class="rounded-2xl border border-slate-800/90 bg-[#0d1630]/80 p-4 shadow-xl">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <Layers class="h-4 w-4 text-cyan-400" />
                        <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">
                            Pipeline {{ activeStageItems.length }} Tahapan Pemeriksaan Dinamis BPS
                        </h2>
                    </div>
                    <span class="text-[11px] text-slate-400 font-mono">
                        {{ auditData ? `${activeStageItems.length} / ${activeStageItems.length} Tahapan Selesai Dievaluasi` : 'Siap Menjalankan Agen' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                    <div
                        v-for="t in activeStageItems"
                        :key="t.id"
                        class="rounded-xl border p-2.5 transition cursor-pointer select-none"
                        :class="
                            auditData
                                ? 'bg-slate-900/90 border-cyan-500/40 hover:border-cyan-400'
                                : 'bg-slate-900/40 border-slate-800 opacity-60'
                        "
                        @click="
                            activeTab = 'stages';
                            expandedStages[t.id] = true;
                        "
                    >
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-[10px] font-bold text-slate-400 font-mono">T-{{ String(t.id).padStart(2, '0') }}</span>
                            <CheckCircle2 v-if="auditData" class="h-3.5 w-3.5 text-emerald-400" />
                            <span v-else class="h-2 w-2 rounded-full bg-slate-700"></span>
                        </div>
                        <div class="text-[11px] font-semibold text-slate-200 line-clamp-1 leading-snug" :title="t.title">
                            {{ t.badge }}
                        </div>
                        <div v-if="t.findings_count !== undefined" class="text-[10px] mt-1 font-mono text-amber-400">
                            {{ t.findings_count }} temuan
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. Split Workstation: Visual PDF Inspector (Kiri) & Audit Center (Kanan) -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <!-- Kolom Kiri: Visual PDF Inspector -->
                <div class="lg:col-span-6 rounded-2xl border border-slate-800/90 bg-[#0d1630]/90 p-4 space-y-3 shadow-xl">
                    <!-- Inspector Header & Controls -->
                    <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                        <div class="flex items-center gap-2">
                            <Eye class="h-4 w-4 text-cyan-400" />
                            <h3 class="text-xs sm:text-sm font-bold text-white">Visual PDF Inspector</h3>
                        </div>

                        <!-- Pagination & Zoom Controls -->
                        <div class="flex items-center gap-1.5 text-xs">
                            <button
                                type="button"
                                class="h-7 w-7 rounded-lg border border-slate-700 bg-slate-800/80 flex items-center justify-center text-slate-300 hover:text-white disabled:opacity-40"
                                :disabled="currentPage <= 1 || !auditData"
                                @click="goToPage(currentPage - 1)"
                            >
                                ‹
                            </button>
                            <span class="px-2 font-mono text-[11px] text-slate-300">
                                Hal <strong class="text-cyan-300">{{ currentPage }}</strong> / {{ totalPages }}
                            </span>
                            <button
                                type="button"
                                class="h-7 w-7 rounded-lg border border-slate-700 bg-slate-800/80 flex items-center justify-center text-slate-300 hover:text-white disabled:opacity-40"
                                :disabled="currentPage >= totalPages || !auditData"
                                @click="goToPage(currentPage + 1)"
                            >
                                ›
                            </button>

                            <div class="h-4 w-[1px] bg-slate-700 mx-1"></div>

                            <button
                                type="button"
                                class="h-7 px-2 rounded-lg border border-slate-700 bg-slate-800/80 text-[10px] font-mono text-slate-300 hover:text-white"
                                @click="zoomLevel = zoomLevel === 100 ? 130 : 100"
                            >
                                {{ zoomLevel }}%
                            </button>
                        </div>
                    </div>

                    <!-- PDF Rendered Viewport -->
                    <div class="rounded-xl border border-slate-800 bg-[#060a17] min-h-[580px] max-h-[750px] overflow-auto flex items-center justify-center relative p-3">
                        <div v-if="!auditData" class="text-center p-8 text-slate-500 space-y-2">
                            <FileText class="h-12 w-12 mx-auto text-slate-600 opacity-60" />
                            <h4 class="text-sm font-bold text-slate-400">Belum Ada Dokumen Aktif</h4>
                            <p class="text-xs text-slate-500 max-w-sm">
                                Tekan tombol <strong>"Jalankan Pemeriksaan"</strong> di atas untuk memuat dan menganalisis naskah publikasi ini.
                            </p>
                        </div>

                        <img
                            v-else
                            :src="pageImageUrl"
                            :alt="`Halaman PDF ${currentPage}`"
                            class="max-w-full rounded-md shadow-2xl transition duration-200"
                            :style="{ width: zoomLevel !== 100 ? `${zoomLevel}%` : 'auto' }"
                        />
                    </div>

                    <!-- Page Issue Status Bar -->
                    <div class="rounded-xl border border-slate-800/80 bg-slate-900/60 p-2.5 text-xs flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-slate-400">Halaman PDF: {{ currentPage }}</span>
                            <span v-if="findingsOnCurrentPage.length > 0" class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[10px] font-bold">
                                {{ findingsOnCurrentPage.length }} Catatan Temuan di Halaman Ini
                            </span>
                            <span v-else class="text-slate-500 text-[11px]">Halaman ini bersih dari temuan otomatis</span>
                        </div>

                        <span class="text-[10px] text-slate-500 font-mono">PyMuPDF 150 DPI Render</span>
                    </div>
                </div>

                <!-- Kolom Kanan: Audit Center dengan 5 Tab Lengkap -->
                <div class="lg:col-span-6 rounded-2xl border border-slate-800/90 bg-[#0d1630]/90 p-4 space-y-3 shadow-xl">
                    <!-- Nav Tabs (Sama Persis pub-check3) -->
                    <div class="flex items-center gap-1.5 border-b border-slate-800 pb-2.5 overflow-x-auto text-xs">
                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg font-bold flex items-center gap-1.5 transition shrink-0"
                            :class="activeTab === 'findings' ? 'bg-cyan-500/20 border border-cyan-500/40 text-cyan-300' : 'text-slate-400 hover:text-white'"
                            @click="activeTab = 'findings'"
                        >
                            <AlertTriangle class="h-3.5 w-3.5" />
                            <span>Daftar Temuan ({{ auditData?.stats.total_findings ?? 0 }})</span>
                        </button>

                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg font-bold flex items-center gap-1.5 transition shrink-0"
                            :class="activeTab === 'stages' ? 'bg-cyan-500/20 border border-cyan-500/40 text-cyan-300' : 'text-slate-400 hover:text-white'"
                            @click="activeTab = 'stages'"
                        >
                            <Layers class="h-3.5 w-3.5" />
                            <span>{{ activeStageItems.length }} Tahapan Audit</span>
                        </button>

                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg font-bold flex items-center gap-1.5 transition shrink-0"
                            :class="activeTab === 'crossval' ? 'bg-cyan-500/20 border border-cyan-500/40 text-cyan-300' : 'text-slate-400 hover:text-white'"
                            @click="activeTab = 'crossval'"
                        >
                            <RefreshCw class="h-3.5 w-3.5" />
                            <span>Validasi Silang</span>
                        </button>

                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg font-bold flex items-center gap-1.5 transition shrink-0"
                            :class="activeTab === 'report' ? 'bg-cyan-500/20 border border-cyan-500/40 text-cyan-300' : 'text-slate-400 hover:text-white'"
                            @click="activeTab = 'report'"
                        >
                            <FileText class="h-3.5 w-3.5" />
                            <span>Laporan Baku .TXT</span>
                        </button>

                        <button
                            type="button"
                            class="px-3 py-1.5 rounded-lg font-bold flex items-center gap-1.5 transition shrink-0"
                            :class="activeTab === 'docs' ? 'bg-cyan-500/20 border border-cyan-500/40 text-cyan-300' : 'text-slate-400 hover:text-white'"
                            @click="activeTab = 'docs'"
                        >
                            <HelpCircle class="h-3.5 w-3.5" />
                            <span>Rubrik Pedoman (1-9)</span>
                        </button>
                    </div>

                    <!-- TAB 1: DAFTAR TEMUAN -->
                    <div v-show="activeTab === 'findings'" class="space-y-3">
                        <!-- Search & Filter Bar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="relative flex-1 min-w-[200px]">
                                <Search class="h-3.5 w-3.5 absolute left-3 top-3 text-slate-400" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Cari temuan, kata kunci, nomor halaman..."
                                    class="w-full h-9 rounded-xl border border-slate-700 bg-slate-900/90 pl-9 pr-3 text-xs text-slate-200 placeholder-slate-500 focus:border-cyan-500 focus:outline-none"
                                />
                            </div>

                            <div class="inline-flex rounded-lg bg-slate-900/90 p-1 border border-slate-800 text-[11px]">
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded-md font-semibold transition"
                                    :class="findingFilter === 'all' ? 'bg-slate-700 text-white' : 'text-slate-400'"
                                    @click="findingFilter = 'all'"
                                >
                                    Semua ({{ auditData?.stats.total_findings ?? 0 }})
                                </button>
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded-md font-semibold transition text-rose-300"
                                    :class="findingFilter === 'kritis' ? 'bg-rose-500/20 border border-rose-500/30' : ''"
                                    @click="findingFilter = 'kritis'"
                                >
                                    Kritis ({{ auditData?.stats.kritis ?? 0 }})
                                </button>
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded-md font-semibold transition text-amber-300"
                                    :class="findingFilter === 'mayor' ? 'bg-amber-500/20 border border-amber-500/30' : ''"
                                    @click="findingFilter = 'mayor'"
                                >
                                    Mayor ({{ auditData?.stats.mayor ?? 0 }})
                                </button>
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded-md font-semibold transition text-blue-300"
                                    :class="findingFilter === 'minor' ? 'bg-blue-500/20 border border-blue-500/30' : ''"
                                    @click="findingFilter = 'minor'"
                                >
                                    Minor ({{ auditData?.stats.minor ?? 0 }})
                                </button>
                            </div>
                        </div>

                        <!-- Findings Scroll List -->
                        <div class="space-y-2.5 max-h-[640px] overflow-y-auto pr-1">
                            <div v-if="!auditData" class="p-8 text-center text-slate-500 text-xs">
                                Jalankan pemeriksaan untuk memuat daftar temuan audit.
                            </div>
                            <div v-else-if="filteredFindings.length === 0" class="p-8 text-center text-slate-400 text-xs">
                                Tidak ada temuan yang cocok dengan filter pencarian.
                            </div>

                            <!-- Finding Card Item -->
                            <div
                                v-for="(f, idx) in filteredFindings"
                                :key="idx"
                                class="rounded-xl border p-3 text-xs space-y-2 transition hover:border-slate-600 bg-slate-900/70"
                                :class="
                                    f.severity === 'kritis'
                                        ? 'border-rose-500/40'
                                        : f.severity === 'mayor'
                                          ? 'border-amber-500/40'
                                          : 'border-blue-500/30'
                                "
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider"
                                                :class="
                                                    f.severity === 'kritis'
                                                        ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30'
                                                        : f.severity === 'mayor'
                                                          ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                                                          : 'bg-blue-500/20 text-blue-300 border border-blue-500/30'
                                                "
                                            >
                                                {{ f.severity }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 font-mono">{{ f.section }}</span>
                                        </div>
                                        <h4 class="font-bold text-slate-100 text-sm leading-snug">
                                            {{ f.title }}
                                        </h4>
                                    </div>

                                    <!-- Jump to Page Button -->
                                    <button
                                        type="button"
                                        class="h-7 px-2.5 rounded-lg border border-slate-700 bg-slate-800 text-cyan-300 text-[11px] font-bold hover:bg-slate-700 hover:text-white transition shrink-0 flex items-center gap-1"
                                        @click="jumpToFindingPage(f.page_pdf)"
                                        title="Buka Halaman pada PDF Inspector"
                                    >
                                        <Eye class="h-3 w-3" />
                                        <span>Hal {{ f.page_pdf }}</span>
                                    </button>
                                </div>

                                <p class="text-slate-300 text-[11px] leading-relaxed">
                                    {{ f.description }}
                                </p>

                                <div class="rounded-lg bg-slate-800/80 p-2 text-[11px] border border-slate-700/80 flex items-start gap-1.5 text-slate-300">
                                    <Check class="h-3.5 w-3.5 text-cyan-400 shrink-0 mt-0.5" />
                                    <div>
                                        <strong class="text-cyan-300">Rekomendasi:</strong> {{ f.recommendation }}
                                    </div>
                                </div>

                                <!-- Action Footer: Tanya AI -->
                                <div class="pt-1 flex justify-end">
                                    <button
                                        type="button"
                                        class="text-[11px] text-cyan-400 hover:text-cyan-300 font-bold flex items-center gap-1 transition"
                                        @click="openAiConsult(f)"
                                    >
                                        <Bot class="h-3 w-3" />
                                        <span>Konsultasi Solusi InDesign dengan AI</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: TAHAPAN AUDIT DINAMIS -->
                    <div v-show="activeTab === 'stages'" class="space-y-3 max-h-[680px] overflow-y-auto pr-1">
                        <div v-for="t in activeStageItems" :key="t.id" class="rounded-xl border border-slate-800 bg-slate-900/80 overflow-hidden text-xs">
                            <!-- Accordion Header -->
                            <div
                                class="p-3 flex items-center justify-between cursor-pointer hover:bg-slate-800/50 transition select-none"
                                @click="expandedStages[t.id] = !expandedStages[t.id]"
                            >
                                <div class="flex items-center gap-2.5">
                                    <span class="h-6 w-6 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 font-mono font-bold flex items-center justify-center text-[10px]">
                                        {{ t.id }}
                                    </span>
                                    <div>
                                        <h4 class="font-bold text-slate-200 text-xs sm:text-sm">
                                            {{ t.title }}
                                        </h4>
                                        <p class="text-[11px] text-slate-400 mt-0.5">{{ t.summary }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span v-if="t.page_range" class="px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-mono text-[10px] border border-slate-700">
                                        {{ t.page_range }}
                                    </span>
                                    <span v-if="t.findings_count !== undefined" class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-300 font-bold font-mono text-[10px]">
                                        {{ t.findings_count }} Isu
                                    </span>
                                    <ChevronDown
                                        class="h-4 w-4 text-slate-400 transition-transform duration-200"
                                        :class="expandedStages[t.id] ? 'rotate-180' : ''"
                                    />
                                </div>
                            </div>

                            <!-- Accordion Body -->
                            <div v-if="expandedStages[t.id]" class="p-3.5 border-t border-slate-800 bg-[#060a17]/50 space-y-2">
                                <div v-if="auditData" class="space-y-2">
                                    <div class="text-[11px] text-cyan-300 font-semibold flex items-center gap-1.5">
                                        <Info class="h-3.5 w-3.5" />
                                        <span>{{ t.summary }}</span>
                                    </div>

                                    <ul v-if="t.details" class="space-y-1 pl-4 list-disc text-slate-300 text-[11px]">
                                        <li v-for="(d, i) in t.details" :key="i">
                                            {{ d }}
                                        </li>
                                    </ul>

                                    <ul v-if="t.action_plan" class="space-y-1 pl-4 list-disc text-slate-300 text-[11px]">
                                        <li v-for="(a, i) in t.action_plan" :key="i">
                                            {{ a }}
                                        </li>
                                    </ul>
                                </div>
                                <div v-else class="text-slate-500 text-[11px]">
                                    Menunggu proses audit dijalankan untuk tahapan ini.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: VALIDASI SILANG DATA (CROSS-VAL) -->
                    <div v-show="activeTab === 'crossval'" class="space-y-3 max-h-[680px] overflow-y-auto pr-1">
                        <div class="rounded-xl border border-cyan-500/30 bg-cyan-500/5 p-3 text-xs text-slate-300">
                            <h4 class="font-bold text-cyan-300 text-sm mb-1">
                                Rekonsiliasi Silang Matematis & Uji Logika Statistik
                            </h4>
                            <p class="text-[11px] text-slate-400">
                                Menganalisis ketidaksesuaian data antar-tabel serta inkonsistensi antara narasi ulasan dengan badan tabel data sektoral.
                            </p>
                        </div>

                        <div v-if="!auditData?.stages[8]?.matrix" class="p-8 text-center text-slate-500 text-xs">
                            Jalankan audit untuk melihat hasil uji silang matematis.
                        </div>

                        <div v-else class="space-y-2.5">
                            <div
                                v-for="(item, idx) in auditData.stages[8].matrix"
                                :key="idx"
                                class="rounded-xl border border-slate-800 bg-slate-900/80 p-3 space-y-2 text-xs"
                            >
                                <div class="flex items-center justify-between">
                                    <h5 class="font-bold text-slate-100 text-sm">{{ item.indikator }}</h5>
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider"
                                        :class="item.status.includes('GALAT') || item.status.includes('KONTRADIKSI') ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'"
                                    >
                                        {{ item.status }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-400">
                                    <div>
                                        <span class="block text-[10px] text-slate-500 uppercase font-semibold">Komparasi 1:</span>
                                        <span class="text-slate-200 font-mono">{{ item.sumber_1 }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-500 uppercase font-semibold">Komparasi 2:</span>
                                        <span class="text-slate-200 font-mono">{{ item.sumber_2 }}</span>
                                    </div>
                                </div>

                                <p class="text-slate-300 text-[11px] bg-slate-950/60 p-2 rounded-lg border border-slate-800 font-mono">
                                    {{ item.keterangan }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: LAPORAN BAKU BPS (.TXT) -->
                    <div v-show="activeTab === 'report'" class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-400 font-mono">
                                {{ auditData?.pub_name || 'Laporan Pemeriksaan Publikasi' }}
                            </span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="h-8 px-3 rounded-lg border border-slate-700 bg-slate-800 text-xs font-semibold text-slate-300 hover:text-white flex items-center gap-1.5 transition"
                                    :disabled="!auditData?.report_txt"
                                    @click="copyReportText"
                                >
                                    <Copy class="h-3.5 w-3.5" />
                                    <span>Salin Teks</span>
                                </button>
                                <button
                                    type="button"
                                    class="h-8 px-3 rounded-lg border border-cyan-500/40 bg-cyan-500/10 text-xs font-bold text-cyan-300 hover:bg-cyan-500/20 flex items-center gap-1.5 transition"
                                    :disabled="!auditData?.report_txt"
                                    @click="downloadReportTxt"
                                >
                                    <FileDown class="h-3.5 w-3.5" />
                                    <span>Unduh .TXT</span>
                                </button>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-[#060a17] p-4 text-[11px] font-mono text-slate-200 max-h-[600px] overflow-auto whitespace-pre-wrap leading-relaxed select-text">
                            {{ auditData?.report_txt || 'Laporan resmi akan tampil setelah pemeriksaan dijalankan...' }}
                        </div>
                    </div>

                    <!-- TAB 5: DOKUMENTASI RUBRIK 9 TAHAPAN -->
                    <div v-show="activeTab === 'docs'" class="space-y-3">
                        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
                            <button
                                v-for="t in props.tahapanCatalog"
                                :key="t.id"
                                type="button"
                                class="px-2.5 py-1 rounded-lg font-bold shrink-0 transition"
                                :class="selectedTahapanDoc === t.id ? 'bg-cyan-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white'"
                                @click="loadTahapanDoc(t.id)"
                            >
                                Tahap {{ t.id }}
                            </button>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-[#060a17] p-4 text-[11px] font-mono text-slate-300 max-h-[600px] overflow-auto whitespace-pre-wrap leading-relaxed select-text">
                            <div v-if="isLoadingTahapanDoc" class="text-center py-8 text-slate-500">
                                <Loader2 class="h-6 w-6 animate-spin mx-auto text-cyan-400 mb-2" />
                                Memuat dokumen rubrik tahapan...
                            </div>
                            <div v-else>
                                {{ tahapanDocContent }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- AI Assistant Modal Dialog -->
        <div v-if="isAiModalOpen" class="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="rounded-2xl border border-slate-700 bg-[#0d1630] max-w-2xl w-full shadow-2xl flex flex-col max-h-[85vh] overflow-hidden">
                <!-- Modal Header -->
                <div class="p-4 border-b border-slate-800 flex items-center justify-between bg-slate-900/60">
                    <div class="flex items-center gap-2.5">
                        <div class="h-8 w-8 rounded-lg bg-cyan-600/20 border border-cyan-500/40 flex items-center justify-center text-cyan-400">
                            <Bot class="h-4 w-4" />
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-100 text-sm">Asisten Ahli AI Publikasi BPS</h3>
                            <p class="text-[11px] text-cyan-400 font-mono">{{ props.aiConfig.model }} • Knowledge Base InDesign & Pedoman 2023</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="h-8 w-8 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 flex items-center justify-center"
                        @click="isAiModalOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Chat History -->
                <div class="flex-1 p-4 space-y-3 overflow-y-auto max-h-[460px] text-xs">
                    <div
                        v-for="(msg, i) in aiChatHistory"
                        :key="i"
                        class="flex gap-2.5"
                        :class="msg.role === 'user' ? 'justify-end' : 'justify-start'"
                    >
                        <div
                            class="max-w-[85%] rounded-2xl p-3 leading-relaxed whitespace-pre-wrap"
                            :class="
                                msg.role === 'user'
                                    ? 'bg-cyan-600 text-white rounded-br-none'
                                    : 'bg-slate-800 text-slate-200 border border-slate-700/80 rounded-bl-none'
                            "
                        >
                            {{ msg.content }}
                            <span class="block text-[9px] mt-1 opacity-60 text-right">{{ msg.time }}</span>
                        </div>
                    </div>

                    <div v-if="isConsultingAi" class="flex gap-2 items-center text-slate-400 text-xs pl-2">
                        <Loader2 class="h-3.5 w-3.5 animate-spin text-cyan-400" />
                        <span>Asisten AI sedang menyusun rekomendasi...</span>
                    </div>
                </div>

                <!-- Chat Input Footer -->
                <div class="p-3 border-t border-slate-800 bg-slate-900/60 flex items-center gap-2">
                    <input
                        v-model="aiQuery"
                        type="text"
                        placeholder="Ketik pertanyaan terkait perbaikan InDesign, rumus tabel, atau kaidah BPS..."
                        class="flex-1 h-10 rounded-xl border border-slate-700 bg-slate-950 px-3.5 text-xs text-slate-100 focus:border-cyan-500 focus:outline-none"
                        @keyup.enter="sendAiQuestion"
                    />
                    <button
                        type="button"
                        class="h-10 px-4 rounded-xl bg-cyan-600 text-white text-xs font-bold hover:bg-cyan-500 transition flex items-center gap-1.5 disabled:opacity-50"
                        :disabled="!aiQuery.trim() || isConsultingAi"
                        @click="sendAiQuestion"
                    >
                        <Send class="h-3.5 w-3.5" />
                        <span>Kirim</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Custom scrollbar untuk nuansa dark studio */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
::-webkit-scrollbar-track {
    background: rgba(15, 23, 42, 0.6);
}
::-webkit-scrollbar-thumb {
    background: rgba(56, 189, 248, 0.25);
    border-radius: 9999px;
}
::-webkit-scrollbar-thumb:hover {
    background: rgba(56, 189, 248, 0.5);
}
</style>
