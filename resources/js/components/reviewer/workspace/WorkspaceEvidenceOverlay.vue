<script setup lang="ts">
import { AlertTriangle, FileText, HelpCircle, X } from '@lucide/vue';

defineProps<{
    pageNumber: number;
    findings: any[];
    selectedItem: any;
    activeFinding: any;
    activePopoverFindingId: string | number | null;
    getSentenceForFinding: (item: any, pageNumber: number) => {
        left: number;
        top: number;
        width: number;
        height: number;
        text: string;
    };
    isWholePageFinding: (finding: any, rule?: any) => boolean;
}>();

const emit = defineEmits<{
    (e: 'toggleFindingPopover', rule: any, finding: any): void;
    (e: 'closePopover'): void;
    (e: 'selectRuleAndFinding', rule: any, finding: any): void;
}>();
</script>

<template>
    <!-- Turnitin-Style Enriched Overlay Annotations for a Page -->
    <div class="absolute inset-0 pointer-events-none z-10 transition-opacity duration-200 animate-in fade-in">
        <template v-for="(entry, idx) in findings" :key="entry.finding.id || idx">
            <!-- A. HIGHLIGHT KALIMAT SPESIFIK PADA TEKS DOKUMEN ASLI -->
            <div
                v-if="entry.finding.status !== 'Sesuai' && !isWholePageFinding(entry.finding, entry.rule) && !['margin', 'graphic', 'table'].includes(entry.finding.evidenceType || '') && getSentenceForFinding(entry.finding, pageNumber).width > 0 && getSentenceForFinding(entry.finding, pageNumber).height > 0"
                class="pointer-events-auto absolute cursor-pointer transition-all duration-150 z-20 group"
                :style="{
                    left: getSentenceForFinding(entry.finding, pageNumber).left + '%',
                    top: getSentenceForFinding(entry.finding, pageNumber).top + '%',
                    width: getSentenceForFinding(entry.finding, pageNumber).width + '%',
                    height: getSentenceForFinding(entry.finding, pageNumber).height + '%',
                }"
                @click.stop="emit('toggleFindingPopover', entry.rule, entry.finding)"
                :title="entry.rule.ruleCode + ' ' + entry.rule.title + ': ' + entry.finding.temuanSistem"
            >
                <div
                    class="w-full h-full rounded transition-all relative"
                    :class="[
                        entry.finding.status === 'Verifikasi'
                            ? ((selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                                ? 'bg-amber-400/35 border-2 border-amber-600 ring-2 ring-amber-400/60 shadow-md'
                                : 'bg-amber-300/20 border border-amber-500/80 hover:bg-amber-300/35 hover:border-amber-600 shadow-2xs')
                            : ((selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                                ? 'bg-rose-500/35 border-2 border-rose-600 ring-2 ring-rose-500/60 shadow-md'
                                : 'bg-rose-400/20 border border-rose-500/80 hover:bg-rose-400/35 hover:border-rose-600 shadow-2xs')
                    ]"
                >
                    <!-- Floating Badge -->
                    <button
                        type="button"
                        @click.stop="emit('toggleFindingPopover', entry.rule, entry.finding)"
                        class="absolute z-30 flex h-4.5 items-center gap-1 rounded px-1.5 font-mono text-[9px] font-bold text-white shadow-sm transition-transform hover:scale-105 cursor-pointer whitespace-nowrap"
                        :class="[
                            getSentenceForFinding(entry.finding, pageNumber).top < 4.5 ? 'top-full mt-0.5' : '-top-5',
                            getSentenceForFinding(entry.finding, pageNumber).left > 80 ? 'right-0' : 'left-0',
                            (selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                                ? (entry.finding.status === 'Verifikasi' ? 'bg-amber-600 ring-2 ring-amber-300' : 'bg-rose-600 ring-2 ring-rose-300')
                                : (entry.finding.status === 'Verifikasi' ? 'bg-amber-600/95 hover:bg-amber-700' : 'bg-rose-600/95 hover:bg-rose-700')
                        ]"
                        :title="activePopoverFindingId === entry.finding.id ? 'Klik untuk menutup catatan temuan' : 'Klik untuk melihat catatan temuan'"
                    >
                        <FileText class="h-2.5 w-2.5" />
                        <span>{{ entry.rule.ruleCode }}</span>
                    </button>

                    <!-- Compact Popover Card saat diklik -->
                    <div
                        v-if="(selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id && activePopoverFindingId === entry.finding.id)"
                        class="absolute z-40 w-72 sm:w-80 rounded-lg bg-neutral-900/95 text-white p-2.5 shadow-2xl backdrop-blur-xs border border-white/15 text-xs pointer-events-auto text-left transition-all animate-in fade-in zoom-in-95"
                        :class="[
                            getSentenceForFinding(entry.finding, pageNumber).left > 45 ? 'right-0' : 'left-0',
                            getSentenceForFinding(entry.finding, pageNumber).top > 65 ? 'bottom-full mb-7' : 'top-full mt-1.5'
                        ]"
                        @click.stop
                    >
                        <div class="flex items-center justify-between gap-1.5 mb-1.5">
                            <span class="font-bold text-[11px] flex items-center gap-1 shrink-0" :class="entry.finding.status === 'Verifikasi' ? 'text-amber-400' : 'text-rose-400'">
                                <AlertTriangle v-if="entry.finding.status !== 'Verifikasi'" class="h-3 w-3" />
                                <HelpCircle v-else class="h-3 w-3" />
                                <span>{{ entry.rule.ruleCode }}</span>
                            </span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-[9px] font-semibold uppercase px-1.5 py-0.5 rounded text-white" :class="entry.finding.status === 'Verifikasi' ? 'bg-amber-600' : 'bg-rose-600'">
                                    {{ entry.finding.status }}
                                </span>
                                <button
                                    type="button"
                                    @click.stop="emit('closePopover')"
                                    class="flex h-5 w-5 items-center justify-center rounded text-neutral-400 hover:text-white hover:bg-white/20 transition-colors cursor-pointer"
                                    title="Tutup keterangan ini"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                        <p class="text-[11px] text-neutral-200 leading-snug line-clamp-4 mb-1.5 break-words">{{ entry.finding.temuanSistem }}</p>
                        <div v-if="entry.finding.catatanAI" class="text-[10px] text-neutral-400 border-t border-white/10 pt-1.5 flex items-start gap-1">
                            <span class="font-semibold text-neutral-300 shrink-0">Saran:</span>
                            <span class="line-clamp-3 break-words">{{ entry.finding.catatanAI }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- B. MARGIN FINDING -->
            <div
                v-if="entry.finding.evidenceType === 'margin' && !isWholePageFinding(entry.finding, entry.rule)"
                class="pointer-events-auto absolute inset-y-0 right-0 cursor-pointer transition-all z-15"
                :class="[
                    (selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                        ? 'w-[52px] border-l-[3px] border-dashed border-rose-600 bg-rose-500/25' 
                        : 'w-[44px] border-l-2 border-dashed border-rose-500/80 bg-rose-500/10 hover:bg-rose-500/20'
                ]"
                @click.stop="emit('selectRuleAndFinding', entry.rule, entry.finding)"
                title="Klik untuk meninjau temuan margin"
            >
                <div
                    class="absolute top-10 right-full mr-2 flex flex-col items-end gap-1"
                    :class="(selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id) ? '' : 'opacity-85'"
                >
                    <div class="flex items-center gap-1 whitespace-nowrap rounded-md bg-rose-600 px-2 py-1 text-[9.5px] font-bold text-white shadow-lg">
                        <span class="inline-flex h-4 w-4 items-center justify-center rounded-sm bg-white/25 font-mono text-[9px]">{{ entry.rule.ruleCode }}</span>
                        <span>{{ entry.finding.temuanSistem }}</span>
                    </div>
                    <div v-if="(selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)" class="whitespace-nowrap rounded bg-rose-100 px-1.5 py-0.5 text-[8.5px] font-semibold text-rose-700 border border-rose-200 shadow-xs">
                        Std: {{ entry.rule.ketentuanStandard.split('\n')[0] }}
                    </div>
                </div>
            </div>

            <!-- C. GRAPHIC FINDING -->
            <div
                v-else-if="entry.finding.evidenceType === 'graphic' && !isWholePageFinding(entry.finding, entry.rule)"
                class="pointer-events-auto absolute cursor-pointer rounded-sm transition-all z-15"
                :style="{
                    top: '38%',
                    left: '10%',
                    right: '10%',
                    height: '24%',
                }"
                :class="[
                    (selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                        ? 'border-[3px] border-dashed border-rose-500 bg-rose-500/20 shadow-inner' 
                        : 'border-2 border-dashed border-rose-400/70 bg-rose-400/8 hover:bg-rose-400/18'
                ]"
                @click.stop="emit('selectRuleAndFinding', entry.rule, entry.finding)"
                :title="entry.rule.title + ': ' + entry.finding.temuanSistem"
            >
                <div class="absolute top-1.5 right-2 z-20 flex items-center gap-1 rounded bg-rose-600 px-2 py-0.5 text-[8.5px] font-bold text-white shadow-md">
                    <span>{{ entry.finding.temuanSistem }}</span>
                </div>
            </div>

            <!-- D. TABLE FINDING -->
            <div
                v-else-if="entry.finding.evidenceType === 'table' && !isWholePageFinding(entry.finding, entry.rule)"
                class="pointer-events-auto absolute cursor-pointer rounded-sm transition-all z-15"
                :style="{
                    bottom: '12%',
                    left: '8%',
                    right: '8%',
                    height: '14%',
                }"
                :class="[
                    (selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                        ? 'border-[3px] border-dashed border-amber-500 bg-amber-500/20 shadow-inner' 
                        : 'border-2 border-dashed border-amber-400/70 bg-amber-400/8 hover:bg-amber-400/18'
                ]"
                @click.stop="emit('selectRuleAndFinding', entry.rule, entry.finding)"
                :title="entry.rule.title + ': ' + entry.finding.temuanSistem"
            >
                <div class="absolute top-1.5 right-2 z-20 flex items-center gap-1 rounded bg-amber-600 px-2 py-0.5 text-[8.5px] font-bold text-white shadow-md">
                    <span>{{ entry.finding.temuanSistem }}</span>
                </div>
            </div>

            <!-- E. WHOLE-PAGE FINDING -->
            <div
                v-else-if="isWholePageFinding(entry.finding, entry.rule)"
                class="pointer-events-auto absolute inset-0 cursor-pointer transition-all z-20 rounded-xs"
                :class="[
                    (selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id)
                        ? 'border-4 border-rose-600 bg-rose-500/10 ring-4 ring-rose-500/20 shadow-xl'
                        : 'border-2 border-rose-500/70 bg-rose-500/5 hover:bg-rose-500/10'
                ]"
                @click.stop="emit('selectRuleAndFinding', entry.rule, entry.finding)"
                :title="'Temuan Seluruh Halaman: ' + entry.rule.ruleCode + ' - ' + entry.finding.temuanSistem"
            >
                <div
                    class="absolute top-3 inset-x-3 z-30 flex items-center justify-between gap-2 rounded-lg bg-neutral-900/90 text-white px-3 py-2 text-xs shadow-xl backdrop-blur-xs border border-rose-500/50"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="flex items-center gap-1 rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white shrink-0">
                            <AlertTriangle class="h-3 w-3" />
                            {{ entry.rule.ruleCode }}
                        </span>
                        <span class="font-medium text-rose-200 truncate">{{ entry.finding.temuanSistem }}</span>
                    </div>
                    <span class="text-[9.5px] text-neutral-300 font-semibold uppercase px-2 py-0.5 rounded bg-rose-950/80 border border-rose-500/40 shrink-0">
                        Catatan Seluruh Halaman
                    </span>
                </div>

                <div
                    v-if="(selectedItem?.id === entry.rule.id && activeFinding?.id === entry.finding.id) && entry.finding.catatanAI"
                    class="absolute bottom-3 inset-x-3 z-30 rounded-lg bg-neutral-900/95 text-white p-3 shadow-2xl backdrop-blur-xs border border-rose-500/60 text-xs text-left pointer-events-auto"
                    @click.stop
                >
                    <div class="flex items-center gap-1.5 font-semibold text-rose-400 mb-1">
                        <HelpCircle class="h-3.5 w-3.5" />
                        <span>Saran Perbaikan (Aturan {{ entry.rule.ruleCode }}):</span>
                    </div>
                    <p class="text-neutral-200 text-[11px] leading-relaxed">{{ entry.finding.catatanAI }}</p>
                </div>
            </div>
        </template>
    </div>
</template>
