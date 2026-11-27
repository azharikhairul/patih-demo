<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink, Eye, FileText, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { RiwayatInspeksi } from '@/data/mockRiwayatData';

defineProps<{
    searchQuery: string;
    statusFilter: string;
    items: RiwayatInspeksi[];
    getStatusClass: (status: string) => string;
    getStatusIcon?: (status: string) => any;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:statusFilter', val: string): void;
    (e: 'openDetail', item: RiwayatInspeksi): void;
}>();

const truncateText = (text: string, maxLength: number = 42) => {
    if (!text) return '';
    return text.length > maxLength
        ? text.slice(0, maxLength).trim() + '...'
        : text;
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
                        placeholder="Cari naskah atau kode..."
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
                </div>
            </div>
        </CardHeader>
        <CardContent>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-neutral-200 bg-neutral-50 font-semibold text-neutral-600">
                            <th class="min-w-[280px] px-4 py-3">Dokumen & Kode</th>
                            <th class="min-w-[160px] px-4 py-3">Pihak Pengaju</th>
                            <th class="min-w-[130px] px-4 py-3">Versi & Tanggal</th>
                            <th class="min-w-[130px] px-4 py-3">Status Hasil</th>
                            <th class="min-w-[150px] px-4 py-3">Rincian Temuan AI</th>
                            <th class="min-w-[100px] px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <!-- Empty State -->
                        <tr v-if="items.length === 0">
                            <td colspan="6" class="px-4 py-16 text-center">
                                <FileText class="mx-auto h-10 w-10 text-neutral-300" />
                                <p class="mt-3 text-sm font-semibold text-neutral-500">
                                    Belum ada riwayat pemeriksaan
                                </p>
                                <p class="mt-1 text-xs text-neutral-400">
                                    Riwayat dokumen yang telah diperiksa akan muncul di sini.
                                </p>
                            </td>
                        </tr>
                        <tr
                            v-for="item in items"
                            :key="item.id"
                            class="transition-colors hover:bg-neutral-50/80"
                        >
                            <td class="px-4 py-3">
                                <div class="flex items-start gap-2.5">
                                    <FileText class="mt-0.5 h-4 w-4 shrink-0 text-neutral-400" />
                                    <div class="min-w-0 flex-1">
                                        <button
                                            @click="emit('openDetail', item)"
                                            :title="item.judul"
                                            class="block max-w-[260px] cursor-pointer overflow-hidden text-left leading-snug font-semibold text-ellipsis whitespace-nowrap text-neutral-900 transition-colors hover:text-blue-600"
                                        >
                                            {{ truncateText(item.judul, 42) }}
                                        </button>
                                        <div class="mt-0.5 font-mono text-[11px] text-neutral-400">
                                            {{ item.id }} • {{ item.kategori }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-neutral-800">{{ item.pengaju }}</div>
                                <div class="text-[11px] text-neutral-400">{{ item.instansi }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-mono text-[11px] font-bold text-neutral-800">{{ item.versi }}</div>
                                <div class="font-mono text-[11px] text-neutral-400">{{ item.tanggal }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-medium',
                                        getStatusClass(item.status),
                                    ]"
                                >
                                    <component
                                        v-if="getStatusIcon"
                                        :is="getStatusIcon(item.status)"
                                        :class="[
                                            'h-3 w-3',
                                            item.status === 'Sedang Diperiksa'
                                                ? 'animate-spin'
                                                : '',
                                        ]"
                                    />
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <div v-if="item.total_item === 0" class="text-[11px] italic text-neutral-400">
                                    Belum diperiksa
                                </div>
                                <div v-else class="flex items-center gap-1.5 font-mono text-[11px] font-bold">
                                    <span class="rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-emerald-700">
                                        ✓ {{ item.sesuai }}
                                    </span>
                                    <span class="rounded border border-rose-200 bg-rose-50 px-1.5 py-0.5 text-rose-700">
                                        ✗ {{ item.tidak_sesuai }}
                                    </span>
                                    <span
                                        v-if="item.verifikasi > 0"
                                        class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-amber-700"
                                    >
                                        ⚠ {{ item.verifikasi }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="h-7 cursor-pointer px-2.5 text-[11px] hover:bg-neutral-100"
                                        @click="emit('openDetail', item)"
                                    >
                                        <Eye class="mr-1 h-3 w-3" />
                                        Detail
                                    </Button>
                                    <Link
                                        v-if="item.workspace_url"
                                        :href="item.workspace_url"
                                        class="inline-flex h-7 items-center justify-center rounded-md border border-neutral-200 bg-white px-2 text-[11px] font-medium text-neutral-700 shadow-2xs transition hover:bg-neutral-50 hover:text-blue-600"
                                        title="Buka Workspace Pemeriksaan"
                                    >
                                        <ExternalLink class="h-3 w-3" />
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardContent>
    </Card>
</template>
