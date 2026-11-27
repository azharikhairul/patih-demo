<script setup lang="ts">
import {
    AlertCircle,
    AlertTriangle,
    Bot,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    Clock,
    HelpCircle,
    Info,
    Minus,
    Search,
    X,
    XCircle,
} from '@lucide/vue';
import type { DiffRuleItem } from '@/pages/reviewer/BandingkanVersi.vue';

defineProps<{
    searchQuery: string;
    diffFilter: string;
    categoryFilter: string;
    availableCategories: string[];
    diffRules: DiffRuleItem[];
    filteredDiffRules: DiffRuleItem[];
    expandedRowCodes: Set<string>;
    diffStats: {
        total: number;
        kritis?: number;
        mayor?: number;
        minor?: number;
        resolved: number;
        unresolved: number;
        verification: number;
        consistent: number;
        regression: number;
        totalChanged: number;
    };
    selectedVersionA: number;
    selectedVersionB: number;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:diffFilter', val: any): void;
    (e: 'update:categoryFilter', val: string): void;
    (e: 'toggleExpandRow', ruleCode: string): void;
    (e: 'expandAll'): void;
    (e: 'collapseAll'): void;
}>();
</script>

<template>
    <div class="space-y-4">
        <!-- Table Controls: Search, Filter & Expand/Collapse -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-neutral-200 bg-white p-3 shadow-2xs">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-[220px] max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-neutral-400" />
                <input
                    :value="searchQuery"
                    @input="emit('update:searchQuery', ($event.target as HTMLInputElement).value)"
                    type="text"
                    placeholder="Cari kode aturan, nama standar, atau temuan..."
                    class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 pl-9 pr-8 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-blue-500 focus:bg-white focus:outline-hidden"
                />
                <button
                    v-if="searchQuery"
                    @click="emit('update:searchQuery', '')"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Filter -->
                <div class="flex items-center gap-1.5 text-xs text-neutral-600">
                    <span class="text-[11px] font-semibold text-neutral-500 hidden sm:inline">Status Evaluasi:</span>
                    <select
                        :value="diffFilter"
                        @change="emit('update:diffFilter', ($event.target as HTMLSelectElement).value)"
                        class="h-8 rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 text-xs font-semibold text-neutral-800 focus:bg-white focus:outline-hidden"
                    >
                        <option value="semua">Semua Status ({{ diffStats.total }})</option>
                        <option value="kritis">Kritis ({{ diffStats.kritis ?? 0 }})</option>
                        <option value="mayor">Mayor ({{ diffStats.mayor ?? 0 }})</option>
                        <option value="minor">Minor ({{ diffStats.minor ?? 0 }})</option>
                        <option value="resolved">Sudah Diperbaiki ({{ diffStats.resolved }})</option>
                        <option value="consistent">Tetap Sesuai ({{ diffStats.consistent }})</option>
                        <option value="berubah">Semua Yang Berubah ({{ diffStats.totalChanged }})</option>
                        <option value="unimplemented">Aturan Nonaktif</option>
                    </select>
                </div>

                <!-- Category Filter -->
                <div class="flex items-center gap-1.5 text-xs text-neutral-600">
                    <span class="text-[11px] font-semibold text-neutral-500 hidden sm:inline">Kategori:</span>
                    <select
                        :value="categoryFilter"
                        @change="emit('update:categoryFilter', ($event.target as HTMLSelectElement).value)"
                        class="h-8 rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 text-xs font-semibold text-neutral-800 focus:bg-white focus:outline-hidden max-w-[170px]"
                    >
                        <option value="semua">Semua Kategori</option>
                        <option v-for="cat in availableCategories" :key="cat" :value="cat">
                            {{ cat }}
                        </option>
                    </select>
                </div>

                <!-- Expand / Collapse All -->
                <div class="flex items-center gap-1 border-l border-neutral-200 pl-2">
                    <button
                        type="button"
                        @click="emit('expandAll')"
                        class="h-8 rounded-lg px-2 text-[11px] font-semibold text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 cursor-pointer"
                        title="Buka seluruh rincian catatan"
                    >
                        Buka Semua
                    </button>
                    <span class="text-neutral-300">|</span>
                    <button
                        type="button"
                        @click="emit('collapseAll')"
                        class="h-8 rounded-lg px-2 text-[11px] font-semibold text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 cursor-pointer"
                        title="Tutup seluruh rincian catatan"
                    >
                        Tutup Semua
                    </button>
                </div>
            </div>
        </div>

        <!-- Comparison Table (Matriks Evaluasi) -->
        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <!-- Table Head -->
                    <thead>
                        <tr class="border-b border-neutral-200 bg-neutral-50/90 text-[10px] font-bold uppercase tracking-wider text-neutral-500">
                            <th class="py-3 px-4 w-12 text-center">NO</th>
                            <th class="py-3 px-4 min-w-[200px]">STANDAR & ATURAN PEDOMAN</th>
                            <th class="py-3 px-4 min-w-[240px] max-w-sm">KETENTUAN STANDAR BPS</th>
                            <th class="py-3 px-4 min-w-[220px] bg-neutral-100/60 border-x border-neutral-200">
                                <div class="flex items-center justify-between">
                                    <span>VERSI {{ selectedVersionA }} (LAMA)</span>
                                    <span class="rounded bg-neutral-200/80 px-1.5 py-0.2 font-mono text-[9px] text-neutral-700">Sebelum</span>
                                </div>
                            </th>
                            <th class="py-3 px-4 min-w-[220px] bg-blue-50/60 border-r border-neutral-200">
                                <div class="flex items-center justify-between text-blue-900">
                                    <span>VERSI {{ selectedVersionB }} (REVISI)</span>
                                    <span class="rounded bg-blue-200 px-1.5 py-0.2 font-mono text-[9px] font-bold text-blue-900">Baru</span>
                                </div>
                            </th>
                            <th class="py-3 px-4 min-w-[150px] text-center">STATUS EVALUASI</th>
                            <th class="py-3 px-4 w-16 text-center">DETAIL</th>
                        </tr>
                    </thead>

                    <!-- Table Body -->
                    <tbody class="divide-y divide-neutral-200/80 text-neutral-800">
                        <!-- Empty State -->
                        <tr v-if="filteredDiffRules.length === 0">
                            <td colspan="7" class="py-12 text-center text-neutral-400">
                                <Info class="h-8 w-8 mx-auto mb-2 text-neutral-300" />
                                <p class="font-semibold text-neutral-600">Tidak ada aturan yang cocok dengan filter atau pencarian.</p>
                                <p class="text-[11px] text-neutral-400 mt-1">Coba ubah kata kunci pencarian atau reset filter status evaluasi.</p>
                            </td>
                        </tr>

                        <!-- Data Rows -->
                        <template v-for="(item, idx) in filteredDiffRules" :key="'row-' + item.ruleCode">
                            <tr
                                :class="[
                                    'transition-colors cursor-pointer',
                                    expandedRowCodes.has(item.ruleCode) ? 'bg-blue-50/30' : 'hover:bg-neutral-50/80',
                                    item.diffStatus === 'resolved' ? 'bg-emerald-50/15' : item.diffStatus === 'unresolved' ? 'bg-rose-50/15' : ''
                                ]"
                                @click="emit('toggleExpandRow', item.ruleCode)"
                            >
                                <!-- No -->
                                <td class="py-3.5 px-4 text-center font-mono text-neutral-400 text-[11px]">
                                    {{ idx + 1 }}
                                </td>

                                <!-- Standard & Rule -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono text-xs font-bold text-blue-600">{{ item.ruleCode }}</span>
                                        <span class="rounded bg-neutral-100 px-1.5 py-0.2 text-[9px] font-medium text-neutral-600">
                                            {{ item.category }}
                                        </span>
                                    </div>
                                    <div class="font-bold text-neutral-900 mt-1 leading-snug">
                                        {{ item.title }}
                                    </div>
                                </td>

                                <!-- Ketentuan Pedoman Standard BPS -->
                                <td class="py-3.5 px-4 text-[11px] text-neutral-600 leading-relaxed">
                                    {{ item.ketentuanStandard || '-' }}
                                </td>

                                <!-- Hasil Versi A (Sebelum) -->
                                <td class="py-3.5 px-4 bg-neutral-50/40 border-x border-neutral-200">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase',
                                                item.statusA === 'Kritis'
                                                    ? 'bg-rose-100 text-rose-800 border border-rose-200'
                                                    : item.statusA === 'Mayor' || item.statusA === 'Tidak Sesuai'
                                                        ? 'bg-amber-100 text-amber-800 border border-amber-200'
                                                        : item.statusA === 'Minor' || item.statusA === 'Verifikasi'
                                                            ? 'bg-blue-100 text-blue-800 border border-blue-200'
                                                            : item.statusA === 'Sesuai'
                                                                ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                                                                : 'bg-slate-100 text-slate-600'
                                            ]"
                                        >
                                            <AlertTriangle v-if="item.statusA === 'Kritis'" class="h-3 w-3 text-rose-600" />
                                            <AlertCircle v-else-if="item.statusA === 'Mayor' || item.statusA === 'Tidak Sesuai'" class="h-3 w-3 text-amber-600" />
                                            <Info v-else-if="item.statusA === 'Minor' || item.statusA === 'Verifikasi'" class="h-3 w-3 text-blue-600" />
                                            <CheckCircle2 v-else-if="item.statusA === 'Sesuai'" class="h-3 w-3 text-emerald-600" />
                                            <Clock v-else-if="item.statusA === 'Belum Dievaluasi'" class="h-3 w-3 text-slate-400" />
                                            <HelpCircle v-else class="h-3 w-3 text-slate-400" />
                                            {{ item.statusA }}
                                        </span>
                                        <span v-if="item.halamanA" class="font-mono text-[10px] text-neutral-500 font-semibold">
                                            (Hal {{ item.halamanA }})
                                        </span>
                                    </div>
                                    <p v-if="item.temuanA" class="mt-1.5 text-[11px] text-neutral-700 leading-snug">
                                        {{ item.temuanA }}
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-neutral-400 italic">
                                        Tidak ada catatan temuan.
                                    </p>
                                </td>

                                <!-- Hasil Versi B (Revisi Baru) -->
                                <td class="py-3.5 px-4 bg-blue-50/20 border-r border-neutral-200">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold uppercase',
                                                item.statusB === 'Kritis'
                                                    ? 'bg-rose-100 text-rose-800 border border-rose-200'
                                                    : item.statusB === 'Mayor' || item.statusB === 'Tidak Sesuai'
                                                        ? 'bg-amber-100 text-amber-800 border border-amber-200'
                                                        : item.statusB === 'Minor' || item.statusB === 'Verifikasi'
                                                            ? 'bg-blue-100 text-blue-800 border border-blue-200'
                                                            : item.statusB === 'Sesuai'
                                                                ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                                                                : 'bg-slate-100 text-slate-600'
                                            ]"
                                        >
                                            <AlertTriangle v-if="item.statusB === 'Kritis'" class="h-3 w-3 text-rose-600" />
                                            <AlertCircle v-else-if="item.statusB === 'Mayor' || item.statusB === 'Tidak Sesuai'" class="h-3 w-3 text-amber-600" />
                                            <Info v-else-if="item.statusB === 'Minor' || item.statusB === 'Verifikasi'" class="h-3 w-3 text-blue-600" />
                                            <CheckCircle2 v-else-if="item.statusB === 'Sesuai'" class="h-3 w-3 text-emerald-600" />
                                            <Clock v-else-if="item.statusB === 'Belum Dievaluasi'" class="h-3 w-3 text-slate-400" />
                                            <HelpCircle v-else class="h-3 w-3 text-slate-400" />
                                            {{ item.statusB }}
                                        </span>
                                        <span v-if="item.halamanB" class="font-mono text-[10px] text-blue-700 font-semibold">
                                            (Hal {{ item.halamanB }})
                                        </span>
                                    </div>
                                    <p v-if="item.temuanB" class="mt-1.5 text-[11px] text-neutral-800 leading-snug font-medium">
                                        {{ item.temuanB }}
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-emerald-600 italic">
                                        Sesuai dengan pedoman standar.
                                    </p>
                                </td>

                                <!-- Status Evaluasi / Diff Badge -->
                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[10.5px] font-bold shadow-2xs whitespace-nowrap',
                                            item.diffLabel === 'Kritis' || item.diffStatus === 'kritis'
                                                ? 'bg-rose-100 text-rose-800 border border-rose-300'
                                                : item.diffLabel === 'Mayor' || item.diffStatus === 'mayor'
                                                    ? 'bg-amber-100 text-amber-800 border border-amber-300'
                                                    : item.diffLabel === 'Minor' || item.diffStatus === 'minor'
                                                        ? 'bg-blue-100 text-blue-800 border border-blue-300'
                                                        : item.diffStatus === 'resolved'
                                                            ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                                            : item.diffStatus === 'regression'
                                                                ? 'bg-purple-100 text-purple-800 border border-purple-300'
                                                                : item.diffStatus === 'unresolved'
                                                                    ? 'bg-rose-100 text-rose-800 border border-rose-300'
                                                                    : item.diffStatus === 'verification'
                                                                        ? 'bg-amber-100 text-amber-800 border border-amber-300'
                                                                        : 'bg-neutral-100 text-neutral-600 border border-neutral-200'
                                        ]"
                                    >
                                        <AlertTriangle v-if="item.diffLabel === 'Kritis' || item.diffStatus === 'kritis'" class="h-3.5 w-3.5 text-rose-600" />
                                        <AlertCircle v-else-if="item.diffLabel === 'Mayor' || item.diffStatus === 'mayor'" class="h-3.5 w-3.5 text-amber-600" />
                                        <Info v-else-if="item.diffLabel === 'Minor' || item.diffStatus === 'minor'" class="h-3.5 w-3.5 text-blue-600" />
                                        <CheckCheck v-else-if="item.diffStatus === 'resolved'" class="h-3.5 w-3.5 text-emerald-600" />
                                        <Check v-else-if="item.diffStatus === 'consistent'" class="h-3.5 w-3.5 text-neutral-400" />
                                        <Clock v-else-if="item.diffStatus === 'unimplemented'" class="h-3.5 w-3.5 text-slate-400" />
                                        <Minus v-else-if="item.diffStatus === 'not_applicable'" class="h-3.5 w-3.5 text-slate-400" />
                                        <AlertTriangle v-else class="h-3.5 w-3.5 text-rose-600" />
                                        {{ item.diffLabel }}
                                    </span>
                                </td>

                                <!-- Expand Icon Button -->
                                <td class="py-3.5 px-4 text-center">
                                    <button
                                        type="button"
                                        class="flex h-7 w-7 mx-auto items-center justify-center rounded-lg text-neutral-400 hover:bg-neutral-200 hover:text-neutral-700 transition-colors cursor-pointer"
                                        title="Tampilkan rincian catatan AI dan petugas"
                                    >
                                        <ChevronDown
                                            :class="[
                                                'h-4 w-4 transition-transform duration-200',
                                                expandedRowCodes.has(item.ruleCode) ? 'rotate-180 text-blue-600' : ''
                                            ]"
                                        />
                                    </button>
                                </td>
                            </tr>

                            <!-- Expandable Detail Row -->
                            <tr v-if="expandedRowCodes.has(item.ruleCode)" class="bg-blue-50/40 border-b border-neutral-200">
                                <td colspan="7" class="p-4 sm:p-5">
                                    <div class="rounded-xl border border-blue-200 bg-white p-4 space-y-3.5 shadow-xs">
                                        <!-- Title & Code in Expanded View -->
                                        <div class="flex items-center justify-between border-b border-neutral-100 pb-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="rounded bg-blue-600 px-2 py-0.5 font-mono text-xs font-bold text-white">
                                                    {{ item.ruleCode }}
                                                </span>
                                                <span class="font-bold text-neutral-900 text-xs sm:text-sm">
                                                    {{ item.title }}
                                                </span>
                                            </div>
                                            <span class="text-xs text-neutral-500 font-medium">
                                                Kategori: {{ item.category }}
                                            </span>
                                        </div>

                                        <!-- 2 Columns: Before vs After Breakdown -->
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                            <!-- Left: Detail Versi A -->
                                            <div class="rounded-lg border border-neutral-200 bg-neutral-50/60 p-3 space-y-2">
                                                <div class="flex items-center justify-between font-bold text-neutral-700">
                                                    <span>Versi {{ selectedVersionA }} (Sebelum Revisi)</span>
                                                    <span :class="item.statusA === 'Sesuai' ? 'text-emerald-600' : 'text-rose-600'">
                                                        {{ item.statusA }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="text-[10px] font-bold text-neutral-400 uppercase tracking-wider">Temuan Sistem:</span>
                                                    <p class="text-neutral-800 mt-0.5 leading-relaxed">{{ item.temuanA || 'Tidak ada catatan temuan sistem.' }}</p>
                                                </div>
                                                <div v-if="item.catatanAIA" class="rounded border border-blue-100 bg-blue-50/50 p-2 text-blue-900">
                                                    <div class="flex items-center gap-1 text-[10px] font-bold text-blue-700 uppercase tracking-wider">
                                                        <Bot class="h-3 w-3" />
                                                        <span>Catatan Perbaikan AI:</span>
                                                    </div>
                                                    <p class="mt-1 text-[11px] leading-relaxed">{{ item.catatanAIA }}</p>
                                                </div>
                                            </div>

                                            <!-- Right: Detail Versi B -->
                                            <div class="rounded-lg border border-blue-200 bg-blue-50/30 p-3 space-y-2">
                                                <div class="flex items-center justify-between font-bold text-blue-950">
                                                    <span>Versi {{ selectedVersionB }} (Naskah Baru)</span>
                                                    <span :class="item.statusB === 'Sesuai' ? 'text-emerald-700' : 'text-rose-700'">
                                                        {{ item.statusB }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">Temuan Sistem Terkini:</span>
                                                    <p class="text-neutral-900 mt-0.5 leading-relaxed font-medium">
                                                        {{ item.temuanB || 'Semua kriteria telah terpenuhi dengan baik.' }}
                                                    </p>
                                                </div>
                                                <div v-if="item.catatanAIB" class="rounded border border-blue-200 bg-blue-50 p-2 text-blue-950">
                                                    <div class="flex items-center gap-1 text-[10px] font-bold text-blue-700 uppercase tracking-wider">
                                                        <Bot class="h-3 w-3" />
                                                        <span>Rekomendasi AI Terkini:</span>
                                                    </div>
                                                    <p class="mt-1 text-[11px] leading-relaxed">{{ item.catatanAIB }}</p>
                                                </div>
                                                <div v-if="item.catatanPetugasB" class="rounded border border-amber-200 bg-amber-50/80 p-2 text-amber-900">
                                                    <div class="text-[10px] font-bold text-amber-700 uppercase tracking-wider">
                                                        Catatan Petugas Pemeriksa:
                                                    </div>
                                                    <p class="mt-1 text-[11px] leading-relaxed">{{ item.catatanPetugasB }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer Summary -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 bg-neutral-50 px-4 py-3 text-xs text-neutral-600">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-neutral-800">Menampilkan {{ filteredDiffRules.length }} dari {{ diffRules.length }} aturan pemeriksaan</span>
                    <span v-if="diffFilter !== 'semua' || searchQuery" class="text-[11px] text-blue-600">
                        (Difilter)
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <div v-if="(diffStats.kritis ?? 0) > 0" class="flex items-center gap-1.5 font-bold text-rose-700">
                        <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                        <span class="text-[11px]">{{ diffStats.kritis }} Kritis</span>
                    </div>
                    <div v-if="(diffStats.mayor ?? 0) > 0" class="flex items-center gap-1.5 font-bold text-amber-700">
                        <span class="h-2 w-2 rounded-full bg-amber-600"></span>
                        <span class="text-[11px]">{{ diffStats.mayor }} Mayor</span>
                    </div>
                    <div v-if="(diffStats.minor ?? 0) > 0" class="flex items-center gap-1.5 font-bold text-blue-700">
                        <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                        <span class="text-[11px]">{{ diffStats.minor }} Minor</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="text-[11px]">{{ diffStats.resolved }} Diperbaiki</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-neutral-400"></span>
                        <span class="text-[11px]">{{ diffStats.consistent }} Tetap Sesuai</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
