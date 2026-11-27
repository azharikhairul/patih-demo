<script setup lang="ts">
import {
    ArrowUp,
    CheckCircle2,
    Search,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { ItemPemeriksaan } from '@/data/mockHasilPemeriksaan';

defineProps<{
    filteredItems: ItemPemeriksaan[];
    babList: string[];
    activeBabFilter: string;
    searchQuery: string;
    statusFilterOptions: Array<{
        label: string;
        value: string;
        count: number;
        dotClass: string;
    }>;
    activeStatusFilter: string;
    getItemStatusBadge: (status: string) => {
        badgeClass: string;
        dotClass: string;
        icon: any;
        label: string;
    };
}>();

const emit = defineEmits<{
    (e: 'scrollToVisual'): void;
    (e: 'update:activeBabFilter', val: string): void;
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:activeStatusFilter', val: string): void;
}>();
</script>

<template>
    <div
        id="tabel-rincian"
        class="rounded-xl sm:rounded-2xl border border-slate-200/90 bg-white shadow-xs overflow-hidden space-y-4 p-4 sm:p-6"
    >
        <!-- Header Tabel & Search / Filter -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-200/80 pb-4">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                    <CheckCircle2 class="h-4 w-4 text-slate-700" />
                    <span>Tabel Rincian Hasil Pemeriksaan</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Menampilkan {{ filteredItems.length }} kriteria kelaikan publikasi
                </p>
            </div>

            <!-- Right Header Actions: Back to Visual + Bab Filter + Search Box -->
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    variant="ghost"
                    size="sm"
                    class="h-8 gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100"
                    @click="emit('scrollToVisual')"
                >
                    <ArrowUp class="h-3.5 w-3.5" />
                    <span class="hidden sm:inline">Ke Inspeksi Visual</span>
                </Button>

                <select
                    :value="activeBabFilter"
                    @change="emit('update:activeBabFilter', ($event.target as HTMLSelectElement).value)"
                    class="rounded-lg border border-slate-300 bg-slate-50/50 px-2.5 py-1.5 text-xs text-slate-700 focus:border-slate-900 focus:bg-white focus:outline-hidden transition-all shadow-2xs"
                >
                    <option v-for="bab in babList" :key="bab" :value="bab">
                        {{ bab === 'Semua' ? 'Semua Bab' : bab }}
                    </option>
                </select>

                <div class="relative w-full sm:w-56 shrink-0">
                    <Search class="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-slate-400" />
                    <input
                        :value="searchQuery"
                        @input="emit('update:searchQuery', ($event.target as HTMLInputElement).value)"
                        type="text"
                        placeholder="Cari kriteria atau temuan..."
                        class="w-full rounded-lg border border-slate-300 bg-slate-50/50 pl-8 pr-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:bg-white focus:outline-hidden transition-all shadow-2xs"
                    />
                </div>
            </div>
        </div>

        <!-- Status Quick Filter Pills -->
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <button
                v-for="st in statusFilterOptions"
                :key="st.value"
                type="button"
                @click="emit('update:activeStatusFilter', st.value)"
                class="cursor-pointer inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold border transition-all shadow-2xs"
                :class="
                    activeStatusFilter === st.value
                        ? 'bg-[#02549a] text-white border-[#02549a]'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                "
            >
                <span class="h-1.5 w-1.5 rounded-full" :class="st.dotClass" />
                <span>{{ st.label }}</span>
                <span
                    class="rounded-full px-1.5 py-0.2 text-[10px] font-mono font-bold"
                    :class="
                        activeStatusFilter === st.value
                            ? 'bg-white/25 text-white'
                            : 'bg-slate-100 text-slate-700'
                    "
                >
                    {{ st.count }}
                </span>
            </button>
        </div>

        <!-- Container Tabel -->
        <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse min-w-[580px]">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/75 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-2.5 px-3.5 w-56 sm:w-64">Kriteria & Halaman</th>
                            <th class="py-2.5 px-3.5">Hasil Pemeriksaan</th>
                            <th class="py-2.5 px-3.5 w-36 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="item in filteredItems"
                            :key="item.kode"
                            class="transition-colors hover:bg-slate-50/50 bg-white"
                            :class="[
                                item.status === 'Perlu Perbaikan'
                                    ? 'border-l-4 border-l-rose-500'
                                    : item.status === 'Verifikasi Manual'
                                      ? 'border-l-4 border-l-amber-500'
                                      : 'border-l-4 border-l-transparent'
                            ]"
                        >
                            <td class="py-3 px-3.5 align-top">
                                <div class="font-semibold text-slate-900 leading-snug">
                                    {{ item.nama }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 font-medium">
                                    {{ item.halaman }}
                                </div>
                            </td>

                            <td class="py-3 px-3.5 align-top leading-relaxed">
                                <p
                                    :class="
                                        item.status === 'Perlu Perbaikan'
                                            ? 'font-medium text-slate-900'
                                            : 'text-slate-700'
                                    "
                                >
                                    {{ item.temuan }}
                                </p>
                                <div
                                    v-if="item.status !== 'Lolos' && item.standar"
                                    class="text-[11px] text-slate-500 mt-1 flex flex-wrap items-baseline gap-1"
                                >
                                    <span class="font-medium text-slate-600">Standar acuan:</span>
                                    <span>{{ item.standar }}</span>
                                </div>
                            </td>

                            <td class="py-3 px-3.5 align-top text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-[11px] font-semibold shadow-2xs whitespace-nowrap"
                                    :class="getItemStatusBadge(item.status).badgeClass"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="getItemStatusBadge(item.status).dotClass"
                                    />
                                    {{ item.status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
