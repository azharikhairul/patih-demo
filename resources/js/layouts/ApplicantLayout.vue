<script setup lang="ts">
import ApplicantLayout from '@/layouts/app/ApplicantSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <ApplicantLayout :breadcrumbs="breadcrumbs">
        <slot />
    </ApplicantLayout>
</template>
