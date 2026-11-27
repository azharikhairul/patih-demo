<script setup lang="ts">
import Component from './layout/UserInfo.vue';
import type { User } from '@/types';

defineProps<{
    user: User;
    showEmail?: boolean;
}>();
</script>

<template>
    <Component v-bind="$props">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
