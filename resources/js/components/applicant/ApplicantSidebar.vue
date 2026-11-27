<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    FileUp,
    FolderOpen,
    LayoutGrid,
} from '@lucide/vue';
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
                href: '/applicant/dashboard',
                icon: LayoutGrid,
            },
        ],
    },
    {
        title: 'PENGAJUAN',
        items: [
            {
                title: 'Ajukan Dokumen',
                href: '/applicant/ajukan',
                icon: FileUp,
            },
            {
                title: 'Dokumen Saya',
                href: '/applicant/dokumen',
                icon: FolderOpen,
                badge: badges.value.dokumen_saya || undefined,
            },
        ],
    },
    {
        title: 'REFERENSI',
        items: [
            {
                title: 'Pedoman Publikasi',
                href: '/applicant/pedoman',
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
                        <Link href="/applicant/dashboard">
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
