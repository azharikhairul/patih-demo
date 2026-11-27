<script setup lang="ts">
import { AlertTriangle, CheckCircle2, XCircle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        isOpen?: boolean;
        hasIssues?: boolean;
        tidakSesuaiCount?: number;
        verifikasiCount?: number;
        isSubmittingFinal?: boolean;
        isSubmitting?: boolean;
        modelValue?: string;
        finalNotes?: string;
        inspectionStatus?: string;
        aiUnavailableCount?: number;
        canFinalize?: boolean;
    }>(),
    {
        open: false,
        isOpen: false,
        hasIssues: false,
        tidakSesuaiCount: 0,
        verifikasiCount: 0,
        isSubmittingFinal: false,
        isSubmitting: false,
        modelValue: '',
        finalNotes: '',
        inspectionStatus: 'COMPLETE',
        aiUnavailableCount: 0,
        canFinalize: true,
    },
);

const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
    (e: 'update:isOpen', val: boolean): void;
    (e: 'update:modelValue', val: string): void;
    (e: 'update:finalNotes', val: string): void;
    (e: 'confirm', data?: { confirmPartial: boolean }): void;
    (e: 'submit', data?: { confirmPartial: boolean }): void;
}>();

const confirmPartial = ref(false);
const isModalOpen = computed(() => props.open || props.isOpen);
const submitting = computed(() => props.isSubmittingFinal || props.isSubmitting);
const currentNotes = computed(() => props.modelValue || props.finalNotes || '');
const isFinalizeDisabled = computed(() => {
    if (submitting.value) return true;
    if (props.canFinalize === false) return true;
    if (!props.hasIssues && (props.aiUnavailableCount || 0) > 0 && !confirmPartial.value) {
        return true;
    }
    return false;
});

const handleOpenChange = (val: boolean) => {
    emit('update:open', val);
    emit('update:isOpen', val);
};

const handleNotesInput = (val: string) => {
    emit('update:modelValue', val);
    emit('update:finalNotes', val);
};

const handleConfirm = () => {
    emit('confirm', { confirmPartial: confirmPartial.value });
    emit('submit', { confirmPartial: confirmPartial.value });
};
</script>

<template>
    <!-- Modal Dialog Finalisasi Pemeriksaan -->
    <Dialog :open="isModalOpen" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-base font-bold text-neutral-900">
                    Finalisasi Hasil Pemeriksaan
                </DialogTitle>
                <DialogDescription class="text-xs text-neutral-500">
                    Status pemeriksaan ditentukan otomatis berdasarkan kesesuaian butir standar pedoman BPS.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 py-2">
                <!-- Warning: Hasil Belum Lengkap / Kuota AI Habis -->
                <div
                    v-if="aiUnavailableCount && aiUnavailableCount > 0"
                    class="rounded-xl border border-amber-300 bg-amber-50/90 p-3.5 shadow-2xs"
                >
                    <div class="flex items-start gap-2.5">
                        <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600 mt-0.5" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-amber-950">
                                    Hasil Pemeriksaan PARTIAL
                                </span>
                                <span class="rounded bg-amber-200/90 px-1.5 py-0.2 font-mono text-[9px] font-bold text-amber-900">
                                    Gemini Quota Exhausted
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed text-amber-800">
                                Terdapat <strong>{{ aiUnavailableCount }} aturan AI-dependent</strong> yang belum dievaluasi secara otomatis karena seluruh API Key Gemini mencapai batas kuota. Aturan tersebut berstatus <strong>Verifikasi</strong> dan memerlukan pemeriksaan manual.
                            </p>
                            <label class="mt-2.5 flex items-start gap-2 cursor-pointer select-none font-semibold text-amber-950">
                                <input
                                    type="checkbox"
                                    v-model="confirmPartial"
                                    class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500"
                                />
                                <span class="text-[11px]">
                                    Saya memahami hasil pemeriksaan belum lengkap akibat kendala kuota AI dan mengonfirmasi untuk memfinalisasi dokumen.
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Status Card (No manual choice) -->
                <div v-if="hasIssues" class="flex items-start gap-3 rounded-xl border-2 border-rose-500 bg-rose-50/60 p-4 shadow-xs">
                    <div class="mt-0.5 shrink-0">
                        <XCircle class="h-5 w-5 text-rose-600" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-neutral-900">
                                Perlu Perbaikan
                            </span>
                            <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-800">
                                Kembalikan ke Pengaju
                            </span>
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-neutral-600">
                            Terdapat <strong>{{ tidakSesuaiCount }} butir belum sesuai</strong><span v-if="verifikasiCount > 0"> dan <strong>{{ verifikasiCount }} butir perlu verifikasi</strong></span> yang harus direvisi oleh pihak pengaju dokumen sebelum publikasi dapat disetujui.
                        </p>
                    </div>
                </div>

                <div v-else class="flex items-start gap-3 rounded-xl border-2 border-emerald-500 bg-emerald-50/60 p-4 shadow-xs">
                    <div class="mt-0.5 shrink-0">
                        <CheckCircle2 class="h-5 w-5 text-emerald-600" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-neutral-900">
                                Selesai & Sesuai
                            </span>
                            <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800">
                                Direkomendasikan Terbit
                            </span>
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-neutral-600">
                            Semua butir pemeriksaan telah direvisi dan memenuhi kriteria serta pedoman standar publikasi BPS.
                        </p>
                    </div>
                </div>

                <!-- Catatan Tambahan Petugas -->
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-neutral-700">
                        Catatan / Rekomendasi Petugas (Opsional):
                    </label>
                    <textarea
                        :value="currentNotes"
                        @input="handleNotesInput(($event.target as HTMLTextAreaElement).value)"
                        rows="3"
                        :placeholder="hasIssues ? 'Tambahkan rincian atau arahan perbaikan untuk pihak pengaju dokumen...' : 'Tambahkan catatan rekomendasi penerbitan naskah (opsional)...'"
                        class="w-full rounded-lg border border-neutral-200 p-2.5 text-xs text-neutral-800 placeholder-neutral-400 focus:border-neutral-900 focus:outline-hidden"
                    ></textarea>
                </div>
            </div>

            <DialogFooter class="gap-2 sm:gap-0">
                <Button
                    variant="outline"
                    size="sm"
                    class="text-xs"
                    @click="handleOpenChange(false)"
                    :disabled="submitting"
                >
                    Batal
                </Button>
                <Button
                    v-if="hasIssues"
                    size="sm"
                    :class="[
                        'text-xs font-semibold text-white transition-all',
                        isFinalizeDisabled ? 'bg-slate-400 opacity-60 cursor-not-allowed' : 'cursor-pointer bg-rose-600 hover:bg-rose-700'
                    ]"
                    @click="handleConfirm"
                    :disabled="isFinalizeDisabled"
                >
                    <span v-if="submitting">Menyimpan...</span>
                    <span v-else>Kembalikan untuk Perbaikan</span>
                </Button>
                <Button
                    v-else
                    size="sm"
                    :class="[
                        'cursor-pointer text-xs font-semibold text-white transition-all',
                        isFinalizeDisabled ? 'bg-slate-400 opacity-60 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-700'
                    ]"
                    @click="handleConfirm"
                    :disabled="isFinalizeDisabled"
                >
                    <span v-if="submitting">Menyimpan...</span>
                    <span v-else>Setujui & Selesaikan Publikasi</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
