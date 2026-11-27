<script setup lang="ts">
import { Trash2 } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import type { VersiDokumen } from "@/types/documentDetail";

defineProps<{
    show: boolean;
    versionToDelete: VersiDokumen | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "confirm"): void;
}>();
</script>

<template>
    <div
        v-if="show && versionToDelete"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        @click.self="emit('close')"
    >
        <div class="w-full max-w-sm space-y-3.5 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                    <Trash2 class="h-4 w-4" />
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">
                        Hapus Versi {{ versionToDelete.versi }}?
                    </h3>
                    <p class="truncate text-xs text-slate-500">
                        {{ versionToDelete.nama_file }}
                    </p>
                </div>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed">
                Berkas ini belum diperiksa dan akan dibatalkan dari antrean sistem.
            </p>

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
                    class="h-8 gap-1.5 rounded-lg bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700"
                    @click="emit('confirm')"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                    Ya, Hapus
                </Button>
            </div>
        </div>
    </div>
</template>
