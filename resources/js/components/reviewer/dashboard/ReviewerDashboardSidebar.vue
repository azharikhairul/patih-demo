<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowUpRight,
    CheckCircle2,
    Clock,
    FileText,
    Server,
} from '@lucide/vue';
import type { AktivitasSistem } from '@/types/admin';

defineProps<{
    aktivitas: AktivitasSistem[];
    antreanMenunggu?: number;
    antreanDiproses?: number;
}>();

// System service status items relevant to AI inspection
const systemServices = [
    {
        name: 'Vision AI Engine',
        status: 'Online',
    },
    {
        name: 'Gemini API',
        status: 'Online',
    },
    {
        name: 'PDF Processor Engine',
        status: 'Online',
    },
];
</script>

<template>
    <div class="space-y-4">
        <!-- Widget 1: Antrean Prioritas Pemeriksaan (Top Right Card) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Clock class="h-4 w-4 text-[#02549a]" />
                    <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                        Antrean Pemeriksaan
                    </h4>
                </div>
                <span class="inline-flex items-center rounded-md bg-blue-50 border border-blue-200 px-1.5 py-0.5 text-[10px] font-bold text-[#02549a]">
                    Aktif
                </span>
            </div>

            <!-- Summary Chips -->
            <div class="grid grid-cols-2 gap-2 pt-0.5">
                <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-2.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600 block">Menunggu</span>
                    <span class="text-lg font-mono font-extrabold text-amber-900 leading-tight">
                        {{ antreanMenunggu ?? 14 }}
                    </span>
                    <span class="text-[10px] text-amber-700/80 block mt-0.5">Naskah Baru</span>
                </div>
                <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-2.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600 block">Diproses</span>
                    <span class="text-lg font-mono font-extrabold text-sky-900 leading-tight">
                        {{ antreanDiproses ?? 8 }}
                    </span>
                    <span class="text-[10px] text-sky-700/80 block mt-0.5">Di Workspace</span>
                </div>
            </div>

            <Link
                href="/reviewer/dokumen"
                class="flex items-center justify-center gap-1.5 rounded-xl bg-neutral-50 hover:bg-neutral-100 border border-neutral-200/80 py-2 text-xs font-semibold text-[#02549a] transition-colors"
            >
                Buka Antrean Lengkap
                <ArrowUpRight class="h-3.5 w-3.5" />
            </Link>
        </div>

        <!-- Widget 2: Status Layanan Sistem (Middle Right Card) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-3.5 sm:p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Server class="h-4 w-4 text-emerald-600" />
                    <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                        Status Layanan AI
                    </h4>
                </div>
            </div>

            <div class="space-y-2">
                <div
                    v-for="service in systemServices"
                    :key="service.name"
                    class="flex items-center justify-between text-xs py-1 border-b border-neutral-100 last:border-0"
                >
                    <span class="text-neutral-700 font-medium">{{ service.name }}</span>
                    <div class="flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-emerald-700 font-semibold text-[11px]">{{ service.status }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Widget 3: Log Pemeriksaan Terkini (Bottom Right Card) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-3.5 sm:p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Activity class="h-4 w-4 text-blue-600" />
                    <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                        Log Pemeriksaan Terkini
                    </h4>
                </div>
            </div>

            <div class="space-y-3 max-h-[380px] overflow-y-auto pr-1">
                <div
                    v-for="item in aktivitas"
                    :key="item.id"
                    class="flex items-start gap-2.5 text-xs pb-2.5 border-b border-neutral-100 last:border-0 last:pb-0"
                >
                    <div
                        class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-white text-[10px]"
                        :class="{
                            'bg-emerald-500': item.tipe === 'success',
                            'bg-blue-500': item.tipe === 'info',
                            'bg-amber-500': item.tipe === 'warning',
                            'bg-rose-500': item.tipe === 'error',
                        }"
                    >
                        <CheckCircle2 v-if="item.tipe === 'success'" class="h-3 w-3" />
                        <Activity v-else-if="item.tipe === 'warning'" class="h-3 w-3" />
                        <FileText v-else class="h-3 w-3" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-semibold text-neutral-800 truncate">
                                {{ item.aksi }}
                            </span>
                            <span class="text-[10px] text-neutral-400 shrink-0">
                                {{ item.waktu }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-neutral-500 line-clamp-2 leading-relaxed">
                            {{ item.detail }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
