<script setup lang="ts">
import Component from './layout/NavMain.vue';
import type { NavGroup } from '@/types';

defineProps<{
    groups: NavGroup[];
}>();
</script>

<template>
    <Component v-bind="$props">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
