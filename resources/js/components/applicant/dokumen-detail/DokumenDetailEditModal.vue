<script setup lang="ts">
import { ref, watch } from "vue";
import { Check, CheckCircle2, CloudUpload, FileText, Pencil, X } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import type { VersiDokumen } from "@/types/documentDetail";

const props = defineProps<{
    show: boolean;
    currentVersion: VersiDokumen;
    isSubmitting: boolean;
    success: boolean;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "save", payload: { file: File | null; notes: string }): void;
}>();

const editFileInputRef = ref<HTMLInputElement | null>(null);
const editFile = ref<File | null>(null);
const editNotes = ref("");

watch(
    () => props.show,
    (newVal) => {
        if (newVal) {
            editFile.value = null;
            editNotes.value = props.currentVersion.keterangan || "";
        }
    },
    { immediate: true }
);

const handleEditFileSelect = (e: Event) => {
    const input = e.target as HTMLInputElement;
    if (input.files && input.files.length > 0) {
        editFile.value = input.files[0];
    }
};

const handleSave = () => {
    emit("save", {
        file: editFile.value,
        notes: editNotes.value,
    });
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        @click.self="emit('close')"
    >
        <div class="w-full max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#02549a] text-white shadow-2xs">
                        <Pencil class="h-4 w-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Ubah Berkas / Catatan
                        </h3>
                        <p class="text-xs text-slate-500">
                            Versi {{ currentVersion.versi }}
                        </p>
                    </div>
                </div>
                <button
                    @click="emit('close')"
                    class="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div
                v-if="success"
                class="flex flex-col items-center gap-2 py-4 text-center"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <CheckCircle2 class="h-6 w-6" />
                </div>
                <h4 class="text-sm font-bold text-slate-900">
                    Perubahan Berhasil Disimpan!
                </h4>
            </div>

            <div v-else class="space-y-3.5">
                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <FileText class="h-4 w-4 text-slate-700 shrink-0" />
                        <span class="truncate font-semibold text-slate-800 text-xs">
                            {{ currentVersion.nama_file }}
                        </span>
                    </div>
                    <span class="font-mono text-xs text-slate-500 shrink-0">
                        {{ currentVersion.ukuran }}
                    </span>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-semibold text-slate-700">
                        Ganti Berkas (opsional)
                    </label>
                    <div
                        v-if="!editFile"
                        class="flex cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50/50 p-3.5 text-center hover:bg-slate-50"
                        @click="editFileInputRef?.click()"
                    >
                        <CloudUpload class="h-6 w-6 text-slate-400" />
                        <p class="mt-1 text-xs font-medium text-slate-700">
                            Klik untuk memilih berkas pengganti
                        </p>
                        <input
                            ref="editFileInputRef"
                            type="file"
                            accept=".pdf"
                            class="hidden"
                            @change="handleEditFileSelect"
                        />
                    </div>
                    <div
                        v-else
                        class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs"
                    >
                        <span class="truncate font-semibold text-slate-900">
                            {{ editFile.name }}
                        </span>
                        <button
                            @click="editFile = null"
                            class="text-slate-400 hover:text-slate-700"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-semibold text-slate-700">
                        Keterangan Pengajuan
                    </label>
                    <textarea
                        v-model="editNotes"
                        rows="2"
                        class="w-full rounded-lg border border-slate-200 bg-white p-2 text-xs text-slate-900 focus:border-slate-900 focus:outline-none"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-8 rounded-lg text-xs font-medium"
                        @click="emit('close')"
                    >
                        Batal
                    </Button>
                    <Button
                        size="sm"
                        class="h-8 gap-1.5 rounded-lg bg-[#02549a] text-xs font-semibold text-white hover:bg-[#01417a]"
                        :disabled="isSubmitting"
                        @click="handleSave"
                    >
                        <Check class="h-3.5 w-3.5" />
                        {{ isSubmitting ? "Menyimpan..." : "Simpan Perubahan" }}
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
