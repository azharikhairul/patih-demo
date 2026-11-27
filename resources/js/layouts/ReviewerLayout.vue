<script setup lang="ts">
import ReviewerLayout from '@/layouts/app/ReviewerSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <ReviewerLayout :breadcrumbs="breadcrumbs">
        <slot />
    </ReviewerLayout>
</template>
