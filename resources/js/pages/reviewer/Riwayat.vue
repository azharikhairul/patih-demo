<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Loader2, RefreshCw, RotateCcw } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { RiwayatInspeksi } from '@/data/mockRiwayatData';
import RiwayatFilterTable from '@/components/reviewer/riwayat/RiwayatFilterTable.vue';
import RiwayatDetailModal from '@/components/reviewer/riwayat/RiwayatDetailModal.vue';

const props = defineProps<{
    riwayat?: RiwayatInspeksi[];
}>();

const isRefreshing = ref(false);
const searchQuery = ref('');
const statusFilter = ref('Semua');
const showDetailModal = ref(false);
const selectedDetailItem = ref<RiwayatInspeksi | null>(null);

const riwayatList = computed<RiwayatInspeksi[]>(() => props.riwayat ?? []);

const openDetailModal = (item: RiwayatInspeksi) => {
    selectedDetailItem.value = item;
    showDetailModal.value = true;
};

const refreshData = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['riwayat'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const filteredRiwayat = computed(() => {
    return riwayatList.value.filter((item) => {
        const query = searchQuery.value.toLowerCase().trim();
        const matchSearch =
            !query ||
            item.judul.toLowerCase().includes(query) ||
            item.pengaju.toLowerCase().includes(query) ||
            item.docCode.toLowerCase().includes(query) ||
            item.id.toLowerCase().includes(query);
        const matchStatus =
            statusFilter.value === 'Semua' ||
            item.status === statusFilter.value;
        return matchSearch && matchStatus;
    });
});

const getStatusClass = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'Sedang Diperiksa':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Perlu Perbaikan':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        case 'Selesai':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:
            return 'bg-neutral-100 text-neutral-600 border-neutral-200';
    }
};

const getStatusIcon = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return Clock;
        case 'Sedang Diperiksa':
            return Loader2;
        case 'Perlu Perbaikan':
            return RotateCcw;
        case 'Selesai':
            return CheckCircle2;
        default:
            return Clock;
    }
};
</script>

<template>
    <Head title="Riwayat Pemeriksaan" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                        Hasil & Riwayat Pemeriksaan
                    </h1>
                    <span
                        class="inline-flex items-center rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-neutral-700"
                    >
                        {{ riwayatList.length }} Dokumen
                    </span>
                </div>
                <p class="mt-1 text-sm text-neutral-500">
                    Daftar seluruh dokumen yang telah diperiksa beserta detail temuan dan riwayat versi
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

        <!-- Filter & Table Component -->
        <RiwayatFilterTable
            :search-query="searchQuery"
            :status-filter="statusFilter"
            :items="filteredRiwayat"
            :get-status-class="getStatusClass"
            :get-status-icon="getStatusIcon"
            @update:search-query="searchQuery = $event"
            @update:status-filter="statusFilter = $event"
            @open-detail="openDetailModal"
        />

        <!-- Modal Hasil Pemeriksaan Dokumen -->
        <RiwayatDetailModal
            :open="showDetailModal"
            :item="selectedDetailItem"
            :get-status-class="getStatusClass"
            :get-status-icon="getStatusIcon"
            @update:open="showDetailModal = $event"
        />
    </div>
</template>
