<script setup lang="ts">
import Component from './common/Heading.vue';

defineProps<{
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}>();
</script>

<template>
    <Component v-bind="$props">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
