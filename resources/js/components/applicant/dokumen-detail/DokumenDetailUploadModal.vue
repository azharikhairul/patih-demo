<script setup lang="ts">
import { ref, watch } from "vue";
import { AlertCircle, CheckCircle2, CloudUpload, FileText, Upload, X } from "@lucide/vue";
import { Button } from "@/components/ui/button";

const props = defineProps<{
    show: boolean;
    docCode: string;
    nextVersion: string;
    isSubmitting: boolean;
    success: boolean;
    errorMessage: string | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit", payload: { file: File; notes: string }): void;
}>();

const fileInputRef = ref<HTMLInputElement | null>(null);
const file = ref<File | null>(null);
const notes = ref("");
const localError = ref<string | null>(null);
const isDragging = ref(false);

watch(() => props.show, (newVal) => {
    if (newVal) {
        file.value = null;
        notes.value = "";
        localError.value = null;
        isDragging.value = false;
    }
});

const validateAndSetFile = (f: File) => {
    localError.value = null;
    if (f.type !== "application/pdf" && !f.name.toLowerCase().endsWith(".pdf")) {
        localError.value = "Format file tidak valid. Harap pilih berkas dokumen berformat PDF (.pdf).";
        file.value = null;
        return;
    }
    if (f.size > 50 * 1024 * 1024) {
        localError.value = `Ukuran file terlalu besar (${(f.size / (1024 * 1024)).toFixed(1)} MB). Batas maksimum adalah 50 MB.`;
        file.value = null;
        return;
    }
    file.value = f;
};

const handleFileSelect = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        validateAndSetFile(input.files[0]);
    }
};

const handleDrop = (e: DragEvent) => {
    isDragging.value = false;
    if (e.dataTransfer?.files && e.dataTransfer.files[0]) {
        validateAndSetFile(e.dataTransfer.files[0]);
    }
};

const handleClose = () => {
    if (props.isSubmitting) return;
    emit("close");
};

const handleSubmit = () => {
    if (!file.value) {
        localError.value = "Silakan pilih file PDF naskah perbaikan terlebih dahulu.";
        return;
    }
    emit("submit", {
        file: file.value,
        notes: notes.value,
    });
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        @click.self="handleClose"
    >
        <div
            class="w-full max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl animate-in fade-in zoom-in-95 duration-200"
        >
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-white shadow-2xs">
                        <Upload class="h-4 w-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Unggah Naskah Revisi Baru
                        </h3>
                        <p class="text-xs text-slate-500">
                            {{ docCode }} • Versi
                            <span class="font-bold text-slate-900">{{ nextVersion }}</span>
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="handleClose"
                    class="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Error Message Banner -->
            <div
                v-if="errorMessage || localError"
                class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800 animate-in fade-in duration-200"
            >
                <AlertCircle class="h-4 w-4 shrink-0 text-rose-600 mt-0.5" />
                <span class="leading-relaxed">{{ errorMessage || localError }}</span>
            </div>

            <div
                v-if="success"
                class="flex flex-col items-center gap-2 py-4 text-center animate-in fade-in zoom-in-95 duration-200"
            >
                <div class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 shadow-2xs">
                    <CheckCircle2 class="h-6 w-6" />
                </div>
                <h4 class="text-sm font-bold text-slate-900">
                    Naskah Revisi Berhasil Diunggah!
                </h4>
                <p class="text-xs text-slate-500">
                    Status dokumen diperbarui menjadi Menunggu Pemeriksaan.
                </p>
            </div>

            <div v-else class="space-y-3.5">
                <div
                    v-if="!file"
                    class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed p-5 text-center transition-all"
                    :class="[
                        isDragging
                            ? 'border-blue-500 bg-blue-50/60 scale-[0.99]'
                            : 'border-slate-300 bg-slate-50/60 hover:border-slate-400 hover:bg-slate-100/50'
                    ]"
                    @click="fileInputRef?.click()"
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop"
                >
                    <CloudUpload class="h-7 w-7 text-slate-600" />
                    <p class="mt-1.5 text-xs font-semibold text-slate-800">
                        Pilih file PDF dokumen perbaikan
                    </p>
                    <p class="text-[11px] text-slate-400 mt-0.5">atau seret dan lepas berkas di sini (Maksimal 50 MB)</p>
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept=".pdf,application/pdf"
                        class="hidden"
                        @click.stop
                        @change="handleFileSelect"
                    />
                </div>

                <div
                    v-else
                    class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-2.5 shadow-2xs"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-600 shrink-0">
                            <FileText class="h-4 w-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-slate-900">
                                {{ file.name }}
                            </p>
                            <p class="text-[11px] text-slate-500 font-mono">
                                {{ (file.size / (1024 * 1024)).toFixed(2) }} MB
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="file = null"
                        class="cursor-pointer rounded-md p-1 text-slate-400 hover:bg-slate-200/60 hover:text-slate-700 transition-colors"
                        title="Hapus file"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-semibold text-slate-700">
                        Catatan Perbaikan
                    </label>
                    <textarea
                        v-model="notes"
                        rows="2"
                        placeholder="Ringkasan bagian yang disesuaikan atau catatan untuk reviewer..."
                        class="w-full rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-slate-900 focus:ring-1 focus:ring-slate-900/10 focus:outline-none transition-all"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <Button
                        variant="outline"
                        size="sm"
                        type="button"
                        class="h-8 rounded-lg text-xs font-medium cursor-pointer"
                        :disabled="isSubmitting"
                        @click="handleClose"
                    >
                        Batal
                    </Button>
                    <Button
                        size="sm"
                        type="button"
                        class="h-8 gap-1.5 rounded-lg bg-[#02549a] text-xs font-semibold text-white hover:bg-[#01417a] cursor-pointer disabled:opacity-50"
                        :disabled="!file || isSubmitting"
                        @click="handleSubmit"
                    >
                        <Upload class="h-3.5 w-3.5" />
                        {{ isSubmitting ? "Mengunggah..." : "Kirim Revisi" }}
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
