<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/app/AppSidebarLayout.vue';
import ReviewerLayout from '@/layouts/app/ReviewerSidebarLayout.vue';
import ApplicantLayout from '@/layouts/app/ApplicantSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role);

const currentLayout = computed(() => {
    if (userRole.value === 'reviewer') {
        return ReviewerLayout;
    }
    if (userRole.value === 'applicant') {
        return ApplicantLayout;
    }
    return AdminLayout;
});
</script>

<template>
    <component :is="currentLayout" :breadcrumbs="breadcrumbs">
        <slot />
    </component>
</template>
