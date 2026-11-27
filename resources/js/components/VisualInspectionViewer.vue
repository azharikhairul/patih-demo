<script setup lang="ts">
import Component from './reviewer/VisualInspectionViewer.vue';
</script>

<template>
    <Component v-bind="$attrs">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
