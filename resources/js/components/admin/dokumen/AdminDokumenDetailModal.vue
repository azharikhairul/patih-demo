<script setup lang="ts">
import {
    CheckCircle2,
    Clock,
    Download,
    FileQuestion,
    Loader2,
    RotateCcw,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { DokumenDetail } from '@/data/mockAdminDokumenData';

defineProps<{
    open: boolean;
    doc: DokumenDetail | null;
    getStatusBadgeClass: (status: string) => string;
}>();

const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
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
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto p-6 sm:max-w-[700px]">
            <DialogHeader class="pb-2">
                <DialogTitle class="flex items-center justify-between text-base font-extrabold text-neutral-900">
                    <span>Hasil Pemeriksaan Dokumen</span>
                </DialogTitle>
            </DialogHeader>

            <div v-if="doc" class="space-y-5 text-xs">
                <!-- Header Info Box -->
                <div class="space-y-3 rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="font-mono text-[11px] font-bold text-sky-700">
                                {{ doc.insCode }} ({{ doc.docCode }})
                            </span>
                            <h3 class="mt-0.5 text-sm leading-snug font-bold text-neutral-900">
                                {{ doc.judul }}
                            </h3>
                        </div>
                        <span
                            :class="[
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold',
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
                    </div>

                    <!-- 4 Meta Info Columns -->
                    <div class="grid grid-cols-2 gap-3 border-t border-neutral-200/80 pt-2 text-[11px] sm:grid-cols-4">
                        <div>
                            <span class="block font-medium text-neutral-400">Pihak Pengaju</span>
                            <span class="mt-0.5 block font-bold text-neutral-900">{{ doc.pengaju }}</span>
                            <span class="text-neutral-500">({{ doc.instansi }})</span>
                        </div>
                        <div>
                            <span class="block font-medium text-neutral-400">Petugas Pemeriksa</span>
                            <span class="mt-0.5 block font-bold text-neutral-900">{{ doc.reviewer }}</span>
                        </div>
                        <div>
                            <span class="block font-medium text-neutral-400">Versi Dokumen</span>
                            <span class="mt-0.5 block font-mono font-bold text-neutral-900">
                                {{ doc.versi }} ({{ doc.jumlah_halaman }} Hal)
                            </span>
                        </div>
                        <div>
                            <span class="block font-medium text-neutral-400">Waktu Pengajuan</span>
                            <span class="mt-0.5 block font-bold text-neutral-900">{{ doc.tanggal_diterima }}</span>
                        </div>
                    </div>
                </div>

                <!-- Section 1: Ringkasan Evaluasi Aturan (4 Stat Cards) -->
                <div class="space-y-2">
                    <h4 class="text-[11px] font-bold tracking-wider text-neutral-500 uppercase">
                        Ringkasan Hasil Evaluasi Aturan
                    </h4>

                    <div v-if="doc.totalItems === 0" class="flex items-center gap-3 rounded-xl border border-neutral-200 bg-neutral-50/70 p-4 text-xs text-neutral-600">
                        <FileQuestion class="h-5 w-5 shrink-0 text-neutral-400" />
                        <div>
                            <p class="font-medium text-neutral-800">Belum ada evaluasi aturan</p>
                            <p class="text-[11px] text-neutral-500">Dokumen ini belum melalui evaluasi AI Engine atau pemeriksaan belum dimulai.</p>
                        </div>
                    </div>

                    <div v-else class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 text-center">
                            <span class="block text-[11px] font-medium text-neutral-500">Total Item</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-neutral-900">
                                {{ doc.totalItems }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3 text-center">
                            <span class="block text-[11px] font-bold text-rose-700">Kritis</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-rose-700">
                                {{ doc.kritis ?? 0 }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-3 text-center">
                            <span class="block text-[11px] font-bold text-amber-700">Mayor</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-amber-700">
                                {{ doc.mayor ?? doc.nonCompliantItems }}
                            </span>
                        </div>
                        <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-3 text-center">
                            <span class="block text-[11px] font-bold text-blue-700">Minor</span>
                            <span class="mt-1 block font-mono text-xl font-bold text-blue-700">
                                {{ doc.minor ?? doc.verificationNeeded }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Hasil Pemeriksaan (9 Tahapan Audit Pedoman BPS) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-[11px] font-bold tracking-wider text-neutral-500 uppercase">
                            Hasil Evaluasi 9 Tahapan Audit (Pedoman BPS 2023)
                        </h4>
                        <span class="text-[10px] font-medium text-neutral-400">
                            9 Tahapan Standar PubCheck 3.0
                        </span>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-neutral-200 bg-neutral-50 text-[11px] font-semibold text-neutral-600">
                                    <th class="px-3 py-2.5">Tahapan Pemeriksaan</th>
                                    <th class="px-2.5 py-2.5 text-center">Total Item</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-emerald-700">Sesuai</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-rose-700">Kritis</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-amber-700">Mayor</th>
                                    <th class="px-2.5 py-2.5 text-center font-bold text-blue-700">Minor</th>
                                    <th class="px-3 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100 font-mono text-[11px]">
                                <tr
                                    v-for="(bab, idx) in (doc.stageBreakdown || doc.babBreakdown)"
                                    :key="bab.stage || idx"
                                    class="transition-colors hover:bg-neutral-50/60"
                                >
                                    <td class="px-3 py-2.5 font-sans font-bold text-neutral-900">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[10px] font-bold text-[#02549a] border border-blue-200">
                                                {{ bab.stage || (idx + 1) }}
                                            </span>
                                            <span class="leading-snug">{{ bab.title || bab.bab }}</span>
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-2.5 text-center text-neutral-600">{{ bab.total }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-bold text-emerald-700">{{ bab.compliant ?? bab.sesuai ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-bold text-rose-700">{{ bab.kritis ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-bold text-amber-700">{{ bab.mayor ?? bab.nonCompliant ?? 0 }}</td>
                                    <td class="px-2.5 py-2.5 text-center font-bold text-blue-700">{{ bab.minor ?? bab.verification ?? 0 }}</td>
                                    <td class="px-3 py-2.5 text-center font-sans">
                                        <span
                                            v-if="(bab.kritis ?? 0) > 0"
                                            class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700 border border-rose-200"
                                        >
                                            Perlu Perbaikan
                                        </span>
                                        <span
                                            v-else-if="(bab.mayor ?? 0) > 0"
                                            class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200"
                                        >
                                            Perlu Perbaikan
                                        </span>
                                        <span
                                            v-else-if="(bab.minor ?? 0) > 0"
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
                                <tr v-if="!doc.stageBreakdown?.length && !doc.babBreakdown?.length">
                                    <td colspan="7" class="py-4 text-center font-sans text-neutral-400">
                                        Dokumen belum masuk ke tahap evaluasi 9 Tahapan Standar BPS.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section 3: Riwayat Aktivitas Pemeriksaan -->
                <div class="space-y-2">
                    <h4 class="flex items-center gap-1.5 text-[11px] font-bold tracking-wider text-neutral-500 uppercase">
                        <Clock class="h-3.5 w-3.5 text-neutral-500" />
                        Riwayat Aktivitas Pemeriksaan
                    </h4>
                    <div class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50 p-3">
                        <div
                            v-for="(act, idx) in doc.history"
                            :key="idx"
                            class="flex items-center gap-2.5 border-b border-neutral-200/60 py-1 text-[11px] last:border-none"
                        >
                            <span class="shrink-0 font-mono text-neutral-400">{{ act.time }}</span>
                            <span class="shrink-0 font-bold text-neutral-900">• {{ act.user }}:</span>
                            <span class="truncate text-neutral-600">{{ act.action }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <DialogFooter v-if="doc" class="mt-2 flex w-full flex-row items-center justify-between border-t border-neutral-100 pt-3 sm:justify-between">
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 cursor-pointer text-xs"
                    @click="emit('update:open', false)"
                >
                    Tutup
                </Button>
                <div class="flex items-center gap-2">
                    <a
                        v-if="doc.download_url"
                        :href="doc.download_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:bg-neutral-50 hover:text-neutral-900"
                    >
                        <Download class="h-3.5 w-3.5" />
                        Unduh Berkas
                    </a>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
