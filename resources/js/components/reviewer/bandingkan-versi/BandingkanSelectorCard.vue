<script setup lang="ts">
import { AlertTriangle, ArrowRight, CheckCheck, CheckCircle2 } from '@lucide/vue';
import type { AvailableVersion } from '@/pages/reviewer/BandingkanVersi.vue';

defineProps<{
    availableVersions: AvailableVersion[];
    selectedVersionA: number;
    selectedVersionB: number;
    versionAData?: AvailableVersion;
    versionBData?: AvailableVersion;
    diffStats: {
        total: number;
        resolved: number;
        unresolved: number;
        verification: number;
        consistent: number;
        regression: number;
        totalChanged: number;
    };
}>();

const emit = defineEmits<{
    (e: 'update:selectedVersionA', val: number): void;
    (e: 'update:selectedVersionB', val: number): void;
}>();
</script>

<template>
    <div class="rounded-2xl border border-neutral-200 bg-white p-4 md:p-5 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Left: Selectors for Comparison Pair -->
            <div class="space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-400">
                    Pilih Versi Naskah yang Dibandingkan:
                </span>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <!-- Versi A (Pembanding) -->
                    <div class="flex items-center gap-2 rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-1.5 shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Versi A (Lama):</span>
                        <select
                            :value="selectedVersionA"
                            @change="emit('update:selectedVersionA', Number(($event.target as HTMLSelectElement).value))"
                            class="cursor-pointer font-mono text-xs font-bold text-neutral-900 bg-transparent focus:outline-hidden"
                        >
                            <option v-for="v in availableVersions" :key="'a-' + v.versi" :value="v.versi">
                                {{ v.versiLabel }} ({{ v.created_at }}) • {{ v.status }}
                            </option>
                        </select>
                    </div>

                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-blue-600 border border-blue-200 shrink-0">
                        <ArrowRight class="h-4 w-4" />
                    </div>

                    <!-- Versi B (Revisi) -->
                    <div class="flex items-center gap-2 rounded-xl border border-blue-400 bg-blue-50/70 px-3 py-1.5 shadow-2xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Versi B (Revisi):</span>
                        <select
                            :value="selectedVersionB"
                            @change="emit('update:selectedVersionB', Number(($event.target as HTMLSelectElement).value))"
                            class="cursor-pointer font-mono text-xs font-bold text-blue-950 bg-transparent focus:outline-hidden"
                        >
                            <option v-for="v in availableVersions" :key="'b-' + v.versi" :value="v.versi">
                                {{ v.versiLabel }} ({{ v.created_at }}) • {{ v.status }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Right: Quick Executive Progression Badges (Kritis, Mayor, Minor) -->
            <div class="flex flex-wrap items-center gap-2 md:gap-2.5">
                <!-- Kritis Progress -->
                <div
                    class="flex flex-col justify-center rounded-xl border border-rose-200 bg-rose-50/80 px-3 py-1.5 shadow-2xs"
                    title="Temuan Kritis (Blocker Publikasi)"
                >
                    <span class="text-[9px] font-bold uppercase tracking-wider text-rose-600">Kritis</span>
                    <div class="flex items-baseline gap-1 mt-0.5">
                        <span class="font-mono text-sm font-bold text-rose-900">
                            {{ versionAData?.stats?.kritis ?? 0 }} ➔ {{ versionBData?.stats?.kritis ?? 0 }}
                        </span>
                    </div>
                </div>

                <!-- Mayor Progress -->
                <div
                    class="flex flex-col justify-center rounded-xl border border-amber-200 bg-amber-50/80 px-3 py-1.5 shadow-2xs"
                    title="Temuan Mayor (Perlu Tindak Lanjut)"
                >
                    <span class="text-[9px] font-bold uppercase tracking-wider text-amber-600">Mayor</span>
                    <div class="flex items-baseline gap-1 mt-0.5">
                        <span class="font-mono text-sm font-bold text-amber-900">
                            {{ versionAData?.stats?.mayor ?? 0 }} ➔ {{ versionBData?.stats?.mayor ?? 0 }}
                        </span>
                    </div>
                </div>

                <!-- Minor Progress -->
                <div
                    class="flex flex-col justify-center rounded-xl border border-blue-200 bg-blue-50/80 px-3 py-1.5 shadow-2xs"
                    title="Temuan Minor (Saran Format / Redaksi)"
                >
                    <span class="text-[9px] font-bold uppercase tracking-wider text-blue-600">Minor</span>
                    <div class="flex items-baseline gap-1 mt-0.5">
                        <span class="font-mono text-sm font-bold text-blue-900">
                            {{ versionAData?.stats?.minor ?? 0 }} ➔ {{ versionBData?.stats?.minor ?? 0 }}
                        </span>
                    </div>
                </div>

                <!-- Resolved Counter -->
                <div class="flex flex-col justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 shadow-2xs">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-600">Diperbaiki</span>
                    <div class="flex items-center gap-1.5 mt-0.5 text-emerald-900">
                        <CheckCheck class="h-3.5 w-3.5 text-emerald-600" />
                        <span class="font-mono text-sm font-bold">{{ diffStats.resolved }}</span>
                    </div>
                </div>

                <!-- Consistent Counter -->
                <div class="flex flex-col justify-center rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-1.5 shadow-2xs">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-neutral-500">Tetap Sesuai</span>
                    <div class="flex items-center gap-1.5 mt-0.5 text-neutral-800">
                        <CheckCircle2 class="h-3.5 w-3.5 text-neutral-400" />
                        <span class="font-mono text-sm font-bold">{{ diffStats.consistent }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
