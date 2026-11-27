<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    AlertTriangle,
    Ban,
    Bot,
    Check,
    CheckCircle2,
    Copy,
    Eye,
    FileText,
    HelpCircle,
    Loader2,
    MessageSquare,
    Save,
    Sparkles,
    X,
    XCircle,
} from '@lucide/vue';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { FindingOccurrence, TemuanPemeriksaan } from '@/types/workspace';

const props = defineProps<{
    open: boolean;
    selectedItem: TemuanPemeriksaan | null;
    activeFinding: FindingOccurrence | null;
    docId?: string | number;
    docVersion?: string | number;
}>();

const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
    (e: 'selectFinding', finding: FindingOccurrence): void;
    (e: 'updateStatus', status: 'Sesuai' | 'Tidak Sesuai' | 'Verifikasi'): void;
    (e: 'saveNote', note: string): void;
}>();

const noteText = ref('');
const consultQuery = ref('');
const isConsulting = ref(false);
const consultAdvice = ref('');
const consultMode = ref<'gemini' | 'bps_knowledge_base' | null>(null);
const consultError = ref('');

watch(
    () => [props.open, props.selectedItem, props.activeFinding],
    () => {
        if (props.open) {
            noteText.value =
                props.activeFinding?.catatanPetugas ||
                props.selectedItem?.catatanPetugas ||
                '';
            consultQuery.value = '';
            consultAdvice.value = '';
            consultError.value = '';
            consultMode.value = null;
        }
    },
    { immediate: true }
);

const handleSaveNote = () => {
    emit('saveNote', noteText.value);
};

const getCsrfToken = (): string => {
    const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    if (meta?.content) {
        return meta.content;
    }
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    if (match) {
        return decodeURIComponent(match[1]);
    }
    return '';
};

const askAiConsultation = async (customPrompt?: string) => {
    const query = customPrompt || consultQuery.value.trim();
    if (!query && !props.selectedItem) return;

    isConsulting.value = true;
    consultError.value = '';
    consultAdvice.value = '';
    consultMode.value = null;

    try {
        const verNum = String(props.docVersion || '1').replace('v', '');
        const findingId = props.activeFinding?.id || props.selectedItem?.id;
        const res = await fetch(`/reviewer/dokumen/${props.docId}/versi/${verNum}/ai-consult`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                finding_id: findingId,
                query: query || `Jelaskan temuan ${props.selectedItem?.ruleCode} dan langkah perbaikannya sesuai Pedoman BPS 2023.`,
            }),
        });

        const data = await res.json();
        if (data.success && data.advice) {
            consultAdvice.value = data.advice;
            consultMode.value = data.mode || 'gemini';
        } else {
            consultError.value = data.message || 'Gagal memperoleh rekomendasi AI.';
        }
    } catch (err: any) {
        consultError.value = err.message || 'Terjadi gangguan jaringan saat berkonsultasi dengan AI.';
    } finally {
        isConsulting.value = false;
    }
};

const copyAdviceToNote = () => {
    if (consultAdvice.value) {
        noteText.value = (noteText.value ? noteText.value + "\n\n" : "") + consultAdvice.value;
    }
};

const formattedEvidenceJson = computed(() => {
    const ev = props.activeFinding?.evidenceData || props.selectedItem?.evidenceData;
    if (!ev) return null;
    try {
        if (typeof ev === 'string') {
            return JSON.stringify(JSON.parse(ev), null, 2);
        }
        return JSON.stringify(ev, null, 2);
    } catch {
        return String(ev);
    }
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-2xl max-h-[88vh] flex flex-col p-0 gap-0 overflow-hidden bg-white text-neutral-900 border border-neutral-200 shadow-2xl">
            <!-- Modal Header (Matching Gambar 4 header identity) -->
            <div class="flex items-center justify-between border-b border-neutral-200/90 px-6 py-4 bg-[#f8fafc]">
                <div class="flex items-center gap-2.5">
                    <span class="text-sm font-bold tracking-tight text-neutral-900">
                        Detail Temuan
                    </span>
                    <span
                        v-if="selectedItem?.ruleCode"
                        class="rounded bg-blue-100 px-2 py-0.5 text-xs font-bold text-blue-800 font-mono"
                    >
                        {{ selectedItem.ruleCode }}
                    </span>
                </div>
            </div>

            <!-- Modal Scrollable Content (Matching Gambar 4 layout structure) -->
            <div v-if="selectedItem" class="flex-1 overflow-y-auto p-6 space-y-5 text-xs">
                <!-- Rule ID & Title Header -->
                <div>
                    <h3 class="text-sm font-bold text-neutral-900 leading-snug">
                        {{ selectedItem.ruleCode }} {{ selectedItem.title }}
                    </h3>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <!-- Status Badge -->
                        <span
                            :class="[
                                'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10.5px] font-bold',
                                selectedItem.status === 'Sesuai'
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : selectedItem.status === 'Tidak Sesuai'
                                      ? 'border-rose-200 bg-rose-50 text-rose-700'
                                      : 'border-amber-200 bg-amber-50 text-amber-700',
                            ]"
                        >
                            <Check v-if="selectedItem.status === 'Sesuai'" class="h-3 w-3" />
                            <X v-else-if="selectedItem.status === 'Tidak Sesuai'" class="h-3 w-3" />
                            <AlertTriangle v-else class="h-3 w-3" />
                            {{ selectedItem.status }}
                        </span>

                        <span
                            v-if="selectedItem.findings && selectedItem.findings.length > 0"
                            class="rounded-md bg-rose-50 border border-rose-200 px-2 py-0.5 font-mono text-[10.5px] font-bold text-rose-700"
                        >
                            {{ selectedItem.findings.length }} Temuan
                        </span>

                        <span
                            v-if="activeFinding?.halaman || selectedItem.halaman"
                            class="rounded-md bg-neutral-100 border border-neutral-200 px-2 py-0.5 font-mono text-[10.5px] font-semibold text-neutral-700"
                        >
                            Halaman {{ activeFinding?.halaman || selectedItem.halaman }}
                        </span>
                        <span
                            v-else
                            class="rounded-md bg-neutral-100 border border-neutral-200 px-2 py-0.5 text-[10.5px] font-semibold text-neutral-700"
                        >
                            Seluruh Dokumen
                        </span>
                    </div>
                </div>

                <!-- DAFTAR LOKASI TEMUAN (Jika rule memiliki multiple child findings - Gambar 4) -->
                <div
                    v-if="selectedItem.findings && selectedItem.findings.length > 0"
                    class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50/70 p-3.5"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-wider text-neutral-600 uppercase">
                            DAFTAR LOKASI TEMUAN ({{ selectedItem.findings.length }})
                        </span>
                        <span class="text-[10px] text-neutral-400">Klik untuk navigasi</span>
                    </div>

                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                        <div
                            v-for="(f, idx) in selectedItem.findings"
                            :key="f.id || idx"
                            @click="emit('selectFinding', f)"
                            :class="[
                                'group flex items-center justify-between rounded-lg border p-2.5 text-left transition-all cursor-pointer',
                                activeFinding?.id === f.id
                                    ? 'border-blue-500 bg-blue-50/90 shadow-2xs ring-1 ring-blue-400'
                                    : 'border-neutral-200 bg-white hover:border-neutral-300 hover:bg-neutral-50/70'
                            ]"
                        >
                            <div class="min-w-0 flex-1 pr-3">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold text-neutral-800">
                                        Temuan {{ idx + 1 }}
                                    </span>
                                    <span class="rounded bg-neutral-100 border border-neutral-200 px-1.5 py-0.5 font-mono text-[9.5px] font-bold text-neutral-700">
                                        {{ f.halaman ? `Halaman ${f.halaman}` : 'Seluruh Dokumen' }}
                                    </span>
                                    <span
                                        v-if="activeFinding?.id === f.id"
                                        class="rounded bg-blue-600 px-1.5 py-0.5 font-mono text-[9px] font-black text-white uppercase"
                                    >
                                        AKTIF
                                    </span>
                                </div>
                                <p class="mt-1 line-clamp-2 text-[11px] text-neutral-600 leading-snug">
                                    {{ f.temuanSistem }}
                                </p>
                            </div>

                            <button
                                v-if="f.halaman"
                                type="button"
                                @click.stop="emit('selectFinding', f)"
                                class="inline-flex shrink-0 items-center gap-1 rounded bg-blue-600 px-2 py-1 text-[10px] font-bold text-white shadow-2xs hover:bg-blue-700 transition-colors"
                            >
                                <Eye class="h-3 w-3" />
                                <span>Lihat</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- KETENTUAN (STANDARD) - Gambar 4 -->
                <div class="space-y-1 border-t border-neutral-100 pt-3">
                    <span class="text-[10px] font-bold tracking-wider text-neutral-500 uppercase">
                        KETENTUAN (STANDARD)
                    </span>
                    <p class="text-xs font-semibold text-neutral-800 leading-relaxed">
                        {{ selectedItem.ketentuanStandard || 'Belum ada ringkasan ketentuan standar.' }}
                    </p>
                </div>

                <!-- TEMUAN SISTEM - Gambar 4 -->
                <div class="space-y-1 border-t border-neutral-100 pt-3">
                    <span class="text-[10px] font-bold tracking-wider text-emerald-700 uppercase">
                        TEMUAN SISTEM {{ (activeFinding?.halaman || selectedItem.halaman) ? `(HALAMAN ${activeFinding?.halaman || selectedItem.halaman})` : '(SELURUH DOKUMEN)' }}
                    </span>
                    <p class="text-xs font-medium text-emerald-900 leading-relaxed">
                        {{ activeFinding?.temuanSistem || selectedItem.temuanSistem || 'Belum ada rincian temuan sistem.' }}
                    </p>
                </div>

                <!-- CATATAN PERBAIKAN AI - Gambar 4 -->
                <div
                    v-if="activeFinding?.catatanAI || selectedItem.catatanAI"
                    class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 space-y-1"
                >
                    <div class="flex items-center gap-1.5 font-bold text-blue-900 text-[11px]">
                        <Bot class="h-3.5 w-3.5 text-blue-600" />
                        <span>CATATAN PERBAIKAN AI</span>
                    </div>
                    <p class="text-xs text-blue-950 leading-relaxed">
                        {{ activeFinding?.catatanAI || selectedItem.catatanAI }}
                    </p>
                </div>

                <!-- KONSULTASI AI TINDAK LANJUT (ASISTEN PEDOMAN BPS) -->
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Sparkles class="h-4 w-4 text-indigo-600" />
                            <span class="text-[11px] font-bold text-indigo-950 uppercase tracking-wider">
                                Konsultasi AI Tindak Lanjut
                            </span>
                        </div>
                        <span class="rounded bg-indigo-100 px-2 py-0.5 text-[9.5px] font-bold text-indigo-700">
                            Pedoman BPS 2023
                        </span>
                    </div>

                    <!-- Quick Prompt Suggestions -->
                    <div class="flex flex-wrap items-center gap-1.5 text-[10.5px]">
                        <span class="text-neutral-500 font-medium text-[10px]">Pilihan cepat:</span>
                        <button
                            type="button"
                            @click="askAiConsultation('Jelaskan akar penyebab pelanggaran aturan ini dan pasal Pedoman BPS 2023 yang dilanggar.')"
                            :disabled="isConsulting"
                            class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-indigo-700 hover:bg-indigo-50 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Akar Masalah & Pasal
                        </button>
                        <button
                            type="button"
                            @click="askAiConsultation('Bagaimana langkah teknis perbaikan dan rekonsiliasi data ini di Excel atau Adobe InDesign?')"
                            :disabled="isConsulting"
                            class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-indigo-700 hover:bg-indigo-50 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Langkah di Excel/InDesign
                        </button>
                        <button
                            type="button"
                            @click="askAiConsultation('Berikan alternatif kalimat atau format redaksi baku sesuai pedoman publikasi BPS.')"
                            :disabled="isConsulting"
                            class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-indigo-700 hover:bg-indigo-50 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Format Redaksi Baku
                        </button>
                    </div>

                    <!-- Custom Prompt Input -->
                    <div class="flex gap-2">
                        <input
                            v-model="consultQuery"
                            type="text"
                            placeholder="Tanyakan hal spesifik ke AI terkait temuan ini..."
                            @keydown.enter.prevent="askAiConsultation()"
                            :disabled="isConsulting"
                            class="flex-1 rounded-md border border-indigo-200 bg-white px-3 py-1.5 text-xs text-neutral-800 placeholder-neutral-400 focus:border-indigo-500 focus:outline-hidden"
                        />
                        <button
                            type="button"
                            @click="askAiConsultation()"
                            :disabled="isConsulting || !props.selectedItem"
                            class="inline-flex items-center gap-1.5 rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 transition-colors cursor-pointer shadow-xs disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
                        >
                            <Loader2 v-if="isConsulting" class="h-3.5 w-3.5 animate-spin" />
                            <Sparkles v-else class="h-3.5 w-3.5" />
                            <span>{{ isConsulting ? 'Menganalisis...' : 'Tanya AI' }}</span>
                        </button>
                    </div>

                    <!-- Consultation Advice Output -->
                    <div
                        v-if="consultAdvice"
                        class="rounded-lg border border-indigo-200 bg-white p-3.5 space-y-2 shadow-2xs animate-fadeIn"
                    >
                        <div class="flex items-center justify-between border-b border-indigo-100 pb-2">
                            <div class="flex items-center gap-1.5 font-bold text-indigo-900 text-[10.5px]">
                                <Bot class="h-3.5 w-3.5 text-indigo-600" />
                                <span>REKOMENDASI ASISTEN AI</span>
                                <span
                                    :class="[
                                        'rounded px-1.5 py-0.2 text-[9px] font-bold',
                                        consultMode === 'gemini'
                                            ? 'bg-purple-100 text-purple-800'
                                            : 'bg-blue-100 text-blue-800'
                                    ]"
                                >
                                    {{ consultMode === 'gemini' ? 'Google Gemini' : 'BPS Expert Knowledge Base' }}
                                </span>
                            </div>
                            <button
                                type="button"
                                @click="copyAdviceToNote"
                                class="inline-flex items-center gap-1 text-[10px] font-bold text-indigo-700 hover:text-indigo-900 cursor-pointer"
                                title="Salin ke Catatan Reviewer"
                            >
                                <Copy class="h-3 w-3" />
                                <span>Gunakan sebagai Catatan</span>
                            </button>
                        </div>
                        <p class="text-xs text-neutral-800 leading-relaxed whitespace-pre-line font-sans">
                            {{ consultAdvice }}
                        </p>
                    </div>

                    <div v-if="consultError" class="rounded-lg border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700">
                        {{ consultError }}
                    </div>
                </div>

                <!-- BUKTI FISIK / PENGUKURAN PDF - Gambar 4 -->
                <div v-if="formattedEvidenceJson" class="space-y-1.5 border-t border-neutral-100 pt-3">
                    <div class="flex items-center gap-1.5 text-neutral-700 font-bold text-[10px] uppercase tracking-wider">
                        <FileText class="h-3.5 w-3.5 text-neutral-500" />
                        <span>BUKTI FISIK / PENGUKURAN PDF</span>
                    </div>
                    <div class="rounded-lg border border-neutral-200 bg-neutral-900 p-3 overflow-x-auto text-neutral-200 font-mono text-[11px] leading-relaxed max-h-56">
                        <pre><code>{{ formattedEvidenceJson }}</code></pre>
                    </div>
                </div>

                <!-- CATATAN REVIEWER PETUGAS & KEPUTUSAN -->
                <div class="space-y-2 border-t border-neutral-200 pt-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold tracking-wider text-neutral-600 uppercase">
                            CATATAN REVIEWER PETUGAS
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="emit('updateStatus', 'Sesuai')"
                                :class="[
                                    'px-2 py-0.5 rounded text-[10px] font-bold transition-all border cursor-pointer',
                                    selectedItem.status === 'Sesuai'
                                        ? 'bg-emerald-600 text-white border-emerald-600'
                                        : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                                ]"
                            >
                                Set Sesuai
                            </button>
                            <button
                                type="button"
                                @click="emit('updateStatus', 'Tidak Sesuai')"
                                :class="[
                                    'px-2 py-0.5 rounded text-[10px] font-bold transition-all border cursor-pointer',
                                    selectedItem.status === 'Tidak Sesuai'
                                        ? 'bg-rose-600 text-white border-rose-600'
                                        : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                ]"
                            >
                                Set Tidak Sesuai
                            </button>
                            <button
                                type="button"
                                @click="emit('updateStatus', 'Verifikasi')"
                                :class="[
                                    'px-2 py-0.5 rounded text-[10px] font-bold transition-all border cursor-pointer',
                                    selectedItem.status === 'Verifikasi'
                                        ? 'bg-amber-600 text-white border-amber-600'
                                        : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'
                                ]"
                            >
                                Set Verifikasi
                            </button>
                        </div>
                    </div>

                    <textarea
                        v-model="noteText"
                        rows="3"
                        placeholder="Tuliskan catatan tindak lanjut atau rekomendasi perbaikan untuk pembuat dokumen..."
                        class="w-full rounded-md border border-neutral-300 p-2 text-xs text-neutral-900 focus:border-blue-500 focus:outline-hidden"
                    />

                    <div class="flex justify-end">
                        <button
                            type="button"
                            @click="handleSaveNote"
                            class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 transition-colors cursor-pointer shadow-xs"
                        >
                            <Save class="h-3.5 w-3.5" />
                            <span>Simpan Catatan</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex items-center justify-end border-t border-neutral-200 px-6 py-3 bg-[#f8fafc]">
                <button
                    type="button"
                    @click="emit('update:open', false)"
                    class="rounded-md border border-neutral-300 bg-white px-4 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-50 transition-colors cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
