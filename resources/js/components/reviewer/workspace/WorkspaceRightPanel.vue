<script setup lang="ts">
import {
    AlertCircle,
    AlertTriangle,
    Ban,
    Bot,
    Check,
    Eye,
    FileText,
    Info,
    X,
} from '@lucide/vue';

const props = defineProps<{
    isOpen: boolean;
    selectedItem: any;
    activeFinding: any;
    getFindingTarget?: (finding: any) => string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'selectFinding', finding: any): void;
}>();

const formatFindingTarget = (finding: any): string => {
    if (props.getFindingTarget) return props.getFindingTarget(finding);
    if (!finding) return '';
    const ev = finding.evidenceData;
    if (!ev || typeof ev === 'string') return '';
    if (ev.target) return String(ev.target);
    if (ev.table_id || ev.table_number) return `Tabel ${ev.table_id || ev.table_number}`;
    if (ev.chapter || ev.bab) return `Bab ${ev.chapter || ev.bab}`;
    if (ev.title) return String(ev.title);
    return '';
};
</script>

<template>
    <!-- Right Panel: Detail Temuan (Slide-over di Mobile/Tablet < xl, Tambah Besar & Luas di Desktop xl+) -->
    <aside
        v-if="isOpen && selectedItem"
        class="fixed inset-y-0 right-0 z-30 flex w-full sm:w-[440px] md:w-[480px] max-w-[92vw] shrink-0 flex-col border-l border-neutral-200 bg-white shadow-2xl xl:static xl:z-10 xl:w-[480px] 2xl:w-[540px] xl:shadow-xs"
    >
        <!-- Detail Header -->
        <div
            class="flex h-10 items-center justify-between border-b border-neutral-100 px-4"
        >
            <div class="flex items-center gap-2">
                <h2
                    class="text-[11px] font-bold tracking-tight text-neutral-900"
                >
                    Detail Temuan
                </h2>
                <span
                    v-if="selectedItem?.ruleCode"
                    class="rounded bg-neutral-100 px-1.5 py-0.5 text-[9px] font-semibold text-neutral-600 font-mono"
                >
                    {{ selectedItem.ruleCode }}
                </span>
            </div>

            <!-- Tombol Tutup Panel -->
            <button
                @click="emit('close')"
                class="flex h-6.5 w-6.5 items-center justify-center rounded-lg text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-neutral-700 cursor-pointer"
                title="Tutup Panel"
            >
                <X class="h-3.5 w-3.5" />
            </button>
        </div>

        <!-- Detail Content -->
        <div class="flex-1 space-y-4 overflow-y-auto p-4">
            <!-- Rule ID & Title Header -->
            <div>
                <span class="text-xs font-bold text-neutral-900">
                    {{ selectedItem.ruleCode }} {{ selectedItem.title }}
                </span>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <span
                        :class="[
                            'inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[10px] font-semibold uppercase',
                            selectedItem.status === 'Sesuai'
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                : selectedItem.status === 'Kritis'
                                  ? 'border-rose-300 bg-rose-50 text-rose-700'
                                  : selectedItem.status === 'Mayor' || selectedItem.status === 'Tidak Sesuai'
                                    ? 'border-amber-300 bg-amber-50 text-amber-700'
                                    : selectedItem.status === 'Minor' || selectedItem.status === 'Verifikasi'
                                      ? 'border-blue-300 bg-blue-50 text-blue-700'
                                      : (selectedItem.status === 'Tidak Berlaku' || selectedItem.status === 'Nonaktif')
                                        ? 'border-slate-200 bg-slate-50 text-slate-700'
                                        : 'border-amber-200 bg-amber-50 text-amber-700',
                        ]"
                    >
                        <Check
                            v-if="selectedItem.status === 'Sesuai'"
                            class="h-3 w-3"
                        />
                        <AlertTriangle
                            v-else-if="selectedItem.status === 'Kritis'"
                            class="h-3 w-3 text-rose-600"
                        />
                        <AlertCircle
                            v-else-if="selectedItem.status === 'Mayor' || selectedItem.status === 'Tidak Sesuai'"
                            class="h-3 w-3 text-amber-600"
                        />
                        <Info
                            v-else-if="selectedItem.status === 'Minor' || selectedItem.status === 'Verifikasi'"
                            class="h-3 w-3 text-blue-600"
                        />
                        <Ban
                            v-else-if="selectedItem.status === 'Tidak Berlaku' || selectedItem.status === 'Nonaktif'"
                            class="h-3 w-3 text-slate-500"
                        />
                        <AlertTriangle v-else class="h-3 w-3" />
                        {{ selectedItem.temuanSistem?.includes('[NONAKTIF]') ? 'Aturan Nonaktif' : selectedItem.status }}
                    </span>

                    <span
                        v-if="selectedItem.findings && selectedItem.findings.length > 0"
                        class="rounded-md bg-rose-50 border border-rose-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-700"
                    >
                        {{ selectedItem.findings.length }} Temuan
                    </span>

                    <span
                        v-if="activeFinding?.halaman || selectedItem.halaman"
                        class="rounded-md bg-neutral-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-neutral-600"
                    >
                        Halaman {{ activeFinding?.halaman || selectedItem.halaman }}
                    </span>
                </div>
            </div>

            <!-- DAFTAR LOKASI TEMUAN (Jika rule memiliki temuan child) -->
            <div
                v-if="selectedItem.findings && selectedItem.findings.length > 0"
                class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50/70 p-3"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[9px] font-bold tracking-wider text-neutral-500 uppercase">
                        DAFTAR LOKASI TEMUAN ({{ selectedItem.findings.length }})
                    </span>
                    <span class="text-[9px] text-neutral-400">Klik untuk navigasi</span>
                </div>
                <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                    <div
                        v-for="(f, idx) in selectedItem.findings"
                        :key="f.id || idx"
                        @click="emit('selectFinding', f)"
                        :class="[
                            'group flex items-center justify-between rounded-lg border p-2 text-left transition-all cursor-pointer',
                            activeFinding?.id === f.id
                                ? 'border-blue-500 bg-blue-50/90 shadow-xs ring-1 ring-blue-400'
                                : 'border-neutral-200 bg-white hover:border-neutral-300 hover:bg-neutral-50/70'
                        ]"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[10px] font-bold text-neutral-700">
                                    Temuan {{ idx + 1 }}
                                </span>
                                <span
                                    v-if="f.evidenceData?.chapter || f.evidenceData?.bab"
                                    class="font-semibold text-[10.5px] text-neutral-900"
                                >
                                    Bab {{ f.evidenceData?.chapter || f.evidenceData?.bab }} {{ f.evidenceData?.title ? '— ' + f.evidenceData.title : '' }}
                                </span>
                                <span class="font-mono text-[10px] font-bold text-neutral-900 bg-neutral-100 px-1.5 py-0.2 rounded">
                                    Halaman {{ f.halaman }}
                                </span>
                                <span
                                    v-if="f.evidenceData?.printed_page"
                                    class="font-mono text-[9px] text-neutral-600 bg-neutral-100/70 border border-neutral-200 px-1.5 py-0.2 rounded"
                                >
                                    Printed page {{ f.evidenceData.printed_page }}
                                </span>
                                <span
                                    v-if="activeFinding?.id === f.id"
                                    class="rounded bg-blue-600 px-1.5 py-0.2 text-[8px] font-bold text-white uppercase"
                                >
                                    Aktif
                                </span>
                            </div>
                            <div v-if="formatFindingTarget(f)" class="mt-0.5 truncate text-[10px] text-neutral-600">
                                Target: <span class="font-mono font-bold text-neutral-900">{{ formatFindingTarget(f) }}</span>
                            </div>
                            <div v-else-if="f.temuanSistem && !f.evidenceData?.chapter && !f.evidenceData?.bab" class="mt-0.5 truncate text-[9.5px] text-neutral-500">
                                {{ f.temuanSistem }}
                            </div>
                        </div>
                        <button
                            type="button"
                            @click.stop="emit('selectFinding', f)"
                            :class="[
                                'ml-2 shrink-0 flex items-center gap-1 rounded px-2 py-1 text-[9.5px] font-semibold transition-all cursor-pointer',
                                activeFinding?.id === f.id
                                    ? 'bg-blue-600 text-white shadow-2xs'
                                    : 'bg-neutral-100 text-neutral-700 hover:bg-blue-50 hover:text-blue-700 border border-neutral-200'
                            ]"
                        >
                            <Eye class="h-2.5 w-2.5" />
                            Lihat
                        </button>
                    </div>
                </div>
            </div>

            <!-- Ketentuan (Standard) -->
            <div
                class="space-y-1 border-b-2 border-neutral-200/90 pb-3.5"
            >
                <span
                    class="text-[9px] font-bold tracking-wider text-neutral-400 uppercase"
                >
                    KETENTUAN (STANDARD)
                </span>
                <p
                    class="text-[11px] leading-relaxed font-semibold whitespace-pre-line text-neutral-800"
                >
                    {{ selectedItem.ketentuanStandard }}
                </p>
            </div>

            <!-- Temuan Sistem -->
            <div class="space-y-1">
                <div class="flex items-center justify-between">
                    <span
                        :class="[
                            'text-[9px] font-bold tracking-wider uppercase',
                            (activeFinding?.status || selectedItem.status) === 'Sesuai'
                                ? 'text-emerald-600'
                                : (activeFinding?.status || selectedItem.status) === 'Tidak Sesuai'
                                  ? 'text-rose-600'
                                  : 'text-amber-600',
                        ]"
                    >
                        TEMUAN SISTEM {{ activeFinding ? `(HALAMAN ${activeFinding.halaman})` : '' }}
                    </span>
                    <span
                        v-if="formatFindingTarget(activeFinding) || formatFindingTarget(selectedItem)"
                        class="font-mono text-[9px] font-bold text-neutral-600 bg-neutral-100 px-1.5 py-0.2 rounded"
                    >
                        Target: {{ formatFindingTarget(activeFinding) || formatFindingTarget(selectedItem) }}
                    </span>
                </div>
                <p
                    :class="[
                        'text-[11px] leading-relaxed font-bold',
                        (activeFinding?.status || selectedItem.status) === 'Sesuai'
                            ? 'text-emerald-700'
                            : (activeFinding?.status || selectedItem.status) === 'Tidak Sesuai'
                              ? 'text-rose-700'
                              : 'text-amber-700',
                    ]"
                >
                    {{ activeFinding?.temuanSistem || selectedItem.temuanSistem }}
                </p>
            </div>

            <!-- Catatan Perbaikan AI -->
            <div
                class="space-y-1.5 rounded-xl border border-blue-200/80 bg-blue-50/50 p-3.5"
            >
                <div class="flex items-center gap-1.5 text-blue-700">
                    <Bot class="h-3.5 w-3.5" />
                    <span
                        class="text-[9px] font-bold tracking-wider uppercase"
                    >
                        CATATAN PERBAIKAN AI
                    </span>
                </div>
                <p
                    class="text-[11px] leading-relaxed font-medium text-blue-900"
                >
                    {{ activeFinding?.catatanAI || selectedItem.catatanAI }}
                </p>
            </div>

            <!-- Bukti Fisik / Pengukuran Aktual (Evidence) -->
            <div
                v-if="activeFinding?.evidenceData || selectedItem.evidenceData"
                class="space-y-1.5 rounded-xl border border-neutral-200 bg-neutral-50/90 p-3.5"
            >
                <div class="flex items-center gap-1.5 text-neutral-600">
                    <FileText class="h-3.5 w-3.5 text-emerald-600" />
                    <span
                        class="text-[9px] font-bold tracking-wider text-neutral-600 uppercase"
                    >
                        BUKTI FISIK / PENGUKURAN PDF
                    </span>
                </div>
                <pre
                    class="overflow-x-auto rounded-lg border border-neutral-200/80 bg-white p-2.5 font-mono text-[10px] leading-relaxed text-neutral-700 whitespace-pre-wrap"
                >{{ typeof (activeFinding?.evidenceData || selectedItem.evidenceData) === 'string' ? (activeFinding?.evidenceData || selectedItem.evidenceData) : JSON.stringify(activeFinding?.evidenceData || selectedItem.evidenceData, null, 2) }}</pre>
            </div>
        </div>
    </aside>
</template>
