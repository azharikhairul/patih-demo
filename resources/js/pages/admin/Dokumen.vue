<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { DokumenDetail } from '@/data/mockAdminDokumenData';
import AdminDokumenTable from '@/components/admin/dokumen/AdminDokumenTable.vue';
import AdminDokumenDetailModal from '@/components/admin/dokumen/AdminDokumenDetailModal.vue';

const props = defineProps<{
    daftarDokumen?: DokumenDetail[];
}>();

// State
const isRefreshing = ref(false);
const searchQuery = ref('');
const statusFilter = ref<string>('Semua');

// Data Dokumen Publikasi BPS dari Backend Real
const daftarDokumen = computed<DokumenDetail[]>(() => props.daftarDokumen ?? []);

const refreshData = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['daftarDokumen'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const dokumenFiltered = computed(() => {
    return daftarDokumen.value.filter((doc) => {
        const query = searchQuery.value.toLowerCase().trim();
        const matchesSearch =
            !query ||
            doc.judul.toLowerCase().includes(query) ||
            doc.docCode.toLowerCase().includes(query) ||
            doc.insCode.toLowerCase().includes(query) ||
            doc.pengaju.toLowerCase().includes(query);

        const matchesStatus =
            statusFilter.value === 'Semua' ||
            doc.status === statusFilter.value ||
            (statusFilter.value === 'Memerlukan Perbaikan' && doc.status === 'Perlu Perbaikan') ||
            (statusFilter.value === 'Perlu Perbaikan' && doc.status === 'Memerlukan Perbaikan');

        return matchesSearch && matchesStatus;
    });
});

const resetFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'Semua';
};

// Modal Detail Inspection State
const selectedDoc = ref<DokumenDetail | null>(null);
const isDetailOpen = ref(false);

const openDetailModal = (doc: DokumenDetail) => {
    selectedDoc.value = doc;
    isDetailOpen.value = true;
};

const getStatusBadgeClass = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Sedang Diperiksa':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Memerlukan Perbaikan':
        case 'Perlu Perbaikan':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'Selesai':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:
            return 'bg-neutral-100 text-neutral-600 border-neutral-200';
    }
};
</script>

<template>
    <Head title="Monitoring Pemeriksaan & Master Dokumen" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                        Monitoring Pemeriksaan Dokumen
                    </h1>
                    <span
                        class="inline-flex items-center rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-neutral-700"
                    >
                        {{ daftarDokumen.length }} Dokumen
                    </span>
                </div>
                <p class="mt-1 text-sm text-neutral-500">
                    Daftar seluruh publikasi yang diajukan beserta rincian evaluasi aturan BPS
                </p>
            </div>

            <!-- Action header button -->
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 border-neutral-200 bg-white px-3 text-xs font-medium text-neutral-700 shadow-2xs hover:bg-neutral-50 hover:text-neutral-900"
                    :disabled="isRefreshing"
                    @click="refreshData"
                >
                    <RefreshCw
                        class="h-3.5 w-3.5 text-neutral-500"
                        :class="{ 'animate-spin': isRefreshing }"
                    />
                    <span>{{ isRefreshing ? 'Memperbarui...' : 'Segarkan' }}</span>
                </Button>
            </div>
        </div>

        <!-- Filter & Table Card Component -->
        <AdminDokumenTable
            :search-query="searchQuery"
            :status-filter="statusFilter"
            :items="dokumenFiltered"
            :get-status-badge-class="getStatusBadgeClass"
            @update:search-query="searchQuery = $event"
            @update:status-filter="statusFilter = $event"
            @reset-filters="resetFilters"
            @open-detail="openDetailModal"
        />

        <!-- Dialog Modal Detail Hasil Pemeriksaan Component -->
        <AdminDokumenDetailModal
            :open="isDetailOpen"
            :doc="selectedDoc"
            :get-status-badge-class="getStatusBadgeClass"
            @update:open="isDetailOpen = $event"
        />
    </div>
</template>
