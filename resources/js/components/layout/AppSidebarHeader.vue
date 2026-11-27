<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Bell, ChevronDown, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { getInitials } from '@/composables/useInitials';
import type { BreadcrumbItem, User } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const auth = computed(
    () => page.props.auth as { user?: User & { role?: string } },
);
const userName = computed(
    () => auth.value?.user?.name || 'siti rahmawati, s.stat',
);
const roleLabelMap: Record<string, string> = {
    admin: 'Admin',
    reviewer: 'Petugas Pemeriksa',
    applicant: 'Pihak Pengaju',
};
const userRole = computed(() => {
    const raw = (auth.value?.user?.role as string) || '';
    return roleLabelMap[raw] || raw || 'Petugas Pemeriksa';
});
const userInitial = computed(() => {
    const initials = getInitials(userName.value);
    return initials ? initials.charAt(0).toUpperCase() : 'S';
});
</script>

<template>
    <header
        class="border-sidebar-border/70 bg-background/95 sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between rounded-t-2xl border-b px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
    >
        <!-- Left Section: Sidebar Toggle & Full Title -->
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 pr-2">
            <SidebarTrigger class="-ml-1 shrink-0" />
            <div class="h-4 w-px bg-neutral-300 hidden sm:block shrink-0" />
            <span
                class="text-xs sm:text-sm font-medium sm:font-semibold text-neutral-800 tracking-tight truncate"
            >
                Pemeriksaan Automatis Terbitan dan Identifikasi Hasil
            </span>
        </div>

        <!-- Right Section: Role Badge, Notifications & User Dropdown -->
        <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
            <!-- Role Badge -->
            <div
                class="flex items-center gap-1.5 rounded-lg border border-neutral-200/80 bg-neutral-100/90 px-3 py-1.5 text-xs font-medium text-neutral-700 shadow-2xs"
            >
                <ShieldCheck class="h-4 w-4 text-neutral-600" />
                <span>{{ userRole }}</span>
            </div>

            <!-- User Menu Dropdown -->
            <DropdownMenu v-if="auth?.user">
                <DropdownMenuTrigger as-child>
                    <button
                        type="button"
                        class="flex cursor-pointer items-center gap-2 rounded-lg p-1 transition-colors hover:bg-neutral-100 focus:outline-hidden"
                    >
                        <div
                            class="flex h-7 w-7 items-center justify-center rounded-md bg-[#02549a] text-xs font-bold text-white shadow-xs"
                        >
                            {{ userInitial }}
                        </div>
                        <span class="text-xs font-semibold text-neutral-800">
                            {{ userName }}
                        </span>
                        <ChevronDown class="h-3.5 w-3.5 text-neutral-400" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <UserMenuContent :user="auth.user" />
                </DropdownMenuContent>
            </DropdownMenu>

            <!-- Fallback Display if user state not ready -->
            <div v-else class="flex items-center gap-2">
                <div
                    class="flex h-7 w-7 items-center justify-center rounded-md bg-[#02549a] text-xs font-bold text-white"
                >
                    S
                </div>
                <span class="text-xs font-semibold text-neutral-800">
                    siti rahmawati, s.stat
                </span>
                <ChevronDown class="h-3.5 w-3.5 text-neutral-400" />
            </div>
        </div>
    </header>
</template>
