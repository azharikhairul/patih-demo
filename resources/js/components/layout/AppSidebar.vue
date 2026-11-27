<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Layers,
    LayoutGrid,
    ShieldAlert,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavGroup } from '@/types';

const page = usePage();
const badges = computed(() => (page.props.sidebarBadges as Record<string, number>) || {});

const navGroups = computed<NavGroup[]>(() => [
    {
        title: 'MENU UTAMA',
        items: [
            {
                title: 'Dashboard',
                href: dashboard(),
                icon: LayoutGrid,
            },
            {
                title: 'Manajemen Pengguna',
                href: '/admin/pengguna',
                icon: Users,
                badge: badges.value.pengguna || undefined,
            },
        ],
    },
    {
        title: 'PEMERIKSAAN',
        items: [
            {
                title: 'Aturan Evaluasi',
                href: '/admin/pubcheck-rules',
                icon: Layers,
            },
            {
                title: 'Monitoring Pemeriksaan',
                href: '/admin/pemeriksaan',
                icon: Activity,
                badge: badges.value.pemeriksaan || undefined,
            },
        ],
    },
    {
        title: 'SISTEM',
        items: [
            {
                title: 'Log System',
                href: '/admin/aktivitas',
                icon: ShieldAlert,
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
                        <Link :href="dashboard()">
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
