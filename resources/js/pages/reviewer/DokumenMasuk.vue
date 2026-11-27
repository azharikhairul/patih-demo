<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    Eye,
    Inbox,
    Info,
    Loader2,
    RefreshCw,
    RotateCcw,
    Search,
    SearchX,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

export interface VersiDokumen {
    id?: number;
    versi: string;
    nama_file: string;
    halaman: string;
    ukuran: string;
    waktu_upload: string;
    pemeriksa?: string;
    pemeriksa_email?: string;
    is_aktif?: boolean;
}

export interface MetadataPDF {
    jumlah_halaman: string;
    ukuran_file: string;
    judul_metadata: string;
    penulis: string;
    format: string;
}

export interface DokumenMasuk {
    id: string | number;
    docCode: string;
    judul: string;
    kategori: string;
    pengaju: string;
    pengaju_email: string;
    instansi: string;
    versi: string;
    pemeriksa?: string;
    pemeriksa_email?: string;
    halaman: number | string;
    ukuranFile: string;
    status:
        | 'Menunggu Pemeriksaan'
        | 'Sedang Diperiksa'
        | 'Menunggu Verifikasi'
        | 'Perlu Perbaikan'
        | 'Selesai';
    tanggal_masuk: string;
    keterangan: string;
    sesuai: number;
    tidak_sesuai: number;
    verifikasi: number;
    metadata: MetadataPDF;
    riwayat_versi: VersiDokumen[];
}

const props = defineProps<{
    documents: DokumenMasuk[];
}>();

const daftarDokumen = computed(() => props.documents || []);

const searchQuery = ref('');
const statusFilter = ref('Semua');
const pengajuFilter = ref('Semua');
const isRefreshing = ref(false);

const daftarPengaju = computed(() => {
    const list: string[] = [];
    daftarDokumen.value.forEach((doc) => {
        if (doc.pengaju && !list.includes(doc.pengaju)) {
            list.push(doc.pengaju);
        }
    });
    return list;
});

const filteredDokumen = computed(() => {
    return daftarDokumen.value.filter((doc) => {
        const query = searchQuery.value.trim().toLowerCase();
        const matchSearch =
            !query ||
            (doc.judul && doc.judul.toLowerCase().includes(query)) ||
            (doc.pengaju && doc.pengaju.toLowerCase().includes(query)) ||
            String(doc.id).toLowerCase().includes(query) ||
            (doc.docCode && doc.docCode.toLowerCase().includes(query));

        const matchStatus =
            statusFilter.value === 'Semua' || doc.status === statusFilter.value;
        const matchPengaju =
            pengajuFilter.value === 'Semua' ||
            doc.pengaju === pengajuFilter.value;

        return matchSearch && matchStatus && matchPengaju;
    });
});

const resetFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'Semua';
    pengajuFilter.value = 'Semua';
};

const refreshPage = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['documents'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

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

const truncateText = (text: string, maxLength: number = 42) => {
    if (!text) return '';
    return text.length > maxLength
        ? text.slice(0, maxLength).trim() + '...'
        : text;
};
</script>

<template>
    <Head title="Dokumen Masuk Pemeriksaan" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                        Dokumen Masuk Pemeriksaan
                    </h1>
                    <span
                        class="inline-flex items-center rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-semibold text-neutral-700"
                    >
                        {{ daftarDokumen.length }} Dokumen
                    </span>
                </div>
                <p class="mt-1 text-sm text-neutral-500">
                    Daftar seluruh dokumen publikasi yang masuk untuk diperiksa dan diverifikasi
                </p>
            </div>

            <!-- Action header button -->
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 border-neutral-200 bg-white px-3 text-xs font-medium text-neutral-700 shadow-2xs hover:bg-neutral-50 hover:text-neutral-900"
                    :disabled="isRefreshing"
                    @click="refreshPage"
                >
                    <RefreshCw
                        class="h-3.5 w-3.5 text-neutral-500"
                        :class="{ 'animate-spin': isRefreshing }"
                    />
                    <span>{{ isRefreshing ? 'Memperbarui...' : 'Segarkan' }}</span>
                </Button>
            </div>
        </div>

        <!-- Filter Card -->
        <Card class="border-neutral-200/80 shadow-2xs">
            <CardHeader class="pb-3">
                <div
                    class="flex flex-col justify-between gap-3 md:flex-row md:items-center"
                >
                    <div class="relative max-w-md flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                        />
                        <Input
                            v-model="searchQuery"
                            :disabled="daftarDokumen.length === 0"
                            placeholder="Cari judul dokumen atau pengaju..."
                            class="h-9 rounded-lg border-neutral-200 pr-4 pl-9 text-xs shadow-2xs focus-visible:ring-[#02549a] disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <select
                            v-model="statusFilter"
                            :disabled="daftarDokumen.length === 0"
                            class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400"
                        >
                            <option value="Semua">Semua Status</option>
                            <option value="Menunggu Pemeriksaan">
                                Menunggu Pemeriksaan
                            </option>
                            <option value="Sedang Diperiksa">
                                Sedang Diperiksa
                            </option>
                            <option value="Perlu Perbaikan">
                                Perlu Perbaikan
                            </option>
                            <option value="Selesai">Selesai</option>
                        </select>
                        <select
                            v-model="pengajuFilter"
                            :disabled="daftarDokumen.length === 0"
                            class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400"
                        >
                            <option value="Semua">Semua Pengaju</option>
                            <option
                                v-for="pengaju in daftarPengaju"
                                :key="pengaju"
                                :value="pengaju"
                            >
                                {{ pengaju }}
                            </option>
                        </select>
                        <Button
                            v-if="
                                searchQuery ||
                                statusFilter !== 'Semua' ||
                                pengajuFilter !== 'Semua'
                            "
                            variant="ghost"
                            size="sm"
                            class="h-9 text-xs text-neutral-600 hover:text-neutral-900"
                            @click="resetFilters"
                        >
                            <RotateCcw class="mr-1 h-3.5 w-3.5" /> Reset
                        </Button>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-neutral-200 bg-neutral-50 font-semibold text-neutral-600"
                            >
                                <th class="min-w-[240px] px-4 py-3">Judul</th>
                                <th class="min-w-[150px] px-4 py-3">
                                    Pihak Pengaju
                                </th>
                                <th class="min-w-[80px] px-4 py-3">Versi</th>
                                <th class="min-w-[150px] px-4 py-3">Pemeriksa</th>
                                <th class="min-w-[130px] px-4 py-3">Status</th>
                                <th class="min-w-[140px] px-4 py-3">
                                    Tanggal Pengajuan
                                </th>
                                <th class="min-w-[100px] px-4 py-3 text-right">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <!-- Empty State -->
                            <tr v-if="filteredDokumen.length === 0">
                                <td colspan="7" class="px-4 py-16 text-center">
                                    <Inbox class="mx-auto h-10 w-10 text-neutral-300" />
                                    <p class="mt-3 text-sm font-semibold text-neutral-500">
                                        {{ daftarDokumen.length === 0 ? 'Belum ada dokumen masuk' : 'Dokumen tidak ditemukan' }}
                                    </p>
                                    <p class="mt-1 text-xs text-neutral-400">
                                        {{ daftarDokumen.length === 0
                                            ? 'Dokumen yang diajukan oleh pengaju akan muncul di sini.'
                                            : 'Coba ubah kata kunci pencarian atau filter yang digunakan.' }}
                                    </p>
                                    <Button
                                        v-if="searchQuery || statusFilter !== 'Semua' || pengajuFilter !== 'Semua'"
                                        variant="outline"
                                        size="sm"
                                        class="mt-4 h-8 text-xs"
                                        @click="resetFilters"
                                    >
                                        <RotateCcw class="mr-1.5 h-3 w-3" />
                                        Reset Filter
                                    </Button>
                                </td>
                            </tr>
                            <tr
                                v-for="doc in filteredDokumen"
                                :key="doc.id"
                                class="transition-colors hover:bg-neutral-50/80"
                            >
                                <td class="px-4 py-3">
                                    <div class="min-w-0">
                                        <Link
                                            :href="`/reviewer/dokumen/${doc.id}`"
                                            :title="doc.judul"
                                            class="block max-w-sm overflow-hidden leading-snug font-semibold text-ellipsis whitespace-nowrap text-neutral-900 transition-colors hover:text-blue-600"
                                        >
                                            {{ truncateText(doc.judul, 45) }}
                                        </Link>
                                        <div
                                            class="mt-0.5 font-mono text-[11px] text-neutral-400"
                                        >
                                            {{ doc.id }} •
                                            {{ doc.kategori }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-neutral-800">
                                        {{ doc.pengaju }}
                                    </div>
                                    <div class="text-[11px] text-neutral-400">
                                        {{ doc.instansi }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded bg-neutral-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-neutral-700"
                                    >
                                        {{ doc.versi }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        v-if="doc.pemeriksa && doc.pemeriksa !== 'Belum diperiksa'"
                                        class="flex items-center gap-1.5"
                                    >
                                        <span
                                            class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-sky-100 text-[10px] font-bold text-sky-700"
                                        >
                                            {{ doc.pemeriksa.charAt(0).toUpperCase() }}
                                        </span>
                                        <div class="min-w-0">
                                            <span
                                                class="font-medium text-neutral-800 truncate block max-w-[130px]"
                                                :title="doc.pemeriksa"
                                            >
                                                {{ doc.pemeriksa }}
                                            </span>
                                            <span
                                                v-if="doc.riwayat_versi && doc.riwayat_versi.length > 1"
                                                class="text-[10px] text-neutral-400 block"
                                            >
                                                {{ doc.riwayat_versi.length }} versi naskah
                                            </span>
                                        </div>
                                    </div>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 text-[11px] text-neutral-400 italic"
                                    >
                                        Belum diperiksa
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                            getStatusClass(doc.status),
                                        ]"
                                    >
                                        <component
                                            :is="getStatusIcon(doc.status)"
                                            :class="[
                                                'h-3 w-3',
                                                doc.status === 'Sedang Diperiksa'
                                                    ? 'animate-spin'
                                                    : '',
                                            ]"
                                        />
                                        {{ doc.status }}
                                    </span>
                                </td>
                                <td
                                    class="px-4 py-3 font-mono text-[11px] whitespace-nowrap text-neutral-500"
                                >
                                    {{ doc.tanggal_masuk }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap"
                                >
                                    <div class="flex items-center justify-end">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            class="h-7 px-2.5 text-[11px] hover:bg-neutral-100"
                                            as-child
                                        >
                                            <Link
                                                :href="`/reviewer/dokumen/${doc.id}`"
                                            >
                                                <Eye class="mr-1 h-3 w-3" />
                                                Detail
                                            </Link>
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
