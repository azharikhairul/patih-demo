<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    Layers,
    ScrollText,
    Users,
} from '@lucide/vue';

const shortcuts = [
    {
        label: 'Monitoring Pemeriksaan',
        href: '/admin/pemeriksaan',
        icon: Activity,
        color: 'text-emerald-600',
        bg: 'bg-emerald-50 border-emerald-100',
    },
    {
        label: 'Kelola Pengguna',
        href: '/admin/pengguna',
        icon: Users,
        color: 'text-blue-600',
        bg: 'bg-blue-50 border-blue-100',
    },
    {
        label: 'Aturan Evaluasi',
        href: '/admin/pubcheck-rules',
        icon: Layers,
        color: 'text-indigo-600',
        bg: 'bg-indigo-50 border-indigo-100',
    },
    {
        label: 'Log System',
        href: '/admin/aktivitas',
        icon: ScrollText,
        color: 'text-amber-600',
        bg: 'bg-amber-50 border-amber-100',
    },
];
</script>

<template>
    <div class="space-y-3">
        <h3 class="text-sm font-bold tracking-tight text-neutral-800">
            Pintasan Cepat
        </h3>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
            <Link
                v-for="item in shortcuts"
                :key="item.href"
                :href="item.href"
                class="group flex items-center gap-2.5 rounded-xl sm:rounded-2xl border border-neutral-200/90 bg-white p-2.5 sm:p-3 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-xs cursor-pointer min-w-0"
            >
                <div
                    class="flex h-8 w-8 sm:h-8.5 sm:w-8.5 shrink-0 items-center justify-center rounded-lg sm:rounded-xl border transition-transform duration-200 group-hover:scale-105"
                    :class="[item.bg, item.color]"
                >
                    <component :is="item.icon" class="h-4 w-4" />
                </div>
                <span class="truncate text-xs font-semibold text-neutral-800 group-hover:text-neutral-900">
                    {{ item.label }}
                </span>
            </Link>
        </div>
    </div>
</template>
