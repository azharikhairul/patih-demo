<script setup lang="ts">
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    FileText,
    Loader2,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import type { RingkasanStatistikAdmin } from '@/types/admin';

const props = defineProps<{
    ringkasan: RingkasanStatistikAdmin;
}>();

const statsList = computed(() => [
    {
        key: 'pengguna',
        title: 'Users',
        value: props.ringkasan.total_pengguna ?? 0,
        icon: Users,
        iconBg: 'bg-indigo-600 text-white',
        hoverBorder: 'hover:border-indigo-200',
        desc: 'Pengguna terdaftar',
    },
    {
        key: 'total_dokumen',
        title: 'Total Dokumen',
        value: props.ringkasan.total_dokumen ?? 0,
        icon: FileText,
        iconBg: 'bg-[#02549a] text-white',
        hoverBorder: 'hover:border-blue-200',
        desc: 'Naskah masuk sistem',
    },
    {
        key: 'menunggu',
        title: 'Menunggu Pemeriksaan',
        value: props.ringkasan.menunggu_pemeriksaan ?? 0,
        icon: Clock,
        iconBg: 'bg-amber-500 text-white',
        hoverBorder: 'hover:border-amber-200',
        desc: 'Dalam antrean verifikasi',
    },
    {
        key: 'diperiksa',
        title: 'Sedang Diperiksa',
        value: props.ringkasan.sedang_diperiksa ?? 0,
        icon: Loader2,
        iconBg: 'bg-sky-600 text-white',
        hoverBorder: 'hover:border-sky-200',
        desc: 'Aktif di workspace',
    },
    {
        key: 'revisi',
        title: 'Perlu Perbaikan',
        value: props.ringkasan.memerlukan_perbaikan ?? 0,
        icon: AlertTriangle,
        iconBg: 'bg-rose-500 text-white',
        hoverBorder: 'hover:border-rose-200',
        desc: 'Catatan belum tuntas',
    },
    {
        key: 'selesai',
        title: 'Selesai Disetujui',
        value: props.ringkasan.selesai ?? 0,
        icon: CheckCircle2,
        iconBg: 'bg-emerald-600 text-white',
        hoverBorder: 'hover:border-emerald-200',
        desc: '100% Lolos pedoman BPS',
    },
]);
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4">
        <div
            v-for="stat in statsList"
            :key="stat.key"
            class="group rounded-2xl border border-neutral-200/80 bg-white p-4 sm:p-5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs flex flex-col justify-between"
            :class="stat.hoverBorder"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-neutral-500 tracking-wide">
                    {{ stat.title }}
                </span>
                <div
                    class="flex h-9 w-9 items-center justify-center rounded-xl shadow-2xs transition-transform duration-200 group-hover:scale-105"
                    :class="stat.iconBg"
                >
                    <component
                        :is="stat.icon"
                        class="h-4.5 w-4.5"
                        :class="{ 'animate-spin': stat.key === 'diperiksa' }"
                    />
                </div>
            </div>

            <div class="mt-3.5">
                <span class="font-mono text-2xl sm:text-3xl font-extrabold tracking-tight text-neutral-900">
                    {{ stat.value }}
                </span>
                <p class="mt-0.5 text-[11px] text-neutral-400 font-medium">
                    {{ stat.desc }}
                </p>
            </div>
        </div>
    </div>
</template>
