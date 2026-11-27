<script setup lang="ts">
import Component from './common/AlertError.vue';

defineProps<{
    errors: string[];
    title?: string;
}>();
</script>

<template>
    <Component v-bind="$props">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
