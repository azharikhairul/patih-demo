<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, GitCompare, Printer } from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    document: {
        id: number;
        docCode: string;
        judul: string;
        versi: string;
        detail_url: string;
        workspace_url: string;
    };
    availableVersionsCount: number;
}>();

const handlePrint = () => {
    window.print();
};
</script>

<template>
    <div>
        <!-- Top Navbar -->
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-neutral-200 bg-white px-4 md:px-6 shadow-2xs print:hidden">
            <!-- Left: Back Button & Title -->
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    :href="document.workspace_url"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900"
                    title="Kembali ke Workspace Pemeriksaan"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <GitCompare class="h-4 w-4 text-blue-600 shrink-0" />
                        <h1 class="truncate text-xs md:text-sm font-bold text-neutral-900 max-w-xs sm:max-w-md lg:max-w-xl">
                            Tabel Perbandingan Revisi: {{ document.judul }}
                        </h1>
                        <span class="hidden sm:inline-flex rounded-md bg-blue-50 border border-blue-200 px-2 py-0.5 text-[10px] font-bold text-blue-700 font-mono">
                            {{ availableVersionsCount }} Versi Tersedia
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right: Actions -->
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    @click="handlePrint"
                    class="h-8 cursor-pointer items-center gap-1.5 rounded-lg border-neutral-200 text-xs text-neutral-700 hover:bg-neutral-100"
                    title="Cetak atau Simpan Matriks Sebagai PDF"
                >
                    <Printer class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Cetak Matriks</span>
                </Button>

                <Button
                    size="sm"
                    class="h-8 cursor-pointer items-center gap-1.5 rounded-lg bg-[#02549a] px-3 text-xs font-semibold text-white shadow-2xs hover:bg-[#01417a]"
                    as-child
                >
                    <Link :href="document.workspace_url">
                        <span>Ke Workspace</span>
                        <ArrowRight class="h-3.5 w-3.5" />
                    </Link>
                </Button>
            </div>
        </header>

        <!-- Breadcrumbs & Quick Info -->
        <div class="mx-auto max-w-7xl px-4 pt-6 md:px-6 flex flex-wrap items-center justify-between gap-2 text-xs text-neutral-500">
            <div class="flex items-center gap-1.5 font-medium">
                <Link :href="document.detail_url" class="hover:text-neutral-900 hover:underline">Detail Dokumen</Link>
                <span>/</span>
                <Link :href="document.workspace_url" class="hover:text-neutral-900 hover:underline">Workspace Pemeriksaan</Link>
                <span>/</span>
                <span class="font-bold text-neutral-900">Tabel Perbandingan Revisi</span>
            </div>
            <div class="text-[11px] text-neutral-400">
                Membandingkan hasil pemenuhan standar kriteria BPS antar siklus evaluasi naskah
            </div>
        </div>
    </div>
</template>
