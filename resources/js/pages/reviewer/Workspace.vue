<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { AlertTriangle, FileSpreadsheet, FileText, Layers, Loader2, Play, Sparkles } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import WorkspaceHeader from '@/components/reviewer/workspace/WorkspaceHeader.vue';
import WorkspaceFindingTable, {
    type LogicalFindingGroup,
} from '@/components/reviewer/workspace/WorkspaceFindingTable.vue';
import WorkspacePubCheckPanel, {
    type PubCheckData,
} from '@/components/reviewer/workspace/WorkspacePubCheckPanel.vue';
import WorkspaceFindingDetailModal from '@/components/reviewer/workspace/WorkspaceFindingDetailModal.vue';
import WorkspaceToolbar from '@/components/reviewer/workspace/WorkspaceToolbar.vue';
import WorkspacePdfViewer from '@/components/reviewer/workspace/WorkspacePdfViewer.vue';
import WorkspaceFinalizeModal from '@/components/reviewer/workspace/WorkspaceFinalizeModal.vue';
import ReviewerInspectionScanningModal from '@/components/reviewer/dokumen-detail/ReviewerInspectionScanningModal.vue';
import { useWorkspacePdf } from '@/components/reviewer/workspace/useWorkspacePdf';
import type {
    FindingOccurrence,
    TemuanPemeriksaan,
    AvailableVersion,
    RuleCategory,
    PageFindingEntry,
} from '@/types/workspace';

export type {
    FindingOccurrence,
    TemuanPemeriksaan,
    AvailableVersion,
    RuleCategory,
    PageFindingEntry,
};

const props = defineProps<{
    document: {
        id: number;
        docCode: string;
        judul: string;
        versi: string;
        path_file: string;
        status: string;
        preview_url?: string;
        download_url?: string;
        jumlah_halaman?: number;
        preprocessing_status?: 'pending' | 'processing' | 'ready' | 'failed' | 'cancelled' | string;
        preprocessing_progress?: number;
        preprocessing_stage?: string | null;
        preprocessing_error?: string | null;
        preprocessing_started_at?: string | null;
        preprocessing_completed_at?: string | null;
        can_inspect?: boolean;
    };
    categories: RuleCategory[];
    available_versions?: AvailableVersion[];
    inspectionStatus?: string;
    aiUnavailableCount?: number;
    aiStatus?: {
        text_available?: boolean;
        all_exhausted?: boolean;
        unavailable_rules_count?: number;
        message?: string;
    };
    aiConfig?: {
        provider: string;
        model: string;
    };
    preprocessing_status?: string;
    preprocessing_progress?: number;
    preprocessing_stage?: string | null;
    preprocessing_error?: string | null;
    can_inspect?: boolean;
    activeInspection?: {
        inspection_id: number;
        document_id: number;
        document_version_id: number;
        status: string;
        progress: number;
        current_stage: string | null;
        pages_processed: number;
        total_pages: number;
        findings_count?: number | null;
        cancel_requested: boolean;
        error_message?: string | null;
        is_active: boolean;
    } | null;
    pubcheckData?: PubCheckData | null;
}>();

const pubcheckData = computed(() => props.pubcheckData);
const docId = computed(() => props.document.id);
const docTitle = computed(() => props.document.judul);
const docCode = computed(() => props.document.docCode);
const docVersion = computed(() => props.document.versi);

const sanitizeCats = (cats: RuleCategory[]) =>
    (cats || []).map((cat, idx) => ({
        ...cat,
        id: cat.id && cat.id !== 'Subba' ? cat.id : `cat-${idx}-${cat.name.replace(/[^a-zA-Z0-9]/g, '-').toLowerCase()}`,
        isOpen: cat.isOpen !== undefined ? cat.isOpen : true,
    }));

const categories = ref<RuleCategory[]>(sanitizeCats(props.categories));
watch(() => props.categories, (newCats) => {
    if (!newCats) return;
    const openStates = new Map(categories.value.map((c) => [c.id, c.isOpen]));
    categories.value = sanitizeCats(newCats).map((cat) => ({
        ...cat,
        isOpen: openStates.has(cat.id) ? (openStates.get(cat.id) ?? true) : true,
    }));
}, { deep: true });

const selectedItem = ref<TemuanPemeriksaan | null>(null);
const activeFinding = ref<FindingOccurrence | null>(null);
const activePopoverFindingId = ref<string | number | null>(null);
const showDetailModal = ref(false);
const showAdditionalAiModal = ref(false);
const additionalCriteriaText = ref('');
const additionalTargetPages = ref('');
const isSubmittingAdditionalAi = ref(false);
const additionalAiError = ref('');
const additionalAiSuccess = ref('');

const previewUrl = computed(() => {
    return (
        props.document.preview_url ||
        `/reviewer/dokumen/${docId.value}/versi/${docVersion.value.replace('v', '')}/preview`
    );
});

// Tab for mobile/tablet responsive layout (< lg)
const mobileActiveTab = ref<'table' | 'pdf'>('table');

// Mode tampilan: 'pubcheck' (Sama persis dengan pub-check3) atau 'katalog' (167 Aturan Lama)
const activeViewMode = ref<'pubcheck' | 'katalog'>('pubcheck');

const handlePubCheckSelectPage = (page: number, bbox?: any, pubItem?: any) => {
    if (page && page > 0) {
        if (!isPdfVisible.value) {
            openPdf();
        }
        showOverlays.value = true;
        jumpToPage(page);

        const pageEntries = findingsByPage.value[page] || [];
        const matched = pageEntries.find((e) => {
            if (!pubItem) return false;
            const evId = e.finding?.evidenceData?.id;
            if (evId && pubItem.id && evId === pubItem.id && (!bbox || JSON.stringify(e.finding?.evidenceData?.bbox) === JSON.stringify(bbox))) return true;
            if (bbox && JSON.stringify(e.finding?.evidenceData?.bbox) === JSON.stringify(bbox)) return true;
            if (pubItem.description && e.finding?.temuanSistem === pubItem.description) return true;
            if (pubItem.matched_text && e.finding?.evidenceData?.matched_text === pubItem.matched_text) return true;
            return false;
        }) || pageEntries.find((e) => {
            if (!pubItem) return false;
            const evId = e.finding?.evidenceData?.id;
            return Boolean(evId && pubItem.id && evId === pubItem.id);
        }) || (bbox ? pageEntries.find((e) => JSON.stringify(e.finding?.evidenceData?.bbox) === JSON.stringify(bbox)) : undefined);

        if (matched) {
            selectedItem.value = matched.rule;
            activeFinding.value = matched.finding;
            activePopoverFindingId.value = matched.finding.id;
        }
        if (typeof window !== 'undefined' && window.innerWidth < 768) {
            mobileActiveTab.value = 'pdf';
        }
    }
};

// Extract all valid pages for a finding group
const extractPagesForFinding = (item: TemuanPemeriksaan): number[] => {
    const pageSet = new Set<number>();

    // 1. Child findings
    if (item.findings && item.findings.length > 0) {
        item.findings.forEach((f) => {
            if (f.halaman && typeof f.halaman === 'number' && f.halaman > 0) {
                pageSet.add(f.halaman);
            }
        });
    }

    // 2. Rule item direct page
    if (item.halaman && typeof item.halaman === 'number' && item.halaman > 0) {
        pageSet.add(item.halaman);
    }

    // 3. Evidence data structures
    const ev = item.evidenceData;
    if (ev && typeof ev === 'object') {
        if (typeof ev.page === 'number' && ev.page > 0) pageSet.add(ev.page);
        if (typeof ev.halaman === 'number' && ev.halaman > 0) pageSet.add(ev.halaman);
        if (typeof ev.katalog_page === 'number' && ev.katalog_page > 0) pageSet.add(ev.katalog_page);
        if (Array.isArray(ev.pages)) {
            ev.pages.forEach((p: any) => { if (typeof p === 'number' && p > 0) pageSet.add(p); });
        }
        if (Array.isArray(ev.kata_pengantar_pages)) {
            ev.kata_pengantar_pages.forEach((p: any) => { if (typeof p === 'number' && p > 0) pageSet.add(p); });
        }
        if (Array.isArray(ev.daftar_isi_pages)) {
            ev.daftar_isi_pages.forEach((p: any) => { if (typeof p === 'number' && p > 0) pageSet.add(p); });
        }
    }

    const isDocWide = ev && typeof ev === 'object' && ev.scope === 'document_wide';
    if (!isDocWide && item.temuanSistem) {
        const matches = item.temuanSistem.matchAll(/(?:Hal(?:aman)?\.?\s*|hal\s*)(\d+)/gi);
        for (const m of matches) {
            const p = parseInt(m[1], 10);
            if (p > 0 && p <= (props.document.jumlah_halaman || 500)) {
                pageSet.add(p);
            }
        }
    }

    const sorted = Array.from(pageSet).sort((a, b) => a - b);
    return sorted;
};

// All findings across all categories (for comprehensive review table matching Gambar 2)
const allFindings = computed<LogicalFindingGroup[]>(() => {
    const list: LogicalFindingGroup[] = [];

    categories.value.forEach((cat) => {
        cat.items.forEach((item) => {
            const pages = extractPagesForFinding(item);
            const primaryPage = pages.length > 0 ? pages[0] : null;
            const primaryFinding =
                item.findings?.find((f) => f.status === 'Tidak Sesuai' || f.status === 'Verifikasi') ||
                item.findings?.[0];

            list.push({
                id: item.id,
                ruleCode: item.ruleCode,
                title: item.title,
                category: item.category,
                status: item.status,
                ketentuanStandard: item.ketentuanStandard,
                temuanSistem: item.temuanSistem,
                catatanAI: item.catatanAI,
                catatanPetugas: item.catatanPetugas,
                pages,
                primaryPage,
                ruleItem: item,
                primaryFinding,
                findings: item.findings || [],
                isDocumentWide: pages.length === 0,
            });
        });
    });

    return list;
});

// Section 5: Filter to get actionable findings requiring attention & prioritize:
// Prioritas: 'Tidak Sesuai' (urutan pertama), dilanjutkan 'Verifikasi', lalu 'Belum Dievaluasi'
const actionableFindings = computed<LogicalFindingGroup[]>(() => {
    const list = allFindings.value.filter((item) => {
        const isNonaktif =
            item.status === 'Tidak Berlaku' ||
            (item.status as string) === 'Nonaktif' ||
            Boolean(item.temuanSistem?.includes('[NONAKTIF]'));

        return (
            !isNonaktif &&
            (item.status === 'Tidak Sesuai' ||
                item.status === 'Verifikasi' ||
                item.status === 'Belum Dievaluasi')
        );
    });

    const getPriority = (status: string) => {
        if (status === 'Tidak Sesuai') return 1;
        if (status === 'Verifikasi') return 2;
        if (status === 'Belum Dievaluasi') return 3;
        return 99;
    };

    return list.sort((a, b) => {
        const pA = getPriority(a.status);
        const pB = getPriority(b.status);
        if (pA !== pB) return pA - pB;
        return a.ruleCode.localeCompare(b.ruleCode, undefined, { numeric: true });
    });
});

// Set initial selection predictably based on first actionable finding (Section 7)
if (actionableFindings.value.length > 0) {
    selectedItem.value = actionableFindings.value[0].ruleItem;
    activeFinding.value = actionableFindings.value[0].primaryFinding || null;
} else if (categories.value[0]?.items[0]) {
    selectedItem.value = categories.value[0].items[0];
}

const findingsByPage = computed(() => {
    const map: Record<number, PageFindingEntry[]> = {};
    const seenKeysByPage: Record<number, Set<string>> = {};

    const addEntry = (pg: number, entry: PageFindingEntry, dedupKey?: string) => {
        if (!pg || pg <= 0) return;
        if (!map[pg]) {
            map[pg] = [];
            seenKeysByPage[pg] = new Set();
        }
        if (dedupKey && seenKeysByPage[pg].has(dedupKey)) return;
        if (dedupKey) seenKeysByPage[pg].add(dedupKey);
        map[pg].push(entry);
    };

    categories.value.forEach((cat) => {
        cat.items.forEach((ruleItem) => {
            if (ruleItem.findings && ruleItem.findings.length > 0) {
                ruleItem.findings.forEach((f) => {
                    if (f.halaman && f.status !== 'Sesuai' && f.status !== 'Belum Dievaluasi' && f.status !== 'Tidak Berlaku') {
                        const bbKey = f.evidenceData?.bbox ? JSON.stringify(f.evidenceData.bbox) : `${f.id}`;
                        addEntry(f.halaman, { rule: ruleItem, finding: f }, bbKey);
                    }
                });
            } else if (
                ruleItem.halaman &&
                ruleItem.status !== 'Sesuai' &&
                ruleItem.status !== 'Belum Dievaluasi' &&
                ruleItem.status !== 'Tidak Berlaku'
            ) {
                const bbKey = ruleItem.evidenceData?.bbox ? JSON.stringify(ruleItem.evidenceData.bbox) : `rule-${ruleItem.id}`;
                addEntry(
                    ruleItem.halaman,
                    {
                        rule: ruleItem,
                        finding: {
                            id: ruleItem.id,
                            ruleCode: ruleItem.ruleCode,
                            halaman: ruleItem.halaman,
                            status: ruleItem.status,
                            temuanSistem: ruleItem.temuanSistem,
                            catatanAI: ruleItem.catatanAI,
                            evidenceType: ruleItem.evidenceType,
                            evidenceData: ruleItem.evidenceData,
                        },
                    },
                    bbKey,
                );
            }
        });
    });

    // Pastikan seluruh temuan PubCheck & kemunculan halamannya (occurrences) ikut terindeks sebagai bounding box PDF
    const pcFindings = pubcheckData.value?.findings || [];
    pcFindings.forEach((pf: any, idx: number) => {
        const baseRuleCode = String(pf.rule_code || pf.rule_id || 'PUP').replace(/^PUP-/i, '');
        const sev = String(pf.severity || 'minor').toLowerCase();
        const mappedStatus = sev === 'minor' ? 'Verifikasi' : 'Tidak Sesuai';
        const occList = Array.isArray(pf.occurrences) && pf.occurrences.length > 0
            ? pf.occurrences
            : [{
                page_pdf: pf.page_pdf,
                page_book: pf.page_book,
                bbox: pf.bbox,
                page_width: pf.page_width,
                page_height: pf.page_height,
                matched_text: pf.matched_text,
                description: pf.description,
            }];

        occList.forEach((occ: any, oIdx: number) => {
            const pg = Number(occ.page_pdf || pf.page_pdf || 0);
            const bb = occ.bbox || pf.bbox;
            if (!pg || !bb) return;
            const bbKey = JSON.stringify(bb);
            const syntheticRule: any = {
                id: `pc-rule-${pf.id || idx}`,
                ruleCode: baseRuleCode,
                title: pf.title || 'Temuan Publikasi',
                category: pf.category || 'Umum',
                status: mappedStatus,
                ketentuanStandard: pf.recommendation || pf.suggestion || 'Pedoman Pembuatan Publikasi BPS 2023',
                temuanSistem: occ.description || pf.description || '',
                catatanAI: pf.recommendation || pf.suggestion || '',
                evidenceType: 'deterministik',
                evidenceData: null,
            };
            const syntheticFinding: any = {
                id: `pc-${pf.id || idx}-${oIdx}`,
                ruleCode: baseRuleCode,
                halaman: pg,
                status: mappedStatus,
                temuanSistem: occ.description || pf.description || '',
                catatanAI: pf.recommendation || pf.suggestion || '',
                evidenceType: 'deterministik',
                evidenceData: {
                    id: pf.id,
                    bbox: bb,
                    page_width: occ.page_width || pf.page_width || 419.53,
                    page_height: occ.page_height || pf.page_height || 595.28,
                    matched_text: occ.matched_text || pf.matched_text || '',
                },
            };
            addEntry(pg, { rule: syntheticRule, finding: syntheticFinding }, bbKey);
        });
    });

    return map;
});

const initialTotalPages = computed(() => props.document.jumlah_halaman || 1);

const {
    pdfDoc,
    isLoadingPdf,
    pdfLoadError,
    totalPages,
    currentPage,
    zoomLevel,
    showAllPages,
    showOverlays,
    pagesToDisplay,
    pageWidth,
    pageHeight,
    virtualTopSpacer,
    virtualBottomSpacer,
    renderedPages,
    activeOverlayPages,
    scrollContainerRef,
    setCanvasRef,
    setPageContainerRef,
    setScrollContainerRef,
    renderPage,
    loadPdf,
    jumpToPage,
    zoomToEvidence,
    fitToPage,
    handleZoomIn,
    handleZoomOut,
    prevPage,
    nextPage,
    handleScroll,
    getSentenceForFinding,
    isWholePageFinding,
    setImmediateOverlayPage,
    calculateFitZoom,
} = useWorkspacePdf({
    previewUrl,
    initialTotalPages,
    categories,
    activeFinding,
    selectedItem,
    findingsByPage,
});

// Set initial page from first actionable finding with a valid page
if (actionableFindings.value.length > 0) {
    const firstWithPage = actionableFindings.value.find((g) => g.primaryPage !== null && g.primaryPage > 0);
    if (firstWithPage && firstWithPage.primaryPage) {
        currentPage.value = firstWithPage.primaryPage;
    }
}

// PDF Visibility & Split Pane Control (Toggle tampil/hilang PDF preview)
const isPdfVisible = ref(true);

const closePdf = () => {
    isPdfVisible.value = false;
    mobileActiveTab.value = 'table';
};

const openPdf = () => {
    isPdfVisible.value = true;
    mobileActiveTab.value = 'pdf';
    nextTick(() => {
        zoomLevel.value = calculateFitZoom();
        fitToPage();
    });
};

// Interaction Handlers (Section 8: Hubungan interaksi tabel dan PDF)
const handleSelectFindingGroup = (group: LogicalFindingGroup) => {
    selectedItem.value = group.ruleItem;
    activeFinding.value = group.primaryFinding || null;
    activePopoverFindingId.value = null;

    // Navigasi lokasi HANYA jika temuan memiliki halaman valid (bukan dokumen utuh)
    if (group.primaryPage !== null && group.primaryPage > 0) {
        if (!isPdfVisible.value) {
            openPdf();
        }
        currentPage.value = group.primaryPage;
        jumpToPage(group.primaryPage);
    }
};

const handleSelectPage = (group: LogicalFindingGroup, page: number) => {
    if (!page || page < 1) return;
    if (!isPdfVisible.value) {
        openPdf();
    }
    selectedItem.value = group.ruleItem;
    const matchingFinding = group.findings.find((f) => f.halaman === page);
    activeFinding.value = matchingFinding || group.primaryFinding || null;
    activePopoverFindingId.value = null;
    currentPage.value = page;
    jumpToPage(page);
};

const handleOpenDetail = (group: LogicalFindingGroup) => {
    selectedItem.value = group.ruleItem;
    activeFinding.value = group.primaryFinding || null;
    showDetailModal.value = true;
};

const selectRuleAndFinding = (rule: TemuanPemeriksaan, finding: FindingOccurrence) => {
    selectedItem.value = rule;
    activeFinding.value = finding;
    if (finding.halaman && finding.halaman > 0) {
        if (!isPdfVisible.value) {
            openPdf();
        }
        currentPage.value = finding.halaman;
        jumpToPage(finding.halaman);
    }
};

const toggleFindingPopover = (rule: TemuanPemeriksaan, finding: FindingOccurrence) => {
    selectedItem.value = rule;
    activeFinding.value = finding;
    if (activePopoverFindingId.value === finding.id) {
        activePopoverFindingId.value = null;
    } else {
        activePopoverFindingId.value = finding.id;
    }
    if (finding.halaman && finding.halaman > 0) {
        currentPage.value = finding.halaman;
        jumpToPage(finding.halaman);
    }
};

// Global statistics for header (Section 2 & 5: retain all metrics intact)
const totalItemsCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.length, 0));
const sesuaiCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.filter((i) => i.status === 'Sesuai').length, 0));
const tidakSesuaiCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.filter((i) => i.status === 'Tidak Sesuai').length, 0));
const verifikasiCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.filter((i) => i.status === 'Verifikasi').length, 0));
const belumDievaluasiCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.filter((i) => i.status === 'Belum Dievaluasi').length, 0));
const tidakBerlakuCount = computed(() => categories.value.reduce((acc, cat) => acc + cat.items.filter((i) => i.status === 'Tidak Berlaku' || i.status === 'Belum Dievaluasi').length, 0));

const decidableCount = computed(() => sesuaiCount.value + tidakSesuaiCount.value);
const observedCompliantRate = computed(() => {
    return decidableCount.value > 0 ? Math.round((sesuaiCount.value / decidableCount.value) * 100) : 0;
});
const complianceScore = observedCompliantRate;

const isValidEvaluation = computed(() => {
    return (
        totalItemsCount.value > 0 &&
        (props.inspectionStatus === 'COMPLETE' || props.inspectionStatus === 'PARTIAL') &&
        inspectionStatusState.value !== 'failed' &&
        inspectionStatusState.value !== 'processing'
    );
});

const canFinalize = computed(() => {
    return (
        isValidEvaluation.value &&
        !isAiAnalyzing.value &&
        inspectionStatusState.value !== 'failed' &&
        inspectionStatusState.value !== 'cancelled'
    );
});

const finalizeDisabledReason = computed(() => {
    if (isAiAnalyzing.value || inspectionStatusState.value === 'processing') {
        return 'Pemeriksaan sedang berlangsung. Harap tunggu hingga selesai.';
    }
    if (inspectionStatusState.value === 'failed' || props.inspectionStatus === 'FAILED') {
        return 'Pemeriksaan terakhir gagal. Jalankan ulang analisis AI sebelum melakukan finalisasi.';
    }
    if (inspectionStatusState.value === 'cancelled' || props.inspectionStatus === 'CANCELLED') {
        return 'Pemeriksaan dibatalkan. Jalankan analisis AI untuk memeriksa naskah.';
    }
    if (totalItemsCount.value === 0 || !isValidEvaluation.value) {
        return 'Belum ada hasil pemeriksaan yang valid. Klik Mulai Analisis AI terlebih dahulu.';
    }
    return '';
});

// Version Switching
const availableVersions = computed(() => props.available_versions || []);
const hasMultipleVersions = computed(() => availableVersions.value.length >= 2);
const currentVersionNumber = computed(() => {
    return parseInt(props.document.versi.replace(/\D/g, '')) || 1;
});

const switchVersion = (newVersion: number | string) => {
    const targetVer = Number(newVersion);
    const targetData = availableVersions.value.find((v) => v.versi === targetVer);
    if (targetData) {
        router.visit(targetData.workspace_url);
    }
};

// AI inspection - Background execution & Live polling
const isAiAnalyzing = ref(false);
const backendCompleted = ref(false);
const inspectionProgress = ref(0);
const inspectionStage = ref('');
const inspectionStatusState = ref('queued');
const inspectionPagesProcessed = ref(0);
const inspectionErrorMessage = ref('');
const activeInspectionId = ref<number | null>(null);
let pollTimer: any = null;

// Preprocessing status tracking
const preprocessingStatus = computed(() => props.document.preprocessing_status || props.preprocessing_status || 'ready');
const preprocessingProgress = computed(() => props.document.preprocessing_progress ?? props.preprocessing_progress ?? 0);
const preprocessingStage = computed(() => props.document.preprocessing_stage ?? props.preprocessing_stage ?? null);
const preprocessingError = computed(() => props.document.preprocessing_error ?? props.preprocessing_error ?? null);
const canInspect = computed(() => props.document.can_inspect ?? props.can_inspect ?? (preprocessingStatus.value === 'ready'));

let preprocessingPollTimer: any = null;

const stopPreprocessingPolling = () => {
    if (preprocessingPollTimer) {
        clearInterval(preprocessingPollTimer);
        preprocessingPollTimer = null;
    }
};

const checkPreprocessingState = () => {
    const status = preprocessingStatus.value;
    if (status === 'pending' || status === 'processing') {
        if (!preprocessingPollTimer) {
            preprocessingPollTimer = setInterval(() => {
                router.reload({
                    only: ['document', 'available_versions', 'preprocessing_status', 'preprocessing_progress', 'preprocessing_stage', 'preprocessing_error', 'can_inspect'],
                    onSuccess: () => {
                        const updatedStatus = preprocessingStatus.value;
                        if (updatedStatus && updatedStatus !== 'pending' && updatedStatus !== 'processing') {
                            stopPreprocessingPolling();
                        }
                    },
                });
            }, 2500);
        }
    } else {
        stopPreprocessingPolling();
    }
};

watch(preprocessingStatus, () => {
    checkPreprocessingState();
});

const getCsrfToken = (): string => {
    const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    if (meta?.content) {
        return meta.content;
    }
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    if (match) {
        return decodeURIComponent(match[1]);
    }
    return '';
};

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const pollInspectionStatus = async () => {
    try {
        const verNum = docVersion.value.replace('v', '');
        const url = activeInspectionId.value
            ? `/reviewer/inspection/${activeInspectionId.value}/status`
            : `/reviewer/dokumen/${docId.value}/versi/${verNum}/inspection-status`;

        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        if (!res.ok) return;

        const data = await res.json();
        if (!data || data.status === 'none') return;

        if (data.inspection_id) {
            activeInspectionId.value = data.inspection_id;
        }
        inspectionProgress.value = data.progress ?? 0;
        inspectionStage.value = data.current_stage ?? '';
        inspectionStatusState.value = data.status ?? 'processing';
        inspectionPagesProcessed.value = data.pages_processed ?? 0;
        inspectionErrorMessage.value = data.error_message ?? '';

        if (data.status === 'completed' || data.status === 'partial') {
            stopPolling();
            backendCompleted.value = true;
        } else if (data.status === 'failed') {
            stopPolling();
            isAiAnalyzing.value = false;
        }
    } catch (err) {
        console.warn('Gagal melakukan polling status pemeriksaan:', err);
    }
};

const startPolling = () => {
    stopPolling();
    pollTimer = setInterval(pollInspectionStatus, 2000);
};

const runAiInspection = async () => {
    const verNum = docVersion.value.replace('v', '');
    isAiAnalyzing.value = true;
    inspectionProgress.value = 0;
    inspectionPagesProcessed.value = 0;
    inspectionStage.value = 'Mempersiapkan pemeriksaan publikasi...';
    inspectionStatusState.value = 'queued';

    try {
        const res = await fetch(`/reviewer/dokumen/${docId.value}/versi/${verNum}/ai-inspect`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({}),
        });

        const data = await res.json();
        if (!res.ok) {
            isAiAnalyzing.value = false;
            if (res.status === 422) {
                checkPreprocessingState();
            }
            return;
        }

        if (data?.inspection_id) {
            activeInspectionId.value = data.inspection_id;
            inspectionProgress.value = data.progress ?? 0;
            inspectionPagesProcessed.value = data.pages_processed ?? 0;
            inspectionStage.value = data.current_stage ?? 'Menunggu worker memproses pemeriksaan';
            inspectionStatusState.value = data.status ?? 'queued';
        }
        startPolling();
    } catch (err: any) {
        console.error('Gagal memulai pemeriksaan AI:', err);
        isAiAnalyzing.value = false;
    }
};

const handleRunAdditionalAi = async () => {
    if (!additionalCriteriaText.value.trim()) return;

    isSubmittingAdditionalAi.value = true;
    additionalAiError.value = '';
    additionalAiSuccess.value = '';

    try {
        const verNum = docVersion.value.replace('v', '');
        let targetPages: number[] | null = null;
        if (additionalTargetPages.value.trim()) {
            targetPages = additionalTargetPages.value
                .split(',')
                .map((p) => parseInt(p.trim(), 10))
                .filter((p) => !isNaN(p) && p > 0);
        }

        const res = await fetch(`/reviewer/dokumen/${docId.value}/versi/${verNum}/additional-ai-inspect`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                criteria: additionalCriteriaText.value.trim(),
                target_pages: targetPages,
            }),
        });

        const data = await res.json();
        if (data.success) {
            additionalAiSuccess.value = data.message || 'Pemeriksaan tambahan AI berhasil dijalankan.';
            setTimeout(() => {
                showAdditionalAiModal.value = false;
                router.reload();
            }, 800);
        } else {
            additionalAiError.value = data.message || 'Gagal mengevaluasi kriteria tambahan AI.';
        }
    } catch (err: any) {
        additionalAiError.value = err.message || 'Terjadi kesalahan jaringan saat menjalankan AI.';
    } finally {
        isSubmittingAdditionalAi.value = false;
    }
};

const handleCancelInspection = async () => {
    const verNum = docVersion.value.replace('v', '');
    try {
        const url = activeInspectionId.value
            ? `/reviewer/inspection/${activeInspectionId.value}/cancel`
            : `/reviewer/dokumen/${docId.value}/versi/${verNum}/inspection-cancel`;

        stopPolling();
        inspectionStatusState.value = 'cancelled';
        inspectionStage.value = 'Pemeriksaan dibatalkan';
        isAiAnalyzing.value = false;

        await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
    } catch (e) {
        console.warn('Gagal membatalkan pemeriksaan:', e);
    }
};

const handleModalCompleted = () => {
    isAiAnalyzing.value = false;
    backendCompleted.value = false;
    router.reload({
        only: ['pubcheckData', 'categories', 'inspectionStatus', 'aiUnavailableCount', 'aiStatus', 'available_versions'],
    });
};

const handleModalDismiss = () => {
    isAiAnalyzing.value = false;
};

// Reviewer status decision updates
const updateItemStatus = (newStatus: 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi') => {
    if (activeFinding.value && selectedItem.value) {
        activeFinding.value.status = newStatus;
        activeFinding.value.isVerified = true;

        if (selectedItem.value.findings && selectedItem.value.findings.length > 0) {
            const hasProblem = selectedItem.value.findings.some(
                (f) => f.status === 'Tidak Sesuai' || f.status === 'Verifikasi',
            );
            if (!hasProblem) {
                selectedItem.value.status = 'Sesuai';
            } else if (selectedItem.value.findings.some((f) => f.status === 'Tidak Sesuai')) {
                selectedItem.value.status = 'Tidak Sesuai';
            } else {
                selectedItem.value.status = 'Verifikasi';
            }
        } else {
            selectedItem.value.status = newStatus;
        }
    } else if (selectedItem.value) {
        selectedItem.value.status = newStatus;
        selectedItem.value.isVerified = true;
    }
};

// Manual notes
const showNoteModal = ref(false);
const manualNoteText = ref('');

const openNoteModal = () => {
    manualNoteText.value = activeFinding.value?.catatanPetugas || selectedItem.value?.catatanPetugas || '';
    showNoteModal.value = true;
};

const saveManualNote = () => {
    if (activeFinding.value) {
        activeFinding.value.catatanPetugas = manualNoteText.value;
    }
    if (selectedItem.value) {
        selectedItem.value.catatanPetugas = manualNoteText.value;
    }
    showNoteModal.value = false;
};

// Finalization modal
const showFinalizeModal = ref(false);
const finalNotes = ref('');
const isSubmittingFinal = ref(false);
const hasIssues = computed(() => tidakSesuaiCount.value > 0 || verifikasiCount.value > 0);
const finalStatus = computed<'Selesai' | 'Perlu Perbaikan'>(() => {
    return hasIssues.value ? 'Perlu Perbaikan' : 'Selesai';
});

const handleSaveFinalization = (data?: { confirmPartial?: boolean }) => {
    if (!canFinalize.value) {
        return;
    }
    isSubmittingFinal.value = true;
    router.post(
        `/reviewer/dokumen/${docId.value}/versi/${docVersion.value.replace('v', '')}/pemeriksaan`,
        {
            status: finalStatus.value === 'Selesai' ? 'selesai' : 'perlu_perbaikan',
            notes: finalNotes.value,
            confirm_partial: data?.confirmPartial || false,
        },
        {
            preserveScroll: true,
            onError: () => {
                isSubmittingFinal.value = false;
            },
            onSuccess: () => {
                isSubmittingFinal.value = false;
                showFinalizeModal.value = false;
            },
            onFinish: () => {
                isSubmittingFinal.value = false;
            },
        },
    );
};

// Resizable Split Pane state (Pengaturan lebar tabel yang bisa digeser seperti devtools)
const tableWidthPercent = ref(56);
const isDraggingSplitter = ref(false);
const workspaceBodyRef = ref<HTMLElement | null>(null);
const isDesktopOrTablet = ref(true);

const updateWindowWidth = () => {
    if (typeof window !== 'undefined') {
        isDesktopOrTablet.value = window.innerWidth >= 768;
    }
};

const leftPanelStyle = computed(() => {
    if (!isPdfVisible.value) {
        return { width: '100%' };
    }
    return isDesktopOrTablet.value ? { width: `${tableWidthPercent.value}%` } : {};
});

const onDragging = (e: MouseEvent | TouchEvent) => {
    if (!isDraggingSplitter.value || !workspaceBodyRef.value) return;
    const clientX = 'touches' in e ? e.touches[0].clientX : e.clientX;
    const rect = workspaceBodyRef.value.getBoundingClientRect();
    const widthPx = clientX - rect.left;
    const totalPx = rect.width;
    if (totalPx <= 0) return;
    const percent = (widthPx / totalPx) * 100;
    // Rentang lebar tabel: minimum 25% hingga maksimum 82%
    tableWidthPercent.value = Math.max(25, Math.min(82, Math.round(percent * 10) / 10));
};

const stopDragging = () => {
    if (!isDraggingSplitter.value) return;
    isDraggingSplitter.value = false;
    if (typeof window !== 'undefined') {
        window.removeEventListener('mousemove', onDragging);
        window.removeEventListener('mouseup', stopDragging);
        window.removeEventListener('touchmove', onDragging);
        window.removeEventListener('touchend', stopDragging);
        document.body.style.cursor = '';
        document.body.style.userSelect = '';
    }
    // Sesuaikan zoom PDF otomatis dengan ukuran area baru
    nextTick(() => {
        zoomLevel.value = calculateFitZoom();
        fitToPage();
    });
};

const startDragging = (e: MouseEvent | TouchEvent) => {
    e.preventDefault();
    isDraggingSplitter.value = true;
    if (typeof window !== 'undefined') {
        window.addEventListener('mousemove', onDragging);
        window.addEventListener('mouseup', stopDragging);
        window.addEventListener('touchmove', onDragging);
        window.addEventListener('touchend', stopDragging);
        document.body.style.cursor = 'col-resize';
        document.body.style.userSelect = 'none';
    }
};

const resetSplitter = () => {
    tableWidthPercent.value = 56;
    nextTick(() => {
        zoomLevel.value = calculateFitZoom();
        fitToPage();
    });
};

onMounted(() => {
    if (typeof window !== 'undefined') {
        updateWindowWidth();
        window.addEventListener('resize', updateWindowWidth);
        nextTick(() => {
            if (scrollContainerRef.value) {
                zoomLevel.value = calculateFitZoom();
            }
        });
        loadPdf();
        checkPreprocessingState();

        if (props.activeInspection) {
            if (
                props.activeInspection.is_active &&
                props.activeInspection.status !== 'cancelled' &&
                !props.activeInspection.cancel_requested
            ) {
                activeInspectionId.value = props.activeInspection.inspection_id;
                inspectionProgress.value = props.activeInspection.progress ?? 0;
                inspectionStage.value = props.activeInspection.current_stage ?? '';
                inspectionStatusState.value = props.activeInspection.status ?? 'processing';
                inspectionPagesProcessed.value = props.activeInspection.pages_processed ?? 0;
                isAiAnalyzing.value = true;
                startPolling();
            } else if (props.activeInspection.status === 'failed') {
                activeInspectionId.value = props.activeInspection.inspection_id;
                inspectionProgress.value = props.activeInspection.progress ?? 0;
                inspectionStage.value = props.activeInspection.current_stage ?? 'Pemeriksaan gagal';
                inspectionStatusState.value = 'failed';
                inspectionErrorMessage.value = props.activeInspection.error_message ?? 'Pemeriksaan gagal dieksekusi.';
            } else if (props.activeInspection.status === 'cancelled') {
                activeInspectionId.value = props.activeInspection.inspection_id;
                inspectionStatusState.value = 'cancelled';
                inspectionStage.value = 'Pemeriksaan dibatalkan';
            }
        }
    }
});

onUnmounted(() => {
    stopPolling();
    stopPreprocessingPolling();
    if (typeof window !== 'undefined') {
        window.removeEventListener('resize', updateWindowWidth);
        window.removeEventListener('mousemove', onDragging);
        window.removeEventListener('mouseup', stopDragging);
        window.removeEventListener('touchmove', onDragging);
        window.removeEventListener('touchend', stopDragging);
    }
});
</script>

<template>
    <Head :title="`Workspace Pemeriksaan - ${docTitle}`" />

    <div
        class="bg-sidebar flex h-screen w-screen flex-col overflow-hidden font-sans text-neutral-900 antialiased"
    >
        <!-- 1. Top App Navbar Header (Section 2 & Gambar 2: Preserved Completely Intact) -->
        <WorkspaceHeader
            :doc-title="docTitle"
            :doc-code="docCode"
            :doc-version="docVersion"
            :doc-id="docId"
            :observed-compliant-rate="observedCompliantRate"
            :is-valid-evaluation="isValidEvaluation"
            :can-finalize="canFinalize"
            :finalize-disabled-reason="finalizeDisabledReason"
            :available-versions="availableVersions"
            :current-version-number="currentVersionNumber"
            :has-multiple-versions="hasMultipleVersions"
            :total-items-count="totalItemsCount"
            :sesuai-count="sesuaiCount"
            :tidak-sesuai-count="tidakSesuaiCount"
            :verifikasi-count="verifikasiCount"
            :aturan-nonaktif-count="tidakBerlakuCount"
            :belum-dievaluasi-count="belumDievaluasiCount"
            :is-ai-analyzing="isAiAnalyzing"
            :is-scanning="false"
            :has-issues="hasIssues"
            :inspection-status="inspectionStatus"
            :ai-unavailable-count="aiUnavailableCount"
            :ai-status="aiStatus"
            :preprocessing-status="preprocessingStatus"
            :preprocessing-progress="preprocessingProgress"
            :preprocessing-stage="preprocessingStage"
            :preprocessing-error="preprocessingError"
            :can-inspect="canInspect"
            :pubcheck-data="pubcheckData"
            @switch-version="switchVersion"
            @run-ai-inspection="runAiInspection"
            @open-additional-ai-modal="showAdditionalAiModal = true"
            @open-finalize-modal="showFinalizeModal = true"
            @openFinalizeModal="showFinalizeModal = true"
            @open-finalize="showFinalizeModal = true"
        />

        <!-- Alert Banner: AI Text Gemini Unavailable / Partial Status -->
        <div
            v-if="inspectionStatus === 'PARTIAL' || (aiUnavailableCount && aiUnavailableCount > 0)"
            class="z-10 flex shrink-0 items-center justify-between border-b border-amber-300 bg-amber-50 px-4 py-2 text-xs text-amber-900 shadow-2xs"
        >
            <div class="flex items-center gap-2.5">
                <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 animate-pulse" />
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span class="font-bold text-amber-950">AI Text: Gemini unavailable</span>
                    <span class="text-amber-800">• Quota: All Gemini keys exhausted</span>
                    <span class="text-amber-800">• <strong>AI-dependent rules: {{ aiUnavailableCount }} rules membutuhkan verifikasi</strong></span>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="rounded bg-amber-200/90 px-2 py-0.5 font-mono text-[10px] font-black text-amber-900 tracking-wide uppercase">
                    STATUS: PARTIAL
                </span>
            </div>
        </div>

        <!-- Mobile / Tablet Responsive Tab Switcher (< md) -->
        <div class="flex md:hidden items-center justify-center border-b border-neutral-200 bg-white px-3 py-1.5 gap-2 shrink-0">
            <button
                type="button"
                @click="mobileActiveTab = 'table'"
                :class="[
                    'flex items-center gap-1.5 px-3 py-1 rounded text-xs font-semibold transition-all cursor-pointer border',
                    mobileActiveTab === 'table'
                        ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                        : 'bg-neutral-50 text-neutral-600 border-neutral-200'
                ]"
            >
                <FileSpreadsheet class="h-3.5 w-3.5" />
                <span>Temuan ({{ pubcheckData?.findings?.length || 0 }})</span>
            </button>
            <button
                type="button"
                @click="openPdf"
                :class="[
                    'flex items-center gap-1.5 px-3 py-1 rounded text-xs font-semibold transition-all cursor-pointer border',
                    mobileActiveTab === 'pdf' && isPdfVisible
                        ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                        : 'bg-neutral-50 text-neutral-600 border-neutral-200'
                ]"
            >
                <FileText class="h-3.5 w-3.5" />
                <span>Lihat PDF (Hal {{ currentPage }})</span>
            </button>
        </div>

        <!-- Main Workspace Body: 2-Panel Side-by-Side Layout dengan Draggable Splitter Divider -->
        <div ref="workspaceBodyRef" class="relative flex flex-1 overflow-hidden select-text">
            <!-- Panel Kiri: Hasil Pemeriksaan PubCheck (9 Tahapan) Sesuai Proyek pub-check3 -->
            <div
                class="flex flex-col h-full overflow-hidden bg-neutral-100/60 shrink-0"
                :class="[
                    mobileActiveTab === 'table' || !isPdfVisible ? 'flex w-full' : 'hidden md:flex'
                ]"
                :style="leftPanelStyle"
            >
                <!-- Tampilan Utama: Hasil Pemeriksaan PubCheck (9 Tahapan, Persis Proyek pub-check3) -->
                <WorkspacePubCheckPanel
                    v-if="pubcheckData"
                    :pubcheck-data="pubcheckData"
                    :current-page="currentPage"
                    @select-page="handlePubCheckSelectPage"
                />

                <!-- Empty / Loading State jika data pubcheck belum selesai dievaluasi -->
                <div v-else class="flex flex-col items-center justify-center h-full p-8 text-center bg-white space-y-4">
                    <div class="h-14 w-14 rounded-2xl bg-blue-50 border border-blue-200 flex items-center justify-center text-[#02549a]">
                        <Sparkles class="h-7 w-7 animate-pulse" />
                    </div>
                    <div class="max-w-md space-y-1.5">
                        <h3 class="text-sm font-bold text-neutral-900">Pemeriksaan Dinamis Sesuai Naskah</h3>
                        <p class="text-xs text-neutral-500 leading-relaxed">
                            Pemeriksaan naskah dievaluasi secara lokal menggunakan mesin audit deterministik PyMuPDF mengikuti struktur aktual bab, tabel, grafik, dan Pedoman BPS 2023.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#02549a] text-white text-xs font-bold shadow-xs hover:bg-[#024075] transition flex items-center gap-2 cursor-pointer"
                        @click="runAiInspection"
                    >
                        <Play class="h-3.5 w-3.5 fill-white" />
                        <span>Jalankan Pemeriksaan Sekarang</span>
                    </button>
                </div>
            </div>

            <!-- Draggable Splitter Divider Bar (Muncul pada mode desktop / tablet >= md ketika PDF terlihat) -->
            <div
                v-if="isPdfVisible"
                @mousedown="startDragging"
                @touchstart="startDragging"
                @dblclick="resetSplitter"
                class="hidden md:flex w-2.5 shrink-0 items-center justify-center cursor-col-resize select-none bg-neutral-100 hover:bg-blue-50 active:bg-blue-100 border-x border-neutral-200/90 z-20 group transition-colors"
                :class="{ 'bg-blue-500! border-blue-600! shadow-xs ring-1 ring-blue-300': isDraggingSplitter }"
                title="Geser untuk mengatur lebar tabel / Klik dua kali untuk reset ukuran (56%)"
            >
                <!-- Grip handle indicator bar -->
                <div
                    class="h-10 w-1 rounded-full bg-neutral-400 group-hover:bg-blue-600 group-hover:h-14 transition-all"
                    :class="{ 'bg-white! h-16!': isDraggingSplitter }"
                />
            </div>

            <!-- Panel Kanan: Preview PDF Single-Page (Mengisi sisa ruang, dapat disembunyikan dengan tombol X) -->
            <div
                v-if="isPdfVisible"
                class="flex flex-col flex-1 min-w-0 h-full overflow-hidden bg-neutral-100/90"
                :class="[
                    mobileActiveTab === 'pdf' ? 'flex w-full' : 'hidden md:flex'
                ]"
            >
                <WorkspaceToolbar
                    :current-page="currentPage"
                    :total-pages="totalPages"
                    :zoom-level="zoomLevel"
                    :findings-by-page="findingsByPage"
                    :show-overlays="showOverlays"
                    :preview-url="previewUrl"
                    @prev-page="prevPage"
                    @next-page="nextPage"
                    @jump-to-page="jumpToPage"
                    @zoom-in="handleZoomIn"
                    @zoom-out="handleZoomOut"
                    @fit-to-page="fitToPage"
                    @toggle-show-overlays="showOverlays = !showOverlays"
                    @close="closePdf"
                />

                <WorkspacePdfViewer
                    :pdf-doc="pdfDoc"
                    :is-loading-pdf="isLoadingPdf"
                    :pdf-load-error="pdfLoadError"
                    :total-pages="totalPages"
                    :current-page="currentPage"
                    :zoom-level="zoomLevel"
                    :page-width="pageWidth"
                    :page-height="pageHeight"
                    :show-overlays="showOverlays"
                    :rendered-pages="renderedPages"
                    :findings-by-page="findingsByPage"
                    :selected-item="selectedItem"
                    :active-finding="activeFinding"
                    :active-popover-finding-id="activePopoverFindingId"
                    :get-sentence-for-finding="getSentenceForFinding"
                    :is-whole-page-finding="isWholePageFinding"
                    :preview-url="previewUrl"
                    @set-container-ref="setScrollContainerRef"
                    @set-page-container-ref="setPageContainerRef"
                    @set-canvas-ref="setCanvasRef"
                    @handle-scroll="handleScroll"
                    @select-rule-and-finding="selectRuleAndFinding"
                    @toggle-finding-popover="toggleFindingPopover"
                    @close-popover="activePopoverFindingId = null"
                />
            </div>
        </div>

        <!-- Detail Temuan Modal Dialog (Section 9 & Gambar 4: Replaces permanent 3rd panel) -->
        <WorkspaceFindingDetailModal
            :open="showDetailModal"
            :selected-item="selectedItem"
            :active-finding="activeFinding"
            :doc-id="docId"
            :doc-version="docVersion"
            @update:open="showDetailModal = $event"
            @select-finding="selectRuleAndFinding(selectedItem!, $event)"
            @update-status="updateItemStatus"
            @save-note="saveManualNote"
        />

        <!-- Dialog Pemeriksaan Tambahan AI (Di Luar Aturan Resmi) -->
        <Dialog v-model:open="showAdditionalAiModal">
            <DialogContent class="sm:max-w-lg bg-white text-neutral-900 border border-neutral-200">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-base font-bold text-neutral-900">
                        <Sparkles class="h-4 w-4 text-purple-600" />
                        <span>Pemeriksaan Tambahan Menggunakan AI</span>
                    </DialogTitle>
                    <DialogDescription class="text-xs text-neutral-500">
                        Masukkan kriteria pemeriksaan khusus di luar 167 aturan resmi BPS. Hasil pemeriksaan ini diberi label terpisah dan tidak memengaruhi skor kepatuhan resmi.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-3 py-2 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">
                            Kriteria Pemeriksaan Tambahan
                        </label>
                        <textarea
                            v-model="additionalCriteriaText"
                            rows="4"
                            class="w-full rounded-md border border-neutral-300 p-2 text-xs text-neutral-900 focus:border-purple-500 focus:outline-hidden"
                            placeholder="Contoh: Periksa konsistensi penyebutan nama Bupati/Wali Kota di seluruh dokumen, atau periksa apakah terdapat singkatan non-standar pada narasi bab..."
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">
                            Target Halaman (Opsional)
                        </label>
                        <input
                            v-model="additionalTargetPages"
                            type="text"
                            class="w-full rounded-md border border-neutral-300 p-2 text-xs text-neutral-900 focus:border-purple-500 focus:outline-hidden"
                            placeholder="Contoh: 1, 2, 5 (kosongkan untuk memeriksa seluruh naskah)"
                        />
                        <span class="text-[10px] text-neutral-400 mt-0.5 block">
                            Pisahkan nomor halaman dengan koma.
                        </span>
                    </div>

                    <div v-if="additionalAiSuccess" class="rounded-md bg-emerald-50 border border-emerald-200 p-2 text-emerald-800 text-xs">
                        {{ additionalAiSuccess }}
                    </div>

                    <div v-if="additionalAiError" class="rounded-md bg-rose-50 border border-rose-200 p-2 text-rose-800 text-xs">
                        {{ additionalAiError }}
                    </div>
                </div>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="outline" :disabled="isSubmittingAdditionalAi">Batal</Button>
                    </DialogClose>
                    <Button
                        @click="handleRunAdditionalAi"
                        :disabled="isSubmittingAdditionalAi || !additionalCriteriaText.trim()"
                        class="bg-purple-600 hover:bg-purple-700 text-white cursor-pointer"
                    >
                        <Loader2 v-if="isSubmittingAdditionalAi" class="h-3.5 w-3.5 animate-spin mr-1.5" />
                        <Sparkles v-else class="h-3.5 w-3.5 mr-1.5" />
                        <span>{{ isSubmittingAdditionalAi ? 'Memeriksa Dokumen...' : 'Jalankan Pemeriksaan' }}</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Finalize Modal Dialog -->
        <WorkspaceFinalizeModal
            :open="showFinalizeModal"
            :is-open="showFinalizeModal"
            :has-issues="hasIssues"
            :final-status="finalStatus"
            :total-items-count="totalItemsCount"
            :sesuai-count="sesuaiCount"
            :tidak-sesuai-count="tidakSesuaiCount"
            :verifikasi-count="verifikasiCount"
            :compliance-score="complianceScore"
            :final-notes="finalNotes"
            :model-value="finalNotes"
            :is-submitting="isSubmittingFinal"
            :is-submitting-final="isSubmittingFinal"
            :inspection-status="inspectionStatus"
            :ai-unavailable-count="aiUnavailableCount"
            :can-finalize="canFinalize"
            @update:open="showFinalizeModal = $event"
            @update:is-open="showFinalizeModal = $event"
            @update:final-notes="finalNotes = $event"
            @update:model-value="finalNotes = $event"
            @confirm="handleSaveFinalization"
            @submit="handleSaveFinalization"
        />

        <!-- Manual Note Dialog Modal -->
        <Dialog v-model:open="showNoteModal">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Catatan Petugas Reviewer</DialogTitle>
                    <DialogDescription>
                        Tambahkan catatan khusus untuk pembuat dokumen mengenai
                        temuan pada butir aturan
                        {{ selectedItem?.ruleCode }}.
                    </DialogDescription>
                </DialogHeader>

                <div class="py-2">
                    <textarea
                        v-model="manualNoteText"
                        rows="4"
                        class="w-full rounded-md border border-neutral-300 p-2 text-sm focus:border-blue-500 focus:outline-hidden"
                        placeholder="Tuliskan catatan perbaikan..."
                    />
                </div>

                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="outline">Batal</Button>
                    </DialogClose>
                    <Button @click="saveManualNote">Simpan Catatan</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- AI Inspection Live Progress Modal -->
        <ReviewerInspectionScanningModal
            :is-open="isAiAnalyzing"
            :document-title="docTitle"
            :doc-code="docCode"
            :total-pages="document.jumlah_halaman || totalPages"
            :backend-completed="backendCompleted"
            :backend-progress="inspectionProgress"
            :current-stage="inspectionStage"
            :pages-processed="inspectionPagesProcessed"
            :status="inspectionStatusState"
            :error-message="inspectionErrorMessage"
            @cancel="handleCancelInspection"
            @completed="handleModalCompleted"
            @dismiss="handleModalDismiss"
        />
    </div>
</template>
