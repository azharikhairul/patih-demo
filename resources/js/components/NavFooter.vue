<script setup lang="ts">
import Component from './layout/NavFooter.vue';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
    class?: string;
}>();
</script>

<template>
    <Component v-bind="$props">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
