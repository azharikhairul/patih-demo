<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowUpRight,
    ClipboardCheck,
    Server,
} from '@lucide/vue';
import type { AktivitasSistem, Dokumen } from '@/types/admin';

import { computed } from 'vue';

const props = defineProps<{
    aktivitas: AktivitasSistem[];
    dokumenTerbaru?: Dokumen[];
    getStatusBadgeClass: (status: string) => string;
    activeUsers?: Array<{
        id: number | string;
        name: string;
        role: string;
        initials: string;
        instansi?: string;
    }>;
}>();

const userList = computed(() => {
    return props.activeUsers && props.activeUsers.length > 0 ? props.activeUsers : [];
});

// System service status items matching user specification (3 core services)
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
        <!-- Widget 1: Aktivitas Petugas Terbaru (Top Right Card) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center gap-2">
                <Activity class="h-4 w-4 text-emerald-600" />
                <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                    Aktivitas Petugas Terbaru
                </h4>
            </div>

            <!-- Avatar Pill Row -->
            <div v-if="userList.length > 0" class="flex flex-wrap items-center gap-2 pt-0.5">
                <div
                    v-for="user in userList"
                    :key="user.id"
                    class="group relative flex h-8 w-8 items-center justify-center rounded-full border border-emerald-200 bg-emerald-50 text-[11px] font-bold text-emerald-700 shadow-2xs hover:scale-105 transition-all cursor-pointer"
                    :title="`${user.name} (${user.role})`"
                >
                    {{ user.initials }}
                    <!-- Green Online Dot -->
                    <span
                        class="absolute bottom-0 right-0 h-2 w-2 rounded-full border-1.5 border-white bg-emerald-500"
                    ></span>
                </div>
            </div>
            <div v-else class="text-xs text-neutral-400 py-1">
                Belum ada pengguna aktif
            </div>
        </div>

        <!-- Widget 2: Status Layanan Sistem (Moved to Middle, No All Operational Badge, 3 Services) -->
        <!-- <div class="rounded-2xl border border-neutral-200/90 bg-white p-4 sm:p-5 shadow-2xs space-y-3.5">
            <div class="flex items-center gap-2 border-b border-neutral-100 pb-2.5">
                <Server class="h-4.5 w-4.5 text-emerald-600" />
                <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                    Status Layanan Sistem
                </h4>
            </div>
            <div class="space-y-2.5">
                <div
                    v-for="service in systemServices"
                    :key="service.name"
                    class="flex items-center justify-between gap-3 rounded-xl border border-neutral-100/90 bg-[#F9FAFB] p-2.5 sm:p-3 hover:bg-neutral-100/70 transition-colors"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                        <div class="min-w-0">
                            <h5 class="truncate text-xs font-bold text-neutral-900 leading-tight">
                                {{ service.name }}
                            </h5>
                        </div>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border border-emerald-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-emerald-700 shadow-2xs"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ service.status }}
                    </span>
                </div>
            </div>
        </div> -->

        <!-- Widget 3: Log Pemeriksaan Terkini (Moved to Bottom, Longer Card with 7 Activities) -->
        <div class="rounded-2xl border border-neutral-200/90 bg-white p-4 sm:p-5 shadow-2xs space-y-3.5">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-2.5">
                <div class="flex items-center gap-2">
                    <ClipboardCheck class="h-4 w-4 text-emerald-600" />
                    <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                        Log Pemeriksaan Terkini
                    </h4>
                </div>
                <Link
                    href="/admin/aktivitas"
                    class="text-[11px] font-semibold text-emerald-600 hover:text-emerald-700 hover:underline flex items-center gap-0.5"
                >
                    Lihat Semua
                    <ArrowUpRight class="h-3 w-3" />
                </Link>
            </div>

            <!-- List items with increased length & details -->
            <div v-if="aktivitas && aktivitas.length > 0" class="divide-y divide-neutral-100 space-y-2">
                <div
                    v-for="act in aktivitas.slice(0, 7)"
                    :key="act.id"
                    class="pt-2 first:pt-0 space-y-1 hover:bg-neutral-50/60 p-1.5 rounded-lg transition-colors"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-neutral-800">{{ act.user }}</span>
                        <span class="font-mono text-[10px] text-neutral-400">{{ act.waktu }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="truncate text-neutral-500 font-mono text-[10.5px]">
                            {{ act.dokumen_terkait || '-' }}
                        </span>
                        <span
                            class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[10px] font-medium shrink-0"
                            :class="getStatusBadgeClass(act.tipe === 'success' ? 'Selesai' : act.tipe === 'error' ? 'Perlu Perbaikan' : act.tipe === 'warning' ? 'Sedang Diperiksa' : 'Menunggu Pemeriksaan')"
                        >
                            {{ act.aksi }}
                        </span>
                    </div>
                    <p v-if="act.detail" class="text-[10px] text-neutral-400 line-clamp-1 leading-snug">
                        {{ act.detail }}
                    </p>
                </div>
            </div>
            <div v-else class="text-xs text-neutral-400 py-3 text-center">
                Belum ada log aktivitas tercatat
            </div>
        </div>
    </div>
</template>
