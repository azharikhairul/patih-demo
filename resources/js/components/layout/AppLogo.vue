<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div
        class="flex size-10 shrink-0 items-center justify-center bg-transparent"
    >
        <img
            src="/logo_bps.png"
            alt="Logo BPS"
            class="h-full w-full bg-transparent object-contain"
        />
    </div>

    <!-- Typography (Black Theme & Balanced Alignment) -->
    <div
        class="flex flex-col justify-center text-left min-w-0 leading-none group-data-[collapsible=icon]:hidden"
    >
        <span class="text-base font-extrabold tracking-wider text-neutral-900 leading-snug">
            PATIH
        </span>
        <span class="text-[10px] font-medium text-neutral-500 tracking-tight leading-none">
            Badan Pusat Statistik
        </span>
    </div>
</template>
