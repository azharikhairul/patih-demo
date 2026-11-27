<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Clock, ExternalLink, FileQuestion } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { RiwayatInspeksi } from '@/data/mockRiwayatData';

defineProps<{
    open: boolean;
    item: RiwayatInspeksi | null;
    getStatusClass: (status: string) => string;
    getStatusIcon?: (status: string) => any;
}>();

const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader class="border-b border-neutral-100 pb-3">
                <DialogTitle class="text-base font-bold tracking-tight text-neutral-900">
                    Hasil Pemeriksaan Dokumen
                </DialogTitle>
            </DialogHeader>

            <div v-if="item" class="space-y-5 py-2">
                <!-- Top Document Card -->
                <div class="rounded-xl border border-neutral-200/90 bg-neutral-50/40 p-4.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold text-blue-600">
                            {{ item.id }} ({{ item.docCode }})
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold',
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
                            <span v-else class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ item.status }}
                        </span>
                    </div>

                    <h2 class="mt-2 text-sm font-bold text-neutral-900 sm:text-base">
                        {{ item.judul }}
                    </h2>

                    <!-- 4 Metadata Grid Items -->
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-neutral-200/70 pt-3 text-xs sm:grid-cols-4">
                        <div>
                            <span class="block text-[10px] font-semibold text-neutral-400">Pihak Pengaju</span>
                            <span class="mt-0.5 block font-bold text-neutral-800">{{ item.pengaju }}</span>
                            <span class="text-[10px] text-neutral-400">({{ item.instansi }})</span>
                        </div>

                        <div>
                            <span class="block text-[10px] font-semibold text-neutral-400">Petugas Pemeriksa</span>
                            <span class="mt-0.5 block font-bold text-neutral-800">{{ item.petugas }}</span>
                        </div>

                        <div>
                            <span class="block text-[10px] font-semibold text-neutral-400">Versi Dokumen</span>
                            <span class="mt-0.5 block font-mono font-bold text-neutral-800">
                                {{ item.versi }} ({{ item.halaman }} Hal)
                            </span>
                        </div>

                        <div>
                            <span class="block text-[10px] font-semibold text-neutral-400">Waktu Pengajuan</span>
                            <span class="mt-0.5 block font-mono font-bold text-neutral-800">
                                {{ item.waktu_pengajuan }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Section 2: RINGKASAN HASIL EVALUASI ATURAN -->
                <div>
                    <span class="block text-[10px] font-bold tracking-wider text-neutral-400 uppercase">
                        RINGKASAN HASIL EVALUASI ATURAN
                    </span>

                    <div v-if="item.total_item === 0" class="mt-2 flex items-center gap-3 rounded-xl border border-neutral-200 bg-neutral-50/70 p-4 text-xs text-neutral-600">
                        <FileQuestion class="h-5 w-5 shrink-0 text-neutral-400" />
                        <div>
                            <p class="font-medium text-neutral-800">Belum ada evaluasi aturan</p>
                            <p class="text-[11px] text-neutral-500">Dokumen ini belum diproses oleh AI Engine atau pemeriksaan belum dimulai.</p>
                        </div>
                    </div>

                    <div v-else class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div class="rounded-xl border border-neutral-200 bg-white p-3.5 text-center shadow-2xs">
                            <span class="block text-[10px] font-semibold text-neutral-500">Total Item Diperiksa</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-neutral-900">
                                {{ item.total_item }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-rose-300 bg-rose-50/40 p-3.5 text-center shadow-2xs">
                            <span class="block text-[10px] font-bold text-rose-700">Kritis</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-rose-700">
                                {{ item.kritis ?? 0 }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-amber-300 bg-amber-50/40 p-3.5 text-center shadow-2xs">
                            <span class="block text-[10px] font-bold text-amber-700">Mayor</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-amber-700">
                                {{ item.mayor ?? item.tidak_sesuai }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-blue-300 bg-blue-50/40 p-3.5 text-center shadow-2xs">
                            <span class="block text-[10px] font-bold text-blue-700">Minor</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-blue-700">
                                {{ item.minor ?? item.verifikasi }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Section 3: HASIL PEMERIKSAAN (9 TAHAPAN AUDIT STANDAR BPS) -->
                <div>
                    <div class="flex items-center justify-between">
                        <span class="block text-[10px] font-bold tracking-wider text-neutral-500 uppercase">
                            HASIL EVALUASI 9 TAHAPAN AUDIT (PEDOMAN BPS 2023)
                        </span>
                        <span class="text-[10px] font-medium text-neutral-400">
                            9 Tahapan Standar PubCheck 3.0
                        </span>
                    </div>

                    <div class="mt-2 overflow-x-auto rounded-xl border border-neutral-200 bg-white">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 bg-neutral-50/70 text-[11px] font-semibold text-neutral-600">
                                    <th class="px-3.5 py-2.5">Tahapan Pemeriksaan</th>
                                    <th class="px-2.5 py-2.5 text-center">Total Item</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-emerald-700">Sesuai</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-rose-700">Kritis</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-amber-700">Mayor</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-blue-700">Minor</th>
                                    <th class="px-3 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 text-neutral-800">
                                <tr
                                    v-for="(stg, idx) in (item.stage_breakdown || item.bab_breakdown)"
                                    :key="idx"
                                    class="transition-colors hover:bg-neutral-50/60"
                                >
                                    <td class="px-3.5 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[10px] font-bold text-[#02549a] border border-blue-200">
                                                {{ stg.stage || (idx + 1) }}
                                            </span>
                                            <span class="font-bold text-neutral-900 leading-snug">
                                                {{ stg.title || stg.bab }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-2.5 text-center font-mono text-neutral-600">{{ stg.total }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-mono font-bold text-emerald-600">{{ stg.sesuai ?? stg.compliant ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-mono font-bold text-rose-600">{{ stg.kritis ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-mono font-bold text-amber-600">{{ stg.mayor ?? stg.tidak_sesuai ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-mono font-bold text-blue-600">{{ stg.minor ?? stg.verifikasi ?? 0 }}</td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span
                                            v-if="(stg.kritis ?? 0) > 0"
                                            class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200"
                                        >
                                            Perlu Perbaikan
                                        </span>
                                        <span
                                            v-else-if="(stg.mayor ?? 0) > 0"
                                            class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200"
                                        >
                                            Perlu Perbaikan
                                        </span>
                                        <span
                                            v-else-if="(stg.minor ?? 0) > 0"
                                            class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 border border-blue-200"
                                        >
                                            Catatan Minor
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 border border-emerald-200"
                                        >
                                            Sesuai
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!item.stage_breakdown?.length && !item.bab_breakdown?.length">
                                    <td colspan="7" class="py-4 text-center font-sans text-neutral-400">
                                        Dokumen belum masuk ke tahap evaluasi 9 Tahapan Standar BPS.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section 4: RIWAYAT AKTIVITAS PEMERIKSAAN -->
                <div>
                    <div class="flex items-center gap-1.5 text-[10px] font-bold tracking-wider text-neutral-400 uppercase">
                        <Clock class="h-3.5 w-3.5" />
                        <span>RIWAYAT AKTIVITAS PEMERIKSAAN</span>
                    </div>

                    <div class="mt-2 divide-y divide-neutral-100 rounded-xl border border-neutral-200 bg-neutral-50/40 p-1 text-xs">
                        <div
                            v-for="(act, i) in item.aktivitas"
                            :key="i"
                            class="flex items-center gap-2 px-3 py-2 text-[11px]"
                        >
                            <span class="font-mono whitespace-nowrap text-neutral-400">{{ act.waktu }}</span>
                            <span class="text-neutral-300">•</span>
                            <strong class="font-semibold text-neutral-900">{{ act.actor }}:</strong>
                            <span class="text-neutral-600">{{ act.action }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <DialogFooter v-if="item" class="mt-2 flex w-full flex-row items-center justify-between border-t border-neutral-100 pt-3 sm:justify-between">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 cursor-pointer text-xs"
                    @click="emit('update:open', false)"
                >
                    Tutup
                </Button>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="item.detail_url"
                        :href="item.detail_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:bg-neutral-50 hover:text-neutral-900"
                    >
                        Detail Dokumen
                    </Link>
                    <Link
                        v-if="item.workspace_url"
                        :href="item.workspace_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#02549a] px-3 text-xs font-semibold text-white shadow-2xs transition hover:bg-[#024075]"
                    >
                        <ExternalLink class="h-3.5 w-3.5" />
                        Buka di Workspace
                    </Link>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
