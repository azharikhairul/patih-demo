<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavGroup } from '@/types';

defineProps<{
    groups: NavGroup[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="space-y-4 py-2">
        <SidebarGroup
            v-for="group in groups"
            :key="group.title"
            class="px-1.5 py-0"
        >
            <!-- Group Header Label (Fully hidden when sidebar collapsed) -->
            <SidebarGroupLabel
                class="px-2 text-[10px] font-bold tracking-wider text-stone-400 uppercase group-data-[collapsible=icon]:hidden"
            >
                {{ group.title }}
            </SidebarGroupLabel>

            <SidebarGroupContent>
                <SidebarMenu>
                    <SidebarMenuItem
                        v-for="item in group.items"
                        :key="item.title"
                    >
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentOrParentUrl(item.href)"
                            :tooltip="item.title"
                            class="relative flex items-center gap-2 rounded-lg px-2 py-1.5 text-xs transition-all duration-150 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0"
                            :class="[
                                isCurrentOrParentUrl(item.href)
                                    ? 'bg-[#02549a]/12 font-bold text-[#023d70] shadow-2xs'
                                    : 'font-medium text-stone-600 hover:bg-black/5 hover:text-stone-900',
                            ]"
                        >
                            <Link
                                :href="item.href"
                                class="flex w-full items-center min-w-0"
                            >
                                <!-- Left accent indicator bar on active item (hidden when collapsed) -->
                                <div
                                    v-if="isCurrentOrParentUrl(item.href)"
                                    class="absolute top-1 bottom-1 left-0 w-1 rounded-r-md bg-[#02549a] group-data-[collapsible=icon]:hidden"
                                />

                                <!-- Icon -->
                                <component
                                    :is="item.icon"
                                    v-if="item.icon"
                                    class="h-4 w-4 shrink-0 transition-colors"
                                    :class="
                                        isCurrentOrParentUrl(item.href)
                                            ? 'stroke-[2.25] text-[#02549a]'
                                            : 'text-stone-500 group-hover:text-stone-900'
                                    "
                                />

                                <!-- Title Label (hidden when collapsed) -->
                                <span
                                    class="flex-1 truncate leading-none text-[11.5px] sm:text-xs tracking-tight group-data-[collapsible=icon]:hidden"
                                >
                                    {{ item.title }}
                                </span>

                                <!-- Badge (hidden when collapsed) -->
                                <span
                                    v-if="item.badge !== undefined"
                                    class="ml-auto flex h-4 min-w-[18px] shrink-0 items-center justify-center rounded-full px-1 text-[10px] font-bold group-data-[collapsible=icon]:hidden"
                                    :class="[
                                        isCurrentOrParentUrl(item.href)
                                            ? 'bg-[#02549a] text-white'
                                            : 'bg-black/8 text-stone-700',
                                    ]"
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    </div>
</template>
