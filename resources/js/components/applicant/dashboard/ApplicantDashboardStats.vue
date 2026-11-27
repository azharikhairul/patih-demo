<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    FileText,
    Loader2,
} from '@lucide/vue';
import { computed } from 'vue';

export interface ApplicantStats {
    total_dokumen?: number;
    menunggu?: number;
    diproses?: number;
    revisi?: number;
    selesai?: number;
}

const props = defineProps<{
    stats: ApplicantStats;
}>();

const statsList = computed(() => [
    {
        key: 'total_dokumen',
        title: 'Total Dokumen',
        value: props.stats.total_dokumen ?? 0,
        icon: FileText,
        iconBg: 'bg-[#02549a] text-white',
        hoverBorder: 'hover:border-blue-200',
        desc: 'Draf naskah terdaftar',
    },
    {
        key: 'menunggu',
        title: 'Menunggu Pemeriksaan',
        value: props.stats.menunggu ?? 0,
        icon: Clock,
        iconBg: 'bg-amber-500 text-white',
        hoverBorder: 'hover:border-amber-200',
        desc: 'Dalam antrean verifikasi',
    },
    {
        key: 'diperiksa',
        title: 'Sedang Diperiksa',
        value: props.stats.diproses ?? 0,
        icon: Loader2,
        iconBg: 'bg-sky-600 text-white',
        hoverBorder: 'hover:border-sky-200',
        desc: 'Sedang ditelaah tim BPS',
    },
    {
        key: 'revisi',
        title: 'Perlu Perbaikan',
        value: props.stats.revisi ?? 0,
        icon: AlertTriangle,
        iconBg: 'bg-rose-500 text-white',
        hoverBorder: 'hover:border-rose-200',
        desc: 'Membutuhkan revisi draf',
    },
    {
        key: 'selesai',
        title: 'Selesai Disetujui',
        value: props.stats.selesai ?? 0,
        icon: CheckCircle2,
        iconBg: 'bg-emerald-600 text-white',
        hoverBorder: 'hover:border-emerald-200',
        desc: '100% Lolos telaah BPS',
    },
]);
</script>

<template>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-3.5">
        <div
            v-for="stat in statsList"
            :key="stat.key"
            class="group rounded-2xl border border-neutral-200/80 bg-white p-3.5 sm:p-4 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs flex flex-col justify-between"
            :class="stat.hoverBorder"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-neutral-500 tracking-wide truncate pr-1">
                    {{ stat.title }}
                </span>
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl shadow-2xs transition-transform duration-200 group-hover:scale-105"
                    :class="stat.iconBg"
                >
                    <component
                        :is="stat.icon"
                        class="h-4 w-4"
                        :class="{ 'animate-spin': stat.key === 'diperiksa' }"
                    />
                </div>
            </div>

            <div class="mt-3">
                <span class="font-mono text-2xl sm:text-3xl font-extrabold tracking-tight text-neutral-900">
                    {{ stat.value }}
                </span>
                <p class="mt-0.5 text-[11px] text-neutral-400 font-medium truncate">
                    {{ stat.desc }}
                </p>
            </div>
        </div>
    </div>
</template>
