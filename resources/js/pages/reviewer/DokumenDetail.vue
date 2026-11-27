<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, GitCompare, Loader2, Play, RotateCcw } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import type { DetailDokumenData, VersiDokumen } from '@/types/documentDetail';

import ReviewerDokumenDetailHeader from '@/components/reviewer/dokumen-detail/ReviewerDokumenDetailHeader.vue';
import ReviewerDokumenDetailStepper from '@/components/reviewer/dokumen-detail/ReviewerDokumenDetailStepper.vue';
import ReviewerDokumenDetailStatusBanner from '@/components/reviewer/dokumen-detail/ReviewerDokumenDetailStatusBanner.vue';
import ReviewerDokumenDetailActiveCard from '@/components/reviewer/dokumen-detail/ReviewerDokumenDetailActiveCard.vue';
import ReviewerDokumenDetailVersionList from '@/components/reviewer/dokumen-detail/ReviewerDokumenDetailVersionList.vue';
import ReviewerInspectionScanningModal from '@/components/reviewer/dokumen-detail/ReviewerInspectionScanningModal.vue';

const props = defineProps<{
    document: DetailDokumenData;
    aiConfig?: {
        provider: string;
        model: string;
    };
}>();

const isAnalyzingAi = ref(false);
const backendCompleted = ref(false);
const selectedVersionIndex = ref(0);
const docData = computed(() => props.document);

// Currently selected active version
const currentVersion = computed<VersiDokumen>(() => {
    const list = docData.value.riwayat_versi || [];
    return (
        list[selectedVersionIndex.value] ||
        list[0] || {
            id: 'v1',
            versi: 'v1',
            versiNumber: 1,
            nama_file: 'Dokumen.pdf',
            tipe: 'PDF',
            halaman: '- Halaman',
            ukuran: '0 MB',
            waktu_upload: '-',
            status: 'Menunggu Pemeriksaan',
            keterangan: '-',
            ringkasan_ai: '',
            pengunggah: docData.value.pengaju_nama || '-',
        }
    );
});

const activeInspectionId = ref<number | null>(null);
const inspectionProgress = ref(0);
const inspectionStage = ref('');
const inspectionStatusState = ref('queued');
const inspectionPagesProcessed = ref(0);
const inspectionErrorMessage = ref('');
let pollTimer: any = null;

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
        const vNum = getVersionNumber(currentVersion.value);
        const url = activeInspectionId.value
            ? `/reviewer/inspection/${activeInspectionId.value}/status`
            : `/reviewer/dokumen/${docData.value.id}/versi/${vNum}/inspection-status`;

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

        if (data.status === 'completed') {
            stopPolling();
            backendCompleted.value = true;
        } else if (data.status === 'cancelled') {
            stopPolling();
            backendCompleted.value = false;
            isAnalyzingAi.value = false;
        } else if (data.status === 'failed') {
            stopPolling();
            backendCompleted.value = false;
        }
    } catch (e) {
        console.warn('Error polling inspection status:', e);
    }
};

const startPolling = () => {
    stopPolling();
    pollInspectionStatus();
    pollTimer = setInterval(pollInspectionStatus, 1500);
};

let preprocessingPollTimer: any = null;

const stopPreprocessingPolling = () => {
    if (preprocessingPollTimer) {
        clearInterval(preprocessingPollTimer);
        preprocessingPollTimer = null;
    }
};

const checkPreprocessingState = () => {
    const status = currentVersion.value?.preprocessing_status;
    if (status === 'pending' || status === 'processing') {
        if (!preprocessingPollTimer) {
            preprocessingPollTimer = setInterval(() => {
                router.reload({
                    only: ['document'],
                    onSuccess: () => {
                        const updatedStatus = currentVersion.value?.preprocessing_status;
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

const handleStartInspection = async () => {
    if (!currentVersion.value || isAnalyzingAi.value) return;
    if (!currentVersion.value.can_inspect || currentVersion.value.preprocessing_status !== 'ready') {
        return;
    }
    const vNum = getVersionNumber(currentVersion.value);
    isAnalyzingAi.value = true;
    backendCompleted.value = false;
    inspectionProgress.value = 0;
    inspectionPagesProcessed.value = 0;
    inspectionStage.value = 'Memasukkan pemeriksaan ke antrean latar belakang...';
    inspectionStatusState.value = 'queued';
    inspectionErrorMessage.value = '';

    try {
        const res = await fetch(`/reviewer/dokumen/${docData.value.id}/versi/${vNum}/ai-inspect`, {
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
            isAnalyzingAi.value = false;
            if (res.status === 422) {
                if (data.preprocessing_status && currentVersion.value) {
                    currentVersion.value.preprocessing_status = data.preprocessing_status;
                }
                if (data.preprocessing_progress !== undefined && currentVersion.value) {
                    currentVersion.value.preprocessing_progress = data.preprocessing_progress;
                }
                if (data.preprocessing_stage && currentVersion.value) {
                    currentVersion.value.preprocessing_stage = data.preprocessing_stage;
                }
                if (data.preprocessing_error && currentVersion.value) {
                    currentVersion.value.preprocessing_error = data.preprocessing_error;
                }
                if (currentVersion.value) {
                    currentVersion.value.can_inspect = data.can_inspect ?? false;
                }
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
        console.error('Gagal memulai pemeriksaan dokumen:', err);
        isAnalyzingAi.value = false;
    }
};

const handleCancelInspection = async () => {
    const vNum = getVersionNumber(currentVersion.value);
    try {
        const url = activeInspectionId.value
            ? `/reviewer/inspection/${activeInspectionId.value}/cancel`
            : `/reviewer/dokumen/${docData.value.id}/versi/${vNum}/inspection-cancel`;

        stopPolling();
        inspectionStatusState.value = 'cancelled';
        inspectionStage.value = 'Pemeriksaan dibatalkan';
        isAnalyzingAi.value = false;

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

const isPreprocessingNow = ref(false);

const handlePreprocessNow = () => {
    if (!currentVersion.value || isPreprocessingNow.value) return;
    const vNum = getVersionNumber(currentVersion.value);
    isPreprocessingNow.value = true;
    router.post(`/reviewer/dokumen/${docData.value.id}/versi/${vNum}/preprocess`, {}, {
        preserveScroll: true,
        onFinish: () => {
            isPreprocessingNow.value = false;
        },
    });
};

const handleModalCompleted = () => {
    isAnalyzingAi.value = false;
    backendCompleted.value = false;
    router.visit(getWorkspaceUrl(currentVersion.value));
};

const handleModalDismiss = () => {
    isAnalyzingAi.value = false;
};

const resumeActiveInspectionIfAny = () => {
    const active = (currentVersion.value as any)?.active_inspection;
    if (active && active.is_active && active.status !== 'cancelled' && !active.cancel_requested) {
        activeInspectionId.value = active.inspection_id;
        inspectionProgress.value = active.progress ?? 0;
        inspectionStage.value = active.current_stage ?? '';
        inspectionStatusState.value = active.status ?? 'processing';
        inspectionPagesProcessed.value = active.pages_processed ?? 0;
        isAnalyzingAi.value = true;
        startPolling();
    }
    checkPreprocessingState();
};

onMounted(() => {
    resumeActiveInspectionIfAny();
});

watch(selectedVersionIndex, () => {
    stopPolling();
    stopPreprocessingPolling();
    resumeActiveInspectionIfAny();
});

onUnmounted(() => {
    stopPolling();
    stopPreprocessingPolling();
});

const selectVersion = (index: number) => {
    selectedVersionIndex.value = index;
};

const getVersionNumber = (ver: VersiDokumen) => {
    if (ver.versiNumber) return ver.versiNumber;
    return ver.versi.replace(/[^0-9]/g, '') || '1';
};

const getWorkspaceUrl = (ver: VersiDokumen) => {
    const vNum = getVersionNumber(ver);
    return `/reviewer/dokumen/${docData.value.id}/versi/${vNum}/workspace`;
};

const getDownloadUrl = (ver: VersiDokumen) => {
    const vNum = getVersionNumber(ver);
    return `/reviewer/dokumen/${docData.value.id}/versi/${vNum}/download`;
};

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'Selesai':
            return {
                badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                dotClass: 'bg-emerald-500',
                badgeText: 'Selesai Disetujui',
            };
        case 'Perlu Perbaikan':
            return {
                badgeClass: 'bg-rose-50 text-rose-700 border-rose-200',
                dotClass: 'bg-rose-500',
                badgeText: 'Perlu Perbaikan',
            };
        case 'Sedang Diperiksa':
            return {
                badgeClass: 'bg-blue-50 text-blue-700 border-blue-200',
                dotClass: 'bg-blue-500',
                badgeText: 'Sedang Diperiksa',
            };
        case 'Menunggu Pemeriksaan':
        default:
            return {
                badgeClass: 'bg-amber-50 text-amber-700 border-amber-200',
                dotClass: 'bg-amber-500',
                badgeText: 'Menunggu Pemeriksaan',
            };
    }
};

// 3-step examination timeline for Reviewer
const steps = computed(() => {
    const status = currentVersion.value.status;
    const prepStatus = currentVersion.value.preprocessing_status;
    const prepProgress = currentVersion.value.preprocessing_progress ?? 0;
    const isStep2Done = status === 'Perlu Perbaikan' || status === 'Selesai';
    const isStep2Active =
        status === 'Sedang Diperiksa' || (status === 'Menunggu Pemeriksaan' && prepStatus === 'ready');
    const isApproved = status === 'Selesai';
    const isRevision = status === 'Perlu Perbaikan';

    // Step 1: Penerimaan & Persiapan
    const isPrepProcessing = prepStatus === 'processing';
    const isPrepPending = prepStatus === 'pending';
    const isPrepFailed = prepStatus === 'failed';
    const isPrepCancelled = prepStatus === 'cancelled';
    const isStep1Done = prepStatus === 'ready' || (!prepStatus && status !== 'Menunggu Pemeriksaan');

    let step1Desc = `Masuk ${currentVersion.value.waktu_upload || docData.value.tanggal_pengajuan}`;
    let step1StatusLabel = 'Diterima & Siap';
    let step1TagBg = 'bg-emerald-50 text-emerald-700 border-emerald-200';
    let step1Dot = 'bg-emerald-500';
    let step1IconBg = 'bg-emerald-50 border-emerald-200 text-emerald-600';

    if (isPrepProcessing) {
        step1Desc = currentVersion.value.preprocessing_stage || `Mengekstrak dokumen (${prepProgress}%)`;
        step1StatusLabel = `Menyiapkan ${prepProgress}%`;
        step1TagBg = 'bg-blue-50 text-blue-700 border-blue-200';
        step1Dot = 'bg-blue-500';
        step1IconBg = 'bg-blue-50 border-blue-200 text-blue-600';
    } else if (isPrepPending) {
        step1Desc = 'Menunggu antrean persiapan';
        step1StatusLabel = 'Menunggu';
        step1TagBg = 'bg-amber-50 text-amber-700 border-amber-200';
        step1Dot = 'bg-amber-500';
        step1IconBg = 'bg-amber-50 border-amber-200 text-amber-600';
    } else if (isPrepFailed) {
        step1Desc = currentVersion.value.preprocessing_error || 'Gagal memproses file';
        step1StatusLabel = 'Gagal';
        step1TagBg = 'bg-rose-50 text-rose-700 border-rose-200';
        step1Dot = 'bg-rose-500';
        step1IconBg = 'bg-rose-50 border-rose-200 text-rose-600';
    } else if (isPrepCancelled) {
        step1Desc = 'Persiapan dibatalkan';
        step1StatusLabel = 'Dibatalkan';
        step1TagBg = 'bg-slate-100 text-slate-600 border-slate-200';
        step1Dot = 'bg-slate-400';
        step1IconBg = 'bg-slate-50 border-slate-200 text-slate-500';
    }

    return [
        {
            num: 1,
            title: 'Penerimaan & Persiapan',
            desc: step1Desc,
            statusLabel: step1StatusLabel,
            isDone: isStep1Done,
            isActive: !isStep1Done,
            isWarning: isPrepFailed || isPrepCancelled,
            isSpinning: isPrepProcessing,
            tagBg: step1TagBg,
            dotColor: step1Dot,
            iconBg: step1IconBg,
        },
        {
            num: 2,
            title: 'Verifikasi & Evaluasi',
            desc:
                status === 'Menunggu Pemeriksaan'
                    ? (prepStatus === 'ready' ? 'Siap diperiksa' : 'Menunggu persiapan berkas selesai')
                    : status === 'Sedang Diperiksa'
                      ? 'Sedang ditinjau di Workspace'
                      : 'Evaluasi pedoman tuntas',
            statusLabel:
                status === 'Menunggu Pemeriksaan'
                    ? (prepStatus === 'ready' ? 'Siap Diperiksa' : 'Menunggu Berkas')
                    : status === 'Sedang Diperiksa'
                      ? 'Sedang Diperiksa'
                      : 'Selesai Evaluasi',
            isDone: isStep2Done,
            isActive: isStep2Active,
            isWarning: false,
            isSpinning: status === 'Sedang Diperiksa',
            tagBg: isStep2Done
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : status === 'Sedang Diperiksa'
                  ? 'bg-blue-50 text-blue-700 border-blue-200'
                  : 'bg-amber-50 text-amber-700 border-amber-200',
            dotColor: isStep2Done
                ? 'bg-emerald-500'
                : status === 'Sedang Diperiksa'
                  ? 'bg-blue-500'
                  : 'bg-amber-500',
            iconBg: isStep2Done
                ? 'bg-emerald-50 border-emerald-200 text-emerald-600'
                : status === 'Sedang Diperiksa'
                  ? 'bg-blue-50 border-blue-200 text-blue-600'
                  : 'bg-amber-50 border-amber-200 text-amber-600',
        },
        {
            num: 3,
            title: 'Keputusan Verifikasi',
            desc: isApproved
                ? 'Naskah disetujui & siap rilis'
                : isRevision
                  ? 'Catatan revisi dikirim ke pengaju'
                  : 'Menunggu hasil pemeriksaan',
            statusLabel: isApproved
                ? 'Disetujui'
                : isRevision
                  ? 'Perlu Revisi'
                  : 'Menunggu',
            isDone: isApproved,
            isActive: isRevision,
            isWarning: isRevision,
            isSpinning: false,
            tagBg: isApproved
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : isRevision
                  ? 'bg-rose-50 text-rose-700 border-rose-200'
                  : 'bg-slate-100 text-slate-600 border-slate-200',
            dotColor: isApproved
                ? 'bg-emerald-500'
                : isRevision
                  ? 'bg-rose-500'
                  : 'bg-slate-400',
            iconBg: isApproved
                ? 'bg-emerald-50 border-emerald-200 text-emerald-600'
                : isRevision
                  ? 'bg-rose-50 border-rose-200 text-rose-600'
                  : 'bg-slate-50 border-slate-200 text-slate-400',
        },
    ];
});

const stepStatus = computed(() => {
    const status = currentVersion.value.status;
    const prepStatus = currentVersion.value.preprocessing_status;
    if (prepStatus && prepStatus !== 'ready') {
        return { step: 1, label: 'Penerimaan & Persiapan' };
    }
    if (status === 'Selesai' || status === 'Perlu Perbaikan') {
        return { step: 3, label: 'Keputusan Verifikasi' };
    }
    if (status === 'Sedang Diperiksa') {
        return { step: 2, label: 'Verifikasi & Evaluasi' };
    }
    return { step: 2, label: 'Siap Diperiksa' };
});
</script>

<template>
    <Head :title="`Pemeriksaan: ${docData.docCode} - BPS`" />

    <!-- Outer Page Wrapper -->
    <div class="flex h-full flex-1 flex-col gap-3.5 sm:gap-5 p-3 sm:p-4 md:p-6 w-full">
        <!-- Header -->
        <ReviewerDokumenDetailHeader
            :doc-data="docData"
            :current-version="currentVersion"
            :is-analyzing-ai="isAnalyzingAi"
            :is-preprocessing="isPreprocessingNow"
            :get-workspace-url="getWorkspaceUrl"
            @start-inspection="handleStartInspection"
            @preprocess-now="handlePreprocessNow"
        />

        <!-- Integrated Card Container -->
        <div class="rounded-xl sm:rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden w-full">
            <!-- Stepper Progress Bar -->
            <ReviewerDokumenDetailStepper
                :current-version="currentVersion"
                :step-status="stepStatus"
                :steps="steps"
            />

            <!-- Directive Status Banner (Melintasi seluruh lebar card hingga ujung kanan) -->
            <ReviewerDokumenDetailStatusBanner
                :current-version="currentVersion"
                :is-preprocessing="isPreprocessingNow"
                @preprocess-now="handlePreprocessNow"
            />

            <!-- Body 2-Column Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80">
                <!-- Left 7 Cols: Active Version Detail Card -->
                <div class="lg:col-span-7">
                    <ReviewerDokumenDetailActiveCard
                        :current-version="currentVersion"
                        :get-status-badge="getStatusBadge"
                        :get-download-url="getDownloadUrl"
                    />
                </div>

                <!-- Right 5 Cols: Version History List -->
                <div class="lg:col-span-5">
                    <ReviewerDokumenDetailVersionList
                        :doc-data="docData"
                        :selected-version-index="selectedVersionIndex"
                        :get-status-badge="getStatusBadge"
                        @select-version="selectVersion"
                    />
                </div>
            </div>
        </div>

        <!-- Mobile Bottom Sticky Action Bar -->
        <div class="sm:hidden space-y-2 pt-1 pb-4">
            <Button
                v-if="currentVersion.status === 'Menunggu Pemeriksaan' && (currentVersion.preprocessing_status === 'pending' || currentVersion.preprocessing_status === 'failed')"
                size="lg"
                class="w-full h-10 gap-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-xs font-semibold text-white shadow-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="isPreprocessingNow"
                @click="handlePreprocessNow"
            >
                <Loader2 v-if="isPreprocessingNow" class="h-4 w-4 animate-spin text-white" />
                <RotateCcw v-else-if="currentVersion.preprocessing_status === 'failed'" class="h-4 w-4" />
                <Play v-else class="h-4 w-4 fill-current" />
                <span>
                    {{
                        isPreprocessingNow
                            ? 'Menyiapkan Dokumen...'
                            : currentVersion.preprocessing_status === 'failed'
                              ? 'Coba Ulang Persiapan'
                              : `Mulai Persiapan Dokumen (${currentVersion.versi})`
                    }}
                </span>
            </Button>

            <Button
                v-else-if="currentVersion.status === 'Menunggu Pemeriksaan'"
                size="lg"
                class="w-full h-10 gap-2 rounded-xl bg-[#02549a] text-xs font-semibold text-white shadow-sm hover:bg-[#01417a] disabled:opacity-60 disabled:cursor-not-allowed"
                :disabled="isAnalyzingAi || !currentVersion.can_inspect || currentVersion.preprocessing_status !== 'ready'"
                @click="handleStartInspection"
            >
                <Loader2 v-if="isAnalyzingAi || currentVersion.preprocessing_status === 'processing'" class="h-4 w-4 animate-spin text-white" />
                <Play v-else class="h-4 w-4 fill-current" />
                <span>
                    {{
                        isAnalyzingAi
                            ? 'Memeriksa Dokumen...'
                            : currentVersion.preprocessing_status === 'processing'
                              ? `Menyiapkan Dokumen (${currentVersion.preprocessing_progress ?? 0}%)`
                              : currentVersion.preprocessing_status === 'pending'
                                ? 'Menunggu Persiapan...'
                                : currentVersion.preprocessing_status === 'failed'
                                  ? 'Persiapan Gagal'
                                  : currentVersion.preprocessing_status === 'cancelled'
                                    ? 'Persiapan Dibatalkan'
                                    : `Mulai Pemeriksaan (${currentVersion.versi})`
                    }}
                </span>
            </Button>

            <Button
                v-else
                size="lg"
                class="w-full h-10 gap-2 rounded-xl bg-[#02549a] text-xs font-semibold text-white shadow-sm hover:bg-[#01417a]"
                as-child
            >
                <Link :href="getWorkspaceUrl(currentVersion)">
                    <Eye class="h-4 w-4" />
                    <span>Buka Workspace ({{ currentVersion.versi }})</span>
                </Link>
            </Button>

            <Button
                v-if="docData.riwayat_versi && docData.riwayat_versi.length >= 2"
                size="lg"
                variant="outline"
                class="w-full h-10 gap-2 rounded-xl border border-blue-200 bg-blue-50/60 text-xs font-semibold text-blue-700 hover:bg-blue-100 shadow-2xs"
                as-child
            >
                <Link :href="`/reviewer/dokumen/${docData.id}/bandingkan`">
                    <GitCompare class="h-4 w-4" />
                    <span>Bandingkan Versi</span>
                </Link>
            </Button>
        </div>

        <!-- Live AI Pipeline Scanning Modal (Gambar Kedua) -->
        <ReviewerInspectionScanningModal
            :is-open="isAnalyzingAi"
            :document-title="docData.judul"
            :doc-code="docData.docCode"
            :total-pages="parseInt(currentVersion.halaman?.replace(/\D/g, '') || '150')"
            :file-size="currentVersion.ukuran || '4.2 MB'"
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
