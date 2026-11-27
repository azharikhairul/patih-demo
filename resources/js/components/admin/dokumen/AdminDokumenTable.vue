<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Download,
    Eye,
    FileCheck,
    FileText,
    Inbox,
    Loader2,
    RotateCcw,
    Search,
    SearchX,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { DokumenDetail } from '@/data/mockAdminDokumenData';

defineProps<{
    searchQuery: string;
    statusFilter: string;
    items: DokumenDetail[];
    getStatusBadgeClass: (status: string) => string;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:statusFilter', val: string): void;
    (e: 'resetFilters'): void;
    (e: 'openDetail', doc: DokumenDetail): void;
}>();

const getStatusIcon = (status: string) => {
    switch (status) {
        case 'Menunggu Pemeriksaan':
            return Clock;
        case 'Sedang Diperiksa':
            return Loader2;
        case 'Memerlukan Perbaikan':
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
    <Card class="border-neutral-200/80 shadow-2xs">
        <CardHeader class="pb-3">
            <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                <div class="relative max-w-md flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-neutral-400"
                    />
                    <Input
                        :model-value="searchQuery"
                        @update:model-value="emit('update:searchQuery', String($event))"
                        placeholder="Cari judul dokumen, nomor, atau pengaju..."
                        class="h-9 rounded-lg border-neutral-200 pr-4 pl-9 text-xs shadow-2xs focus-visible:ring-[#02549a]"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <select
                        :value="statusFilter"
                        @change="emit('update:statusFilter', ($event.target as HTMLSelectElement).value)"
                        class="flex h-9 rounded-lg border border-neutral-200 bg-white px-3 py-1 text-xs font-medium text-neutral-700 shadow-2xs transition-colors focus:border-[#02549a] focus:outline-hidden"
                    >
                        <option value="Semua">Semua Status</option>
                        <option value="Menunggu Pemeriksaan">Menunggu Pemeriksaan</option>
                        <option value="Sedang Diperiksa">Sedang Diperiksa</option>
                        <option value="Perlu Perbaikan">Perlu Perbaikan</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                    <Button
                        v-if="searchQuery || statusFilter !== 'Semua'"
                        variant="ghost"
                        size="sm"
                        class="h-9 text-xs text-neutral-600 hover:text-neutral-900"
                        @click="emit('resetFilters')"
                    >
                        <RotateCcw class="mr-1 h-3.5 w-3.5" /> Reset
                    </Button>
                </div>
            </div>
        </CardHeader>
        <CardContent>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-neutral-200 bg-neutral-50 font-semibold text-neutral-600">
                            <th class="px-3 py-3">Kode & Judul Dokumen</th>
                            <th class="px-3 py-3">Pihak Pengaju</th>
                            <th class="px-3 py-3">Detail File</th>
                            <th class="px-3 py-3">Tanggal Diterima</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3 text-right">Temuan</th>
                            <th class="px-3 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <!-- Empty State -->
                        <tr v-if="items.length === 0">
                            <td colspan="7" class="px-4 py-16 text-center">
                                <Inbox class="mx-auto h-10 w-10 text-neutral-300" />
                                <p class="mt-3 text-sm font-semibold text-neutral-500">
                                    {{ (searchQuery || statusFilter !== 'Semua') ? 'Dokumen tidak ditemukan' : 'Belum ada dokumen' }}
                                </p>
                                <p class="mt-1 text-xs text-neutral-400">
                                    {{ (searchQuery || statusFilter !== 'Semua')
                                        ? 'Coba ubah kata kunci pencarian atau filter yang digunakan.'
                                        : 'Belum ada dokumen publikasi yang tersimpan dalam sistem.' }}
                                </p>
                                <Button
                                    v-if="searchQuery || statusFilter !== 'Semua'"
                                    variant="outline"
                                    size="sm"
                                    class="mt-4 h-8 text-xs"
                                    @click="emit('resetFilters')"
                                >
                                    <RotateCcw class="mr-1.5 h-3 w-3" />
                                    Reset Filter
                                </Button>
                            </td>
                        </tr>
                        <tr
                            v-for="doc in items"
                            :key="doc.id"
                            class="transition-colors hover:bg-neutral-50/80"
                        >
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    <FileText class="h-4 w-4 shrink-0 text-neutral-400" />
                                    <div>
                                        <div class="font-semibold text-neutral-900">
                                            {{ doc.judul }}
                                        </div>
                                        <div class="font-mono text-[11px] text-neutral-400">
                                            {{ doc.insCode }} ({{ doc.docCode }}) • Versi {{ doc.versi }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-medium text-neutral-800">{{ doc.pengaju }}</div>
                                <div class="text-[11px] text-neutral-400">{{ doc.instansi }}</div>
                            </td>
                            <td class="px-3 py-3 font-mono text-neutral-600">
                                {{ doc.jumlah_halaman }} Hal • {{ doc.ukuran_file }}
                            </td>
                            <td class="px-3 py-3 text-neutral-500">
                                {{ doc.tanggal_diterima }}
                            </td>
                            <td class="px-3 py-3">
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                        getStatusBadgeClass(doc.status),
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
                            <td class="px-3 py-3 text-right font-semibold">
                                <span
                                    v-if="doc.totalItems === 0"
                                    class="text-[11px] font-normal italic text-neutral-400"
                                >
                                    -
                                </span>
                                <span
                                    v-else-if="doc.jumlah_temuan > 0"
                                    class="flex items-center justify-end gap-1 text-rose-600"
                                >
                                    <AlertTriangle class="h-3 w-3" />
                                    {{ doc.jumlah_temuan }}
                                </span>
                                <span
                                    v-else
                                    class="flex items-center justify-end gap-1 text-emerald-600"
                                >
                                    <FileCheck class="h-3 w-3" />
                                    0
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-7 cursor-pointer px-2.5 text-[11px] hover:bg-neutral-100"
                                        @click="emit('openDetail', doc)"
                                    >
                                        <Eye class="mr-1 h-3 w-3 text-neutral-600" />
                                        Detail Hasil
                                    </Button>
                                    <a
                                        v-if="doc.download_url"
                                        :href="doc.download_url"
                                        class="inline-flex h-7 items-center justify-center rounded-md border border-neutral-200 bg-white px-2 text-[11px] font-medium text-neutral-700 shadow-2xs transition hover:bg-neutral-50 hover:text-blue-600"
                                        title="Unduh Berkas PDF"
                                    >
                                        <Download class="h-3 w-3" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardContent>
    </Card>
</template>
