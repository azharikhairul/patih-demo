<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    Clock,
    Eye,
    FileCheck2,
    FileUp,
    FolderOpen,
    Info,
    Loader2,
    Plus,
    RotateCcw,
    Search,
    SearchX,
    Upload,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

interface DokumenSaya {
    id: string | number;
    docCode: string;
    judul: string;
    versi: string;
    halaman: number;
    ukuran: string;
    tanggal_ajukan: string;
    tanggal_update: string;
    status:
        | 'Menunggu Pemeriksaan'
        | 'Sedang Diperiksa'
        | 'Perlu Perbaikan'
        | 'Selesai';
    pemeriksa?: string;
}

// Props dari backend controller
const props = defineProps<{
    documents?: DokumenSaya[];
}>();

const searchQuery = ref('');
const filterStatus = ref('semua');

// Gunakan data dari backend jika tersedia
const dokumenList = computed(() => props.documents ?? []);


const filteredDokumen = computed(() => {
    let list = dokumenList.value;
    if (filterStatus.value !== 'semua') {
        list = list.filter((d) => d.status === filterStatus.value);
    }
    const q = searchQuery.value.toLowerCase().trim();
    if (q) {
        list = list.filter(
            (d) =>
                (d.judul && d.judul.toLowerCase().includes(q)) ||
                (d.docCode && d.docCode.toLowerCase().includes(q)) ||
                String(d.id).toLowerCase().includes(q),
        );
    }
    return list;
});

const resetFilters = () => {
    searchQuery.value = '';
    filterStatus.value = 'semua';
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

const statusFilters = [
    { label: 'Semua', value: 'semua' },
    { label: 'Menunggu', value: 'Menunggu Pemeriksaan' },
    { label: 'Diperiksa', value: 'Sedang Diperiksa' },
    { label: 'Perbaikan', value: 'Perlu Perbaikan' },
    { label: 'Selesai', value: 'Selesai' },
];
</script>

<template>
    <Head title="Dokumen Saya" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900">
                    Dokumen Saya
                </h1>
                <p class="text-sm text-neutral-500">
                    Kelola dan pantau seluruh dokumen publikasi yang telah Anda
                    ajukan
                </p>
            </div>
            <Button
                size="sm"
                class="shrink-0 gap-1.5 bg-[#02549a] text-xs font-bold text-white hover:bg-[#01417a]"
                as-child
            >
                <Link href="/applicant/ajukan">
                    <FileUp class="h-3.5 w-3.5" />
                    Ajukan Dokumen Baru
                </Link>
            </Button>
        </div>

        <!-- Filters & Search -->
        <Card class="border-neutral-200/80 shadow-2xs">
            <CardContent class="p-4">
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Status Filters -->
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="f in statusFilters"
                            :key="f.value"
                            @click="filterStatus = f.value"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-medium transition-all"
                            :class="
                                filterStatus === f.value
                                    ? 'bg-[#02549a] text-white shadow-2xs'
                                    : 'bg-neutral-100 text-neutral-600 hover:bg-neutral-200'
                            "
                        >
                            {{ f.label }}
                        </button>
                    </div>

                    <!-- Search -->
                    <div class="relative w-full sm:w-64">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400"
                        />
                        <Input
                            v-model="searchQuery"
                            placeholder="Cari dokumen..."
                            class="h-8.5 rounded-lg border-neutral-200 pr-3 pl-8 text-xs shadow-2xs focus-visible:ring-[#02549a]"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Documents Table -->
        <Card class="border-neutral-200/80 shadow-2xs">
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr
                                class="border-b border-neutral-200/80 bg-neutral-50/60"
                            >
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Kode Dokumen
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Judul Publikasi
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Versi
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Pemeriksa
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Tanggal Ajukan
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Status
                                </th>
                                <th
                                    class="px-4 py-3 text-center text-[11px] font-bold tracking-wider text-neutral-500 uppercase"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            <tr
                                v-for="doc in filteredDokumen"
                                :key="doc.id"
                                class="transition-colors hover:bg-neutral-50/60"
                            >
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded border border-neutral-200 bg-neutral-100 px-2 py-0.5 font-mono text-[11px] font-bold text-neutral-900"
                                    >
                                        {{ doc.docCode }}
                                    </span>
                                </td>
                                <td class="max-w-xs px-4 py-3">
                                    <Link
                                        :href="`/applicant/dokumen/${doc.id}`"
                                        class="block truncate text-xs font-bold text-neutral-900 transition-colors hover:text-blue-600"
                                    >
                                        {{ doc.judul }}
                                    </Link>
                                    <p
                                        class="mt-0.5 text-[11px] text-neutral-500"
                                    >
                                        {{ doc.halaman }} Halaman •
                                        {{ doc.ukuran }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded border border-neutral-200 bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-neutral-800"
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
                                        <span
                                            class="font-medium text-xs text-neutral-800 truncate max-w-[130px]"
                                            :title="doc.pemeriksa"
                                        >
                                            {{ doc.pemeriksa }}
                                        </span>
                                    </div>
                                    <span
                                        v-else
                                        class="text-[11px] text-neutral-400 italic"
                                    >
                                        Belum diperiksa
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs text-neutral-600">
                                        {{ doc.tanggal_ajukan }}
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
                                                doc.status ===
                                                'Sedang Diperiksa'
                                                    ? 'animate-spin'
                                                    : '',
                                            ]"
                                        />
                                        {{ doc.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div
                                        class="flex items-center justify-center gap-1.5"
                                    >
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            class="h-7 gap-1 border-neutral-300 px-2 text-[11px] text-neutral-800 hover:bg-neutral-100"
                                            title="Hasil Pemeriksaan"
                                            as-child
                                        >
                                            <Link
                                                :href="`/applicant/dokumen/${doc.id}/hasil`"
                                            >
                                                <FileCheck2 class="h-3 w-3" />
                                                Hasil
                                            </Link>
                                        </Button>
                                        <Button
                                            size="sm"
                                            class="h-7 gap-1 bg-[#02549a] px-2.5 text-[11px] text-white hover:bg-[#01417a]"
                                            as-child
                                        >
                                            <Link
                                                :href="`/applicant/dokumen/${doc.id}`"
                                            >
                                                <Eye class="h-3 w-3" />
                                                Detail
                                            </Link>
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <!-- Empty State -->
                            <tr v-if="filteredDokumen.length === 0">
                                <td colspan="6" class="px-4 py-16 text-center">
                                    <FolderOpen class="mx-auto h-10 w-10 text-neutral-300" />
                                    <p class="mt-3 text-sm font-semibold text-neutral-500">
                                        {{ dokumenList.length === 0 ? 'Belum ada dokumen' : 'Dokumen tidak ditemukan' }}
                                    </p>
                                    <p class="mt-1 text-xs text-neutral-400">
                                        {{ dokumenList.length === 0
                                            ? 'Ajukan dokumen publikasi untuk mulai proses pemeriksaan.'
                                            : 'Coba ubah kata kunci pencarian atau filter yang digunakan.' }}
                                    </p>
                                    <div class="mt-4 flex items-center justify-center gap-2">
                                        <Button
                                            v-if="searchQuery || filterStatus !== 'semua'"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 text-xs"
                                            @click="resetFilters"
                                        >
                                            <RotateCcw class="mr-1.5 h-3 w-3" />
                                            Reset Filter
                                        </Button>
                                        <Button
                                            v-if="dokumenList.length === 0"
                                            size="sm"
                                            class="h-8 gap-1 bg-[#02549a] text-xs text-white hover:bg-[#01417a]"
                                            as-child
                                        >
                                            <Link href="/applicant/ajukan">
                                                <FileUp class="h-3.5 w-3.5" />
                                                Ajukan Dokumen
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
