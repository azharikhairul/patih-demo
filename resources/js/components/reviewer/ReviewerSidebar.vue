<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, CheckSquare, Clock, LayoutGrid } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavGroup } from '@/types';

const page = usePage();
const badges = computed(() => (page.props.sidebarBadges as Record<string, number>) || {});

const navGroups = computed<NavGroup[]>(() => [
    {
        title: 'MENU UTAMA',
        items: [
            {
                title: 'Dashboard',
                href: '/reviewer/dashboard',
                icon: LayoutGrid,
            },
        ],
    },
    {
        title: 'PEMERIKSAAN',
        items: [
            {
                title: 'Dokumen Masuk',
                href: '/reviewer/dokumen',
                icon: Clock,
                badge: badges.value.dokumen_masuk || undefined,
            },
            {
                title: 'Riwayat Pemeriksaan',
                href: '/reviewer/riwayat',
                icon: CheckSquare,
                badge: badges.value.riwayat || undefined,
            },
        ],
    },
    {
        title: 'REFERENSI',
        items: [
            {
                title: 'Pedoman Pemeriksaan',
                href: '/reviewer/pedoman',
                icon: BookOpen,
            },
        ],
    },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/reviewer/dashboard">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :groups="navGroups" />
        </SidebarContent>
    </Sidebar>
</template>
