<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { FileCheck2, Upload } from "@lucide/vue";
import { computed, onMounted, ref } from "vue";
import { Button } from "@/components/ui/button";
import type { DetailDokumenData, VersiDokumen } from "@/types/documentDetail";

import DokumenDetailHeader from "@/components/applicant/dokumen-detail/DokumenDetailHeader.vue";
import DokumenDetailStepper from "@/components/applicant/dokumen-detail/DokumenDetailStepper.vue";
import DokumenDetailStatusBanner from "@/components/applicant/dokumen-detail/DokumenDetailStatusBanner.vue";
import DokumenDetailActiveCard from "@/components/applicant/dokumen-detail/DokumenDetailActiveCard.vue";
import DokumenDetailVersionList from "@/components/applicant/dokumen-detail/DokumenDetailVersionList.vue";
import DokumenDetailUploadModal from "@/components/applicant/dokumen-detail/DokumenDetailUploadModal.vue";
import DokumenDetailEditModal from "@/components/applicant/dokumen-detail/DokumenDetailEditModal.vue";
import DokumenDetailDeleteModal from "@/components/applicant/dokumen-detail/DokumenDetailDeleteModal.vue";

// Props from backend controller
const props = defineProps<{
    document: DetailDokumenData;
}>();

const selectedVersionIndex = ref(0);

// Modal states
const showUploadModal = ref(false);
const showEditModal = ref(false);
const showDeleteConfirmModal = ref(false);
const versionToDelete = ref<VersiDokumen | null>(null);

// Upload revision state
const isSubmittingUpload = ref(false);
const uploadSuccess = ref(false);
const uploadErrorMessage = ref<string | null>(null);

// Edit state
const isSubmittingEdit = ref(false);
const editSuccess = ref(false);

// Backend document data
const docData = computed(() => props.document);

// Currently selected version for view
const currentVersion = computed(() => {
    const list = docData.value.riwayat_versi || [];
    return list[selectedVersionIndex.value] || list[0];
});

// Check if any version is waiting for review
const hasPendingReview = computed(() => {
    const list = docData.value.riwayat_versi || [];
    return list.some(
        (v) =>
            v.status === "Menunggu Pemeriksaan" ||
            v.status === "Sedang Diperiksa",
    );
});

// Upload Revision is available only if the latest version is 'Perlu Perbaikan' and not pending review
const canUploadRevision = computed(() => {
    const list = docData.value.riwayat_versi || [];
    if (!list.length) return false;
    return list[0].status === "Perlu Perbaikan" && !hasPendingReview.value;
});

// Can only edit/delete if status is Menunggu Pemeriksaan
const canEditOrDelete = (ver: VersiDokumen) => {
    return ver.status === "Menunggu Pemeriksaan";
};

// Status Styling Helper
const getStatusBadge = (status: string) => {
    switch (status) {
        case "Selesai":
            return {
                badgeClass: "bg-emerald-50 text-emerald-700 border-emerald-200",
                dotClass: "bg-emerald-500",
                label: "Selesai Disetujui",
                badgeText: "Selesai Disetujui",
            };
        case "Perlu Perbaikan":
            return {
                badgeClass: "bg-rose-50 text-rose-700 border-rose-200",
                dotClass: "bg-rose-500",
                label: "Perlu Perbaikan",
                badgeText: "Perlu Perbaikan",
            };
        case "Sedang Diperiksa":
            return {
                badgeClass: "bg-blue-50 text-blue-700 border-blue-200",
                dotClass: "bg-blue-500 animate-pulse",
                label: "Sedang Diperiksa",
                badgeText: "Sedang Diperiksa",
            };
        case "Menunggu Pemeriksaan":
        default:
            return {
                badgeClass: "bg-amber-50 text-amber-700 border-amber-200",
                dotColor: "bg-amber-500",
                dotClass: "bg-amber-500",
                label: "Menunggu Pemeriksaan",
                badgeText: "Menunggu Pemeriksaan",
            };
    }
};

// Stepper Progress calculation (1: Diajukan, 2: Pemeriksaan, 3: Evaluasi, 4: Selesai)
const stepStatus = computed(() => {
    const status = currentVersion.value.status;
    if (status === "Menunggu Pemeriksaan") {
        return { step: 2, label: "Menunggu Antrean Reviewer" };
    }
    if (status === "Sedang Diperiksa") {
        return { step: 2, label: "Sedang Diperiksa Petugas" };
    }
    if (status === "Perlu Perbaikan") {
        return { step: 3, label: "Perlu Perbaikan Format" };
    }
    if (status === "Selesai") {
        return { step: 4, label: "Selesai & Siap Terbit" };
    }
    return { step: 1, label: "Dokumen Diajukan" };
});

const steps = computed(() => {
    const s = stepStatus.value.step;
    const isPerluRevisi = currentVersion.value.status === "Perlu Perbaikan";
    const isSelesai = currentVersion.value.status === "Selesai";
    const isSedangDiperiksa = currentVersion.value.status === "Sedang Diperiksa";

    return [
        {
            num: 1,
            stepLabel: "Tahap 1",
            title: "Pengajuan Berkas",
            desc: "Naskah berhasil diunggah",
            statusLabel: "Selesai",
            isDone: true,
            isActive: false,
            iconBg: "bg-blue-50 text-blue-600 border-blue-100",
            tagBg: "bg-blue-50 text-blue-700 border-blue-200/80",
            dotColor: "bg-blue-500",
        },
        {
            num: 2,
            stepLabel: "Tahap 2",
            title: "Pemeriksaan BPS",
            desc:
                s === 2
                    ? isSedangDiperiksa
                        ? "Sedang diverifikasi petugas"
                        : "Dalam antrean verifikasi"
                    : s > 2
                      ? "Pemeriksaan selesai"
                      : "Menunggu giliran",
            statusLabel:
                s === 2
                    ? isSedangDiperiksa
                        ? "Sedang Diperiksa"
                        : "Dalam Antrean"
                    : s > 2
                      ? "Selesai"
                      : "Menunggu",
            isDone: s > 2,
            isActive: s === 2,
            iconBg:
                s === 2
                    ? isSedangDiperiksa
                        ? "bg-blue-50 text-blue-600 border-blue-200"
                        : "bg-amber-50 text-amber-600 border-amber-200"
                    : s > 2
                      ? "bg-blue-50 text-blue-600 border-blue-100"
                      : "bg-slate-100 text-slate-400 border-slate-200",
            tagBg:
                s === 2
                    ? isSedangDiperiksa
                        ? "bg-blue-50 text-blue-700 border-blue-200"
                        : "bg-amber-50 text-amber-700 border-amber-200"
                    : s > 2
                      ? "bg-blue-50 text-blue-700 border-blue-200"
                      : "bg-slate-100 text-slate-500 border-slate-200",
            dotColor:
                s === 2
                    ? isSedangDiperiksa
                        ? "bg-blue-500 animate-pulse"
                        : "bg-amber-500"
                    : s > 2
                      ? "bg-blue-500"
                      : "bg-slate-300",
        },
        {
            num: 3,
            stepLabel: "Tahap 3",
            title: "Hasil Evaluasi",
            desc: isPerluRevisi
                ? "Ditemukan catatan revisi"
                : s > 3
                  ? "Format sesuai pedoman"
                  : "Menunggu hasil verifikasi",
            statusLabel: isPerluRevisi
                ? "Perlu Revisi"
                : s > 3
                  ? "Lolos Evaluasi"
                  : "Belum Dievaluasi",
            isDone: s > 3,
            isActive: s === 3,
            isWarning: isPerluRevisi,
            iconBg: isPerluRevisi
                ? "bg-rose-50 text-rose-600 border-rose-200"
                : s > 3
                  ? "bg-emerald-50 text-emerald-600 border-emerald-100"
                  : "bg-slate-100 text-slate-400 border-slate-200",
            tagBg: isPerluRevisi
                ? "bg-rose-50 text-rose-700 border-rose-200/80"
                : s > 3
                  ? "bg-emerald-50 text-emerald-700 border-emerald-200/80"
                  : "bg-slate-100 text-slate-500 border-slate-200",
            dotColor: isPerluRevisi
                ? "bg-rose-500"
                : s > 3
                  ? "bg-emerald-500"
                  : "bg-slate-300",
        },
        {
            num: 4,
            stepLabel: "Tahap 4",
            title: "Publikasi Disetujui",
            desc: isSelesai
                ? "Lolos siap rilis resmi"
                : "Persetujuan final naskah",
            statusLabel: isSelesai ? "Siap Rilis" : "Belum Selesai",
            isDone: isSelesai,
            isActive: false,
            iconBg: isSelesai
                ? "bg-emerald-50 text-emerald-600 border-emerald-200"
                : "bg-slate-100 text-slate-400 border-slate-200",
            tagBg: isSelesai
                ? "bg-emerald-50 text-emerald-700 border-emerald-200/80"
                : "bg-slate-100 text-slate-500 border-slate-200",
            dotColor: isSelesai ? "bg-emerald-500" : "bg-slate-300",
        },
    ];
});

// Helper: extract version number from id string like "v1" -> 1
const getVersionNumber = (ver: VersiDokumen): string => {
    return String(ver.id).replace("v", "");
};

// Actions
const confirmDeleteVersion = (ver: VersiDokumen) => {
    versionToDelete.value = ver;
    showDeleteConfirmModal.value = true;
};

const executeDeleteVersion = () => {
    if (!versionToDelete.value) return;
    const versionNum = getVersionNumber(versionToDelete.value);

    router.delete(`/applicant/dokumen/${docData.value.id}/versi/${versionNum}`, {
        onSuccess: () => {
            selectedVersionIndex.value = 0;
            showDeleteConfirmModal.value = false;
            versionToDelete.value = null;
        },
        onError: () => {
            showDeleteConfirmModal.value = false;
            versionToDelete.value = null;
        },
    });
};

const openEditModal = () => {
    editSuccess.value = false;
    showEditModal.value = true;
};

const handleSaveEdit = (payload: { file: File | null; notes: string }) => {
    isSubmittingEdit.value = true;
    const versionNum = getVersionNumber(currentVersion.value);

    const data: Record<string, any> = {
        _method: "PUT",
        keterangan: payload.notes,
    };
    if (payload.file) {
        data.file = payload.file;
    }

    router.post(`/applicant/dokumen/${docData.value.id}/versi/${versionNum}`, data, {
        forceFormData: true,
        onSuccess: () => {
            isSubmittingEdit.value = false;
            editSuccess.value = true;
            setTimeout(() => {
                showEditModal.value = false;
                editSuccess.value = false;
            }, 800);
        },
        onError: () => {
            isSubmittingEdit.value = false;
        },
    });
};

const openUploadModal = () => {
    uploadErrorMessage.value = null;
    uploadSuccess.value = false;
    showUploadModal.value = true;
};

const handleUploadRevisi = (payload: { file: File; notes: string }) => {
    uploadErrorMessage.value = null;
    isSubmittingUpload.value = true;

    router.post(
        `/applicant/dokumen/${docData.value.id}/revisi`,
        {
            file: payload.file,
            keterangan: payload.notes || "Versi perbaikan diajukan oleh pengaju.",
        },
        {
            forceFormData: true,
            onSuccess: () => {
                isSubmittingUpload.value = false;
                uploadSuccess.value = true;
                uploadErrorMessage.value = null;
                selectedVersionIndex.value = 0;
                setTimeout(() => {
                    showUploadModal.value = false;
                    uploadSuccess.value = false;
                }, 1000);
            },
            onError: (errs) => {
                isSubmittingUpload.value = false;
                const message =
                    errs?.file ||
                    errs?.keterangan ||
                    (Object.values(errs || {})[0] as string) ||
                    "Gagal mengunggah naskah revisi. Silakan periksa kembali berkas Anda.";
                uploadErrorMessage.value = message;
            },
        }
    );
};

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("upload") === "true" && canUploadRevision.value) {
        openUploadModal();
    }
});
</script>

<template>
    <Head :title="`Detail: ${docData.docCode} - BPS`" />

    <!-- Outer Page Wrapper -->
    <div class="flex h-full flex-1 flex-col gap-3.5 sm:gap-5 p-3 sm:p-4 md:p-6 w-full">
        <!-- Header -->
        <DokumenDetailHeader
            :doc-data="docData"
            :current-version="currentVersion"
            :can-upload-revision="canUploadRevision"
        />

        <div class="rounded-xl sm:rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden w-full">
            <!-- Stepper Progress Bar -->
            <DokumenDetailStepper
                :current-version="currentVersion"
                :step-status="stepStatus"
                :steps="steps"
            />

            <!-- Directive Status Banner (Melintasi seluruh card sampai ujung kanan) -->
            <DokumenDetailStatusBanner
                :current-version="currentVersion"
            />

            <!-- Body 2-Column Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80">
                <!-- Left 2 Cols: Active Version Detail Card -->
                <div class="lg:col-span-2">
                    <DokumenDetailActiveCard
                        :doc-data="docData"
                        :current-version="currentVersion"
                        :get-status-badge="getStatusBadge"
                        :can-edit-or-delete="canEditOrDelete"
                        :get-version-number="getVersionNumber"
                        @open-edit-modal="openEditModal"
                        @confirm-delete-version="confirmDeleteVersion"
                    />
                </div>

                <!-- Right 1 Col: Version History List -->
                <div class="lg:col-span-1">
                    <DokumenDetailVersionList
                        :doc-data="docData"
                        :selected-version-index="selectedVersionIndex"
                        :can-upload-revision="canUploadRevision"
                        :get-status-badge="getStatusBadge"
                        @update:selected-version-index="selectedVersionIndex = $event"
                        @open-upload-modal="openUploadModal"
                    />
                </div>
            </div>
        </div>

        <!-- Sticky Mobile Actions -->
        <div
            v-if="
                currentVersion.status === 'Perlu Perbaikan' ||
                currentVersion.status === 'Selesai' ||
                canUploadRevision
            "
            class="sm:hidden flex flex-col gap-2 pt-1 pb-4"
        >
            <Button
                v-if="
                    currentVersion.status === 'Perlu Perbaikan' ||
                    currentVersion.status === 'Selesai'
                "
                size="lg"
                class="w-full h-10 gap-2 rounded-xl bg-[#02549a] text-xs font-semibold text-white shadow-sm hover:bg-[#01417a]"
                as-child
            >
                <Link
                    :href="`/applicant/dokumen/${docData.id}/hasil?versi=${currentVersion.versi}`"
                >
                    <FileCheck2 class="h-4 w-4" />
                    <span>Hasil Pemeriksaan ({{ currentVersion.versi }})</span>
                </Link>
            </Button>

            <Button
                v-if="canUploadRevision"
                size="lg"
                class="w-full h-10 gap-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50 shadow-2xs cursor-pointer"
                @click="openUploadModal"
            >
                <Upload class="h-4 w-4 text-slate-700" />
                <span>Unggah Revisi Baru</span>
            </Button>
        </div>

        <!-- Modals -->
        <DokumenDetailUploadModal
            :show="showUploadModal"
            :doc-code="docData.docCode"
            :next-version="`v${docData.riwayat_versi.length + 1}`"
            :is-submitting="isSubmittingUpload"
            :success="uploadSuccess"
            :error-message="uploadErrorMessage"
            @close="showUploadModal = false"
            @submit="handleUploadRevisi"
        />

        <DokumenDetailEditModal
            :show="showEditModal"
            :current-version="currentVersion"
            :is-submitting="isSubmittingEdit"
            :success="editSuccess"
            @close="showEditModal = false"
            @save="handleSaveEdit"
        />

        <DokumenDetailDeleteModal
            :show="showDeleteConfirmModal"
            :version-to-delete="versionToDelete"
            @close="showDeleteConfirmModal = false"
            @confirm="executeDeleteVersion"
        />
    </div>
</template>
