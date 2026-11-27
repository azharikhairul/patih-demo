<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    BarChart3,
    CheckCircle2,
    PieChart,
    TrendingUp,
} from '@lucide/vue';
import type { RingkasanStatistikAdmin } from '@/types/admin';

const props = defineProps<{
    ringkasan: RingkasanStatistikAdmin;
}>();

// 6-Month Monthly Trend Dataset
const monthlyData = ref([
    { month: 'Apr', total: 18, selesai: 14, revisi: 4 },
    { month: 'Mei', total: 22, selesai: 17, revisi: 5 },
    { month: 'Jun', total: 25, selesai: 20, revisi: 3 },
    { month: 'Jul', total: 28, selesai: 23, revisi: 4 },
    { month: 'Agu', total: 32, selesai: 26, revisi: 4 },
    { month: 'Sep', total: 36, selesai: 31, revisi: 3 },
]);

const hoveredMonth = ref<(typeof monthlyData.value)[0] | null>(null);

// Status Distribution Calculation
const statusDistribution = computed(() => {
    const total = props.ringkasan.total_dokumen || 128;
    const selesai = props.ringkasan.selesai || 94;
    const menunggu = props.ringkasan.menunggu_pemeriksaan || 14;
    const revisi = props.ringkasan.memerlukan_perbaikan || 12;
    const proses = props.ringkasan.sedang_diperiksa || 8;

    return [
        {
            label: 'Selesai Disetujui',
            count: selesai,
            percent: Math.round((selesai / total) * 100),
            color: '#10b981', // emerald-500
            bgClass: 'bg-emerald-500',
        },
        {
            label: 'Menunggu Antrean',
            count: menunggu,
            percent: Math.round((menunggu / total) * 100),
            color: '#f59e0b', // amber-500
            bgClass: 'bg-amber-500',
        },
        {
            label: 'Perlu Perbaikan',
            count: revisi,
            percent: Math.round((revisi / total) * 100),
            color: '#f43f5e', // rose-500
            bgClass: 'bg-rose-500',
        },
        {
            label: 'Sedang Diperiksa',
            count: proses,
            percent: Math.round((proses / total) * 100),
            color: '#3b82f6', // blue-500
            bgClass: 'bg-blue-500',
        },
    ];
});

// SVG Donut calculation
const circumference = 2 * Math.PI * 40; // r=40 -> ~251.32
const donutSegments = computed(() => {
    let accumulatedOffset = 0;
    const total = props.ringkasan.total_dokumen || 128;
    return statusDistribution.value.map((item) => {
        const strokeDasharray = `${(item.count / total) * circumference} ${circumference}`;
        const strokeDashoffset = -accumulatedOffset;
        accumulatedOffset += (item.count / total) * circumference;
        return {
            ...item,
            strokeDasharray,
            strokeDashoffset,
        };
    });
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <!-- Chart 1: Tren Bulanan (7 Cols) -->
        <div class="lg:col-span-7 rounded-2xl border border-neutral-200/90 bg-white p-4 sm:p-5 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-neutral-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100">
                        <BarChart3 class="h-4 w-4" />
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                            Tren Pengajuan & Verifikasi
                        </h4>
                        <p class="text-[11px] text-neutral-400">
                            Aktivitas berkas 6 bulan terakhir
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 self-start sm:self-auto rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                    <TrendingUp class="h-3 w-3" />
                    <span>+18.4% Throughput</span>
                </div>
            </div>

            <!-- SVG Bar Chart -->
            <div class="relative pt-2">
                <!-- Hover Tooltip -->
                <div
                    v-if="hoveredMonth"
                    class="pointer-events-none absolute right-2 top-0 rounded-lg border border-neutral-200 bg-white/95 px-3 py-1.5 text-[11px] shadow-sm backdrop-blur-xs z-10"
                >
                    <span class="font-bold text-neutral-800">{{ hoveredMonth.month }}:</span>
                    <span class="ml-1 text-emerald-600 font-semibold">{{ hoveredMonth.selesai }} Disetujui</span>,
                    <span class="ml-1 text-rose-500 font-semibold">{{ hoveredMonth.revisi }} Revisi</span>
                </div>

                <div class="h-48 w-full flex items-end justify-between gap-2 sm:gap-4 px-1 pt-6 pb-2 border-b border-neutral-100">
                    <div
                        v-for="item in monthlyData"
                        :key="item.month"
                        class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer"
                        @mouseenter="hoveredMonth = item"
                        @mouseleave="hoveredMonth = null"
                    >
                        <!-- Grouped Bars -->
                        <div class="w-full max-w-[36px] flex items-end justify-center gap-1 h-full">
                            <!-- Total / Masuk (Blue) -->
                            <div
                                class="w-2.5 sm:w-3.5 rounded-t-md bg-blue-500/80 transition-all duration-300 group-hover:bg-blue-600"
                                :style="{ height: `${(item.total / 40) * 100}%` }"
                            ></div>
                            <!-- Selesai (Emerald) -->
                            <div
                                class="w-2.5 sm:w-3.5 rounded-t-md bg-[#00b074] transition-all duration-300 group-hover:bg-[#009562]"
                                :style="{ height: `${(item.selesai / 40) * 100}%` }"
                            ></div>
                            <!-- Revisi (Rose) -->
                            <div
                                class="w-2.5 sm:w-3.5 rounded-t-md bg-rose-400 transition-all duration-300 group-hover:bg-rose-500"
                                :style="{ height: `${(item.revisi / 40) * 100}%` }"
                            ></div>
                        </div>

                        <!-- X Axis Label -->
                        <span class="mt-2 text-[10px] sm:text-xs font-semibold text-neutral-500 group-hover:text-neutral-900 transition-colors">
                            {{ item.month }}
                        </span>
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center justify-center gap-4 pt-3 text-[11px] font-medium text-neutral-600">
                    <div class="flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-blue-500"></span>
                        <span>Total Masuk</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-[#00b074]"></span>
                        <span>Selesai Disetujui</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-rose-400"></span>
                        <span>Perlu Revisi</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 2: Analitik Kepatuhan & Donut Distribusi (5 Cols) -->
        <div class="lg:col-span-5 rounded-2xl border border-neutral-200/90 bg-white p-4 sm:p-5 shadow-2xs space-y-4 flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600 border border-teal-100">
                        <PieChart class="h-4 w-4" />
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-neutral-900">
                            Distribusi & Kepatuhan
                        </h4>
                        <p class="text-[11px] text-neutral-400">
                            Rasio status naskah keseluruhan
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1 text-[11px] font-semibold text-emerald-600">
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    <span>88.5% Kepatuhan</span>
                </div>
            </div>

            <!-- Donut SVG + Legend List -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-5 pt-1">
                <!-- SVG Circle -->
                <div class="relative flex shrink-0 items-center justify-center">
                    <svg class="h-32 w-32 -rotate-90 transform" viewBox="0 0 100 100">
                        <!-- Background Circle -->
                        <circle
                            cx="50"
                            cy="50"
                            r="40"
                            stroke="#f3f4f6"
                            stroke-width="12"
                            fill="transparent"
                        />
                        <!-- Donut Slices -->
                        <circle
                            v-for="seg in donutSegments"
                            :key="seg.label"
                            cx="50"
                            cy="50"
                            r="40"
                            fill="transparent"
                            stroke-width="12"
                            :stroke="seg.color"
                            :stroke-dasharray="seg.strokeDasharray"
                            :stroke-dashoffset="seg.strokeDashoffset"
                            class="transition-all duration-500"
                        />
                    </svg>

                    <!-- Center text -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="font-mono text-xl font-extrabold text-neutral-900">
                            73%
                        </span>
                        <span class="text-[9px] font-bold text-neutral-400 uppercase tracking-wider">
                            Disetujui
                        </span>
                    </div>
                </div>

                <!-- Legend Breakdown -->
                <div class="w-full space-y-2 text-xs">
                    <div
                        v-for="item in statusDistribution"
                        :key="item.label"
                        class="flex items-center justify-between text-[11px]"
                    >
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full" :class="item.bgClass"></span>
                            <span class="font-medium text-neutral-700">{{ item.label }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-neutral-900">{{ item.count }}</span>
                            <span class="rounded bg-neutral-100 px-1 py-0.5 font-mono text-[10px] text-neutral-500 font-semibold">
                                {{ item.percent }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mini Summary Note -->
            <div class="rounded-xl border border-neutral-100 bg-neutral-50/70 p-2.5 text-[11px] text-neutral-500 flex items-center justify-between">
                <span>Rata-rata waktu telaah naskah:</span>
                <span class="font-mono font-bold text-neutral-800">~4.2 Menit / Dokumen</span>
            </div>
        </div>
    </div>
</template>
