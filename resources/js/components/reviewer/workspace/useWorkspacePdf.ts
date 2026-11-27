import { computed, nextTick, onMounted, onUnmounted, ref, shallowRef, watch, type Ref } from 'vue';
import * as pdfjsLib from 'pdfjs-dist';
import type { FindingOccurrence, TemuanPemeriksaan, RuleCategory } from '@/types/workspace';

if (typeof window !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.mjs';
}

export function useWorkspacePdf(options: {
    previewUrl: Ref<string>;
    initialTotalPages: Ref<number>;
    isLeftPanelOpen?: Ref<boolean>;
    isRightPanelOpen?: Ref<boolean>;
    categories: Ref<RuleCategory[]>;
    activeFinding: Ref<FindingOccurrence | null>;
    selectedItem: Ref<TemuanPemeriksaan | null>;
    findingsByPage: Ref<Record<number, any[]>>;
}) {
    const {
        previewUrl,
        initialTotalPages,
        activeFinding,
        selectedItem,
        findingsByPage,
    } = options;

    const pdfDoc = shallowRef<any>(null);
    const isLoadingPdf = ref(true);
    const pdfLoadError = ref<string | null>(null);

    const totalPages = ref(initialTotalPages.value || 1);
    const currentPage = ref(1);
    const zoomLevel = ref(65);
    const showAllPages = ref(false);
    const showOverlays = ref(true);

    const scrollContainerRef = ref<HTMLElement | null>(null);
    const renderedPages = ref<Set<number>>(new Set());
    const renderingPages = ref<Set<number>>(new Set());
    const canvasRefs: Record<number, HTMLCanvasElement> = {};
    const pageContainerRefs: Record<number, HTMLElement> = {};

    const pageTextLines = ref<Record<number, Array<{ str: string; left: number; top: number; width: number; height: number }>>>({});
    const sentenceCache = new Map<string, { left: number; top: number; width: number; height: number; text: string }>();

    const activeOverlayPages = ref<Set<number>>(new Set([1]));
    let overlayDebounceTimer: ReturnType<typeof setTimeout> | null = null;
    const OVERLAY_DELAY_MS = 150;

    // Single-page mode: exactly 1 page displayed at a time (Section 7)
    const pagesToDisplay = computed(() => {
        return [currentPage.value];
    });

    const isWholePageFinding = (
        finding: FindingOccurrence | TemuanPemeriksaan | null | undefined,
        rule?: TemuanPemeriksaan | null,
    ) => {
        if (!finding) return false;
        const code = finding.ruleCode || rule?.ruleCode || '';
        const type = finding.evidenceType || rule?.evidenceType || '';
        return (
            code === '4.1.2.e' ||
            code === '4.1.5.b' ||
            code === '4.1.3.d' ||
            type === 'whole_page' ||
            type === 'page_count' ||
            type === 'chapter_rekto' ||
            type === 'document_pages' ||
            type === 'document_structure'
        );
    };

    const getSentenceForFinding = (
        item: TemuanPemeriksaan | FindingOccurrence,
        pageNumber: number,
    ) => {
        if (item.status === 'Sesuai' || isWholePageFinding(item)) {
            return { left: 0, top: 0, width: 0, height: 0, text: '' };
        }

        // Pengaman: Jangan render overlay jika temuan tidak memiliki halaman spesifik (dokumen utuh) atau halaman tidak cocok
        const itemPage = item.halaman ?? (item.evidenceData?.page || item.evidenceData?.page_number);
        if (itemPage === null || itemPage === undefined || (typeof itemPage === 'number' && itemPage > 0 && itemPage !== pageNumber)) {
            return { left: 0, top: 0, width: 0, height: 0, text: '' };
        }

        const cacheKey = `${item.id || (item as any).ruleCode || ''}_${pageNumber}_${item.status}`;
        const cached = sentenceCache.get(cacheKey);
        if (cached) return cached;

        let result: { left: number; top: number; width: number; height: number; text: string };

        // Parse format bbox secara fleksibel (asosiatif {x, y, width, height} maupun array [x, y, w, h])
        const rawBbox = item.evidenceData?.bbox;
        let bbox: { x: number; y: number; width: number; height: number } | null = null;
        if (rawBbox && typeof rawBbox === 'object') {
            if (
                typeof rawBbox.x === 'number' &&
                typeof rawBbox.y === 'number' &&
                typeof rawBbox.width === 'number' &&
                typeof rawBbox.height === 'number'
            ) {
                bbox = { x: rawBbox.x, y: rawBbox.y, width: rawBbox.width, height: rawBbox.height };
            } else if (Array.isArray(rawBbox) && rawBbox.length >= 4) {
                const [bx, by, bw, bh] = rawBbox.map((v: any) => Number(v));
                if (!isNaN(bx) && !isNaN(by) && !isNaN(bw) && !isNaN(bh)) {
                    bbox = { x: bx, y: by, width: bw, height: bh };
                }
            }
        }

        const pw = typeof item.evidenceData?.page_width === 'number' ? item.evidenceData.page_width : (Number(item.evidenceData?.page_width) || 0);
        const ph = typeof item.evidenceData?.page_height === 'number' ? item.evidenceData.page_height : (Number(item.evidenceData?.page_height) || 0);

        if (
            bbox &&
            bbox.width > 0 &&
            bbox.height > 0 &&
            pw > 0 &&
            ph > 0
        ) {
            const padX = 3;
            const padY = 2;
            const x = Math.max(0, bbox.x - padX);
            const y = Math.max(0, bbox.y - padY);
            const w = bbox.width + padX * 2;
            const h = bbox.height + padY * 2;

            const clampedLeft = Math.max(0.5, Math.min(96, (x / pw) * 100));
            const clampedTop = Math.max(0.5, Math.min(96, (y / ph) * 100));
            // Batasi lebar dan tinggi agar proporsional di dalam batas halaman (maksimal 99% ruang sisa)
            const clampedWidth = Math.max(2.0, Math.min(99 - clampedLeft, (w / pw) * 100));
            const clampedHeight = Math.max(1.2, Math.min(99 - clampedTop, (h / ph) * 100));

            result = {
                left: clampedLeft,
                top: clampedTop,
                width: clampedWidth,
                height: clampedHeight,
                text: item.evidenceData?.matched_text || item.evidenceData?.snippet || item.temuanSistem || (item as any).title || '',
            };
            sentenceCache.set(cacheKey, result);
            return result;
        }

        const matchedText = String(item.evidenceData?.matched_text || item.evidenceData?.matchedText || '').trim();
        const lines = pageTextLines.value[pageNumber] || [];
        if (matchedText && lines.length > 0) {
            const needle = matchedText.toLowerCase();
            const found = lines.find((l) => l.str.toLowerCase().includes(needle));
            if (found) {
                result = { ...found, text: matchedText };
                sentenceCache.set(cacheKey, result);
                return result;
            }
        }

        result = { left: 0, top: 0, width: 0, height: 0, text: '' };
        sentenceCache.set(cacheKey, result);
        return result;
    };

    const basePageWidth = 740;
    const pageWidth = computed(() => Math.round(basePageWidth * (zoomLevel.value / 100)));
    const pageHeight = computed(() => Math.round(pageWidth.value * 1.414));

    // In single-page mode, spacers are not needed
    const virtualTopSpacer = computed(() => 0);
    const virtualBottomSpacer = computed(() => 0);

    const scheduleOverlayUpdate = (immediate: boolean = false) => {
        if (overlayDebounceTimer) {
            clearTimeout(overlayDebounceTimer);
            overlayDebounceTimer = null;
        }

        if (immediate) {
            if (showOverlays.value) {
                activeOverlayPages.value = new Set([currentPage.value]);
            } else {
                activeOverlayPages.value = new Set();
            }
            return;
        }

        overlayDebounceTimer = setTimeout(() => {
            if (showOverlays.value) {
                activeOverlayPages.value = new Set([currentPage.value]);
            } else {
                activeOverlayPages.value = new Set();
            }
        }, OVERLAY_DELAY_MS);
    };

    const setImmediateOverlayPage = (targetPage: number) => {
        if (overlayDebounceTimer) {
            clearTimeout(overlayDebounceTimer);
            overlayDebounceTimer = null;
        }
        activeOverlayPages.value = new Set([targetPage]);
    };

    const setCanvasRef = (el: any, pageNum: number) => {
        if (el) {
            canvasRefs[pageNum] = el;
        } else {
            delete canvasRefs[pageNum];
        }
    };

    const setPageContainerRef = (el: any, pageNum: number) => {
        if (el) {
            pageContainerRefs[pageNum] = el;
        } else {
            delete pageContainerRefs[pageNum];
        }
    };

    const setScrollContainerRef = (el: HTMLElement | null) => {
        scrollContainerRef.value = el;
    };

    const clearPageCanvas = (pageNum: number) => {
        if (!renderedPages.value.has(pageNum)) return;
        const canvas = canvasRefs[pageNum];
        if (canvas) {
            const ctx = canvas.getContext('2d');
            if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.width = 1;
            canvas.height = 1;
        }
        delete pageTextLines.value[pageNum];
        renderedPages.value.delete(pageNum);
        activeOverlayPages.value.delete(pageNum);

        for (const key of sentenceCache.keys()) {
            if (key.includes(`_${pageNum}_`)) {
                sentenceCache.delete(key);
            }
        }
    };

    const renderPage = async (pageNumber: number) => {
        if (!pdfDoc.value || renderingPages.value.has(pageNumber)) return;
        const canvas = canvasRefs[pageNumber];
        if (!canvas) return;

        try {
            renderingPages.value.add(pageNumber);
            const page = await pdfDoc.value.getPage(pageNumber);

            const unscaledViewport = page.getViewport({ scale: 1.0 });
            const scale = pageWidth.value / unscaledViewport.width;
            const viewport = page.getViewport({ scale });

            const outputScale = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = `${Math.floor(viewport.width)}px`;
            canvas.style.height = `${Math.floor(viewport.height)}px`;

            const ctx = canvas.getContext('2d');
            if (ctx) {
                ctx.scale(outputScale, outputScale);
                await page.render({
                    canvasContext: ctx,
                    viewport: viewport,
                }).promise;
                renderedPages.value.add(pageNumber);
            }

            const pageFindings = findingsByPage.value[pageNumber] || [];
            const needsTextExtraction = pageFindings.some(
                (f: any) =>
                    !isWholePageFinding(f.finding, f.rule) &&
                    !(f.finding.evidenceData?.bbox && f.finding.evidenceData?.page_width && f.finding.evidenceData?.page_height) &&
                    Boolean(f.finding.evidenceData?.matched_text || f.finding.evidenceData?.matchedText),
            );

            if (needsTextExtraction && !pageTextLines.value[pageNumber]) {
                try {
                    const textContent = await page.getTextContent();
                    const lines: Array<{ str: string; left: number; top: number; width: number; height: number }> = [];
                    for (const item of textContent.items as any[]) {
                        if (item.str && item.str.trim().length > 2) {
                            const [x, y] = unscaledViewport.convertToViewportPoint(item.transform[4], item.transform[5]);
                            const h = item.height || Math.hypot(item.transform[2], item.transform[3]) || 12;
                            lines.push({
                                str: item.str.trim(),
                                left: Math.max(0, Math.min(95, (x / unscaledViewport.width) * 100)),
                                top: Math.max(0, Math.min(95, ((y - h) / unscaledViewport.height) * 100)),
                                width: Math.max(8, Math.min(92, (item.width / unscaledViewport.width) * 100)),
                                height: Math.max(1.8, Math.min(8, (h / unscaledViewport.height) * 100)),
                            });
                        }
                    }
                    pageTextLines.value[pageNumber] = lines;
                } catch (textErr) {
                    console.warn(`Text extraction error on page ${pageNumber}:`, textErr);
                }
            }

            page.cleanup();
        } catch (e: any) {
            if (e?.name !== 'RenderingCancelledException') {
                console.error(`Gagal merender halaman ${pageNumber}:`, e);
            }
        } finally {
            renderingPages.value.delete(pageNumber);
        }
    };

    const loadPdf = async () => {
        isLoadingPdf.value = true;
        pdfLoadError.value = null;
        try {
            const loadingTask = pdfjsLib.getDocument({
                url: previewUrl.value,
                withCredentials: true,
                disableAutoFetch: true,
                disableStream: true,
                cMapPacked: true,
            });
            const doc = await loadingTask.promise;
            pdfDoc.value = doc;
            totalPages.value = doc.numPages;
            isLoadingPdf.value = false;

            zoomLevel.value = calculateFitZoom();

            nextTick(() => {
                renderPage(currentPage.value);
                activeOverlayPages.value = new Set([currentPage.value]);
            });
        } catch (err: any) {
            console.error('Error loading PDF:', err);
            pdfLoadError.value = err?.message || 'Gagal memuat dokumen PDF.';
            isLoadingPdf.value = false;
        }
    };

    const jumpToPage = (targetPage: number) => {
        if (!targetPage || targetPage < 1) targetPage = 1;
        if (totalPages.value > 0 && targetPage > totalPages.value) targetPage = totalPages.value;

        // Clear previous page canvas cache
        if (currentPage.value !== targetPage) {
            clearPageCanvas(currentPage.value);
        }

        currentPage.value = targetPage;
        activeOverlayPages.value = new Set([targetPage]);

        nextTick(() => {
            renderPage(targetPage);
            if (scrollContainerRef.value) {
                scrollContainerRef.value.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    };

    const zoomToEvidence = (finding: FindingOccurrence | TemuanPemeriksaan) => {
        if (!finding.halaman) return;
        jumpToPage(finding.halaman);
    };

    const calculateFitZoom = () => {
        const container = scrollContainerRef.value;
        const containerHeight =
            container?.clientHeight && container.clientHeight > 300
                ? container.clientHeight
                : (typeof window !== 'undefined' ? window.innerHeight - 150 : 700);

        const containerWidth =
            container?.clientWidth && container.clientWidth > 300
                ? container.clientWidth
                : (typeof window !== 'undefined' ? Math.round(window.innerWidth * 0.44) : 550);

        const availableHeight = Math.max(300, containerHeight - 90);
        const availableWidth = Math.max(260, containerWidth - 48);

        const baseHeight = basePageWidth * 1.4142;
        const zoomByHeight = (availableHeight / baseHeight) * 100;
        const zoomByWidth = (availableWidth / basePageWidth) * 100;

        const fitZoom = Math.round(Math.min(zoomByHeight, zoomByWidth));
        return Math.max(45, Math.min(140, fitZoom));
    };

    let hasUserManualZoom = false;
    let resizeTimer: ReturnType<typeof setTimeout> | null = null;

    const handleWindowResize = () => {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            if (!hasUserManualZoom) {
                zoomLevel.value = calculateFitZoom();
            }
            reRenderVisiblePages();
            scheduleOverlayUpdate(false);
        }, 150);
    };

    onMounted(() => {
        if (typeof window !== 'undefined') {
            window.addEventListener('resize', handleWindowResize);
        }
    });

    const reRenderVisiblePages = () => {
        renderedPages.value.clear();
        nextTick(() => {
            renderPage(currentPage.value);
            activeOverlayPages.value = new Set([currentPage.value]);
        });
    };

    const fitToPage = () => {
        hasUserManualZoom = false;
        zoomLevel.value = calculateFitZoom();
        reRenderVisiblePages();
    };

    const handleZoomIn = () => {
        hasUserManualZoom = true;
        if (zoomLevel.value < 180) {
            const next = Math.min(180, Math.floor(zoomLevel.value / 10) * 10 + 10);
            zoomLevel.value = next === zoomLevel.value ? zoomLevel.value + 10 : next;
            reRenderVisiblePages();
        }
    };

    const handleZoomOut = () => {
        hasUserManualZoom = true;
        if (zoomLevel.value > 35) {
            const prev = Math.max(35, Math.ceil(zoomLevel.value / 10) * 10 - 10);
            zoomLevel.value = prev === zoomLevel.value ? zoomLevel.value - 10 : prev;
            reRenderVisiblePages();
        }
    };

    const prevPage = () => {
        if (currentPage.value > 1) {
            jumpToPage(currentPage.value - 1);
        }
    };

    const nextPage = () => {
        if (currentPage.value < totalPages.value) {
            jumpToPage(currentPage.value + 1);
        }
    };

    const handlePageChange = () => {
        jumpToPage(currentPage.value);
    };

    const handleScroll = () => {
        // In single-page mode, scroll does not switch pages
    };

    watch(zoomLevel, () => {
        scheduleOverlayUpdate(false);
    });

    watch(showOverlays, (val) => {
        if (val) {
            scheduleOverlayUpdate(true);
        } else {
            activeOverlayPages.value = new Set();
        }
    });

    onUnmounted(() => {
        if (typeof window !== 'undefined') {
            window.removeEventListener('resize', handleWindowResize);
        }

        if (pdfDoc.value) {
            pdfDoc.value.destroy();
            pdfDoc.value = null;
        }

        for (const pageNum of Object.keys(canvasRefs)) {
            const canvas = canvasRefs[Number(pageNum)];
            if (canvas) {
                const ctx = canvas.getContext('2d');
                if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
                canvas.width = 1;
                canvas.height = 1;
            }
            delete canvasRefs[Number(pageNum)];
        }

        for (const key of Object.keys(pageContainerRefs)) {
            delete pageContainerRefs[Number(key)];
        }

        pageTextLines.value = {};

        if (overlayDebounceTimer) {
            clearTimeout(overlayDebounceTimer);
            overlayDebounceTimer = null;
        }
        activeOverlayPages.value.clear();
        sentenceCache.clear();

        renderedPages.value.clear();
        renderingPages.value.clear();
    });

    return {
        pdfDoc,
        isLoadingPdf,
        pdfLoadError,
        totalPages,
        currentPage,
        zoomLevel,
        showAllPages,
        showOverlays,
        pagesToDisplay,
        basePageWidth,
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
        clearPageCanvas,
        loadPdf,
        jumpToPage,
        zoomToEvidence,
        calculateFitZoom,
        fitToPage,
        handleZoomIn,
        handleZoomOut,
        prevPage,
        nextPage,
        handlePageChange,
        handleScroll,
        getSentenceForFinding,
        isWholePageFinding,
        scheduleOverlayUpdate,
        setImmediateOverlayPage,
    };
}
