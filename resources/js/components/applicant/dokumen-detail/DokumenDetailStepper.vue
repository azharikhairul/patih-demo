<script setup lang="ts">
import { Check, Clock, RotateCcw } from '@lucide/vue';
import type { VersiDokumen } from '@/types/documentDetail';

defineProps<{
    currentVersion: VersiDokumen;
    stepStatus: { step: number; label: string };
    steps: Array<{
        num: number;
        stepLabel: string;
        title: string;
        desc: string;
        statusLabel: string;
        isDone: boolean;
        isActive: boolean;
        isWarning?: boolean;
        iconBg: string;
        tagBg: string;
        dotColor: string;
    }>;
}>();
</script>

<template>
    <div>
        <!-- 1A. MOBILE PROGRESS STRIP -->
        <div class="md:hidden px-3.5 py-2.5 bg-slate-50/70 border-b border-slate-200/80 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-xs font-bold text-slate-800 shrink-0">
                        Tahap {{ stepStatus.step }}/4:
                    </span>
                    <span class="text-xs text-slate-600 font-medium truncate">
                        {{ steps[stepStatus.step - 1]?.title }}
                    </span>
                </div>
                <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border shadow-2xs shrink-0"
                    :class="steps[stepStatus.step - 1]?.tagBg"
                >
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="steps[stepStatus.step - 1]?.dotColor"
                    />
                    {{ steps[stepStatus.step - 1]?.statusLabel }}
                </span>
            </div>
            <!-- 4-segment slim progress bar -->
            <div class="grid grid-cols-4 gap-1 h-1.5 w-full">
                <div
                    v-for="st in steps"
                    :key="st.num"
                    class="rounded-full transition-all"
                    :class="[
                        st.isDone
                            ? 'bg-emerald-500'
                            : st.isActive
                              ? st.isWarning
                                  ? 'bg-rose-500'
                                  : 'bg-blue-600'
                              : 'bg-slate-200'
                    ]"
                />
            </div>
        </div>

        <!-- 1B. DESKTOP PROGRESS STRIP -->
        <div
            class="hidden md:block bg-slate-50/60 px-5 py-3.5 md:px-7 border-b border-slate-200/80"
        >
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
                <div
                    v-for="st in steps"
                    :key="st.num"
                    class="flex items-start gap-3 py-1 transition-opacity"
                    :class="[
                        st.isDone || st.isActive
                            ? 'opacity-100'
                            : 'opacity-60',
                    ]"
                >
                    <!-- Circular Icon Badge -->
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border shadow-2xs mt-0.5"
                        :class="st.iconBg"
                    >
                        <Check
                            v-if="st.isDone"
                            class="h-3.5 w-3.5 stroke-[2.5]"
                        />
                        <RotateCcw
                            v-else-if="st.isActive && st.isWarning"
                            class="h-3.5 w-3.5"
                        />
                        <Clock
                            v-else-if="st.isActive"
                            class="h-3.5 w-3.5"
                            :class="
                                currentVersion.status === 'Sedang Diperiksa'
                                    ? 'animate-spin'
                                    : ''
                            "
                        />
                        <span v-else class="text-xs font-bold">{{
                            st.num
                        }}</span>
                    </div>

                    <!-- Step Info -->
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-slate-900 leading-tight">
                                {{ st.title }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border shadow-2xs"
                                :class="st.tagBg"
                            >
                                <span
                                    class="h-1.5 w-1.5 rounded-full"
                                    :class="st.dotColor"
                                />
                                {{ st.statusLabel }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 leading-snug line-clamp-1">
                            {{ st.desc }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
