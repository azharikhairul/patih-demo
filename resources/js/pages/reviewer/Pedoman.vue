<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PedomanViewer, {
    type PedomanPayload,
    type SectionItem,
} from '@/components/pedoman/PedomanViewer.vue';

defineProps<{
    pedoman?: PedomanPayload;
    sections?: SectionItem[];
    total_rules?: number;
}>();
</script>

<template>
    <Head title="Pedoman Standar Publikasi & Inspeksi Visual BPS" />

    <PedomanViewer
        :pedoman="pedoman"
        :sections="sections"
        :total-rules="total_rules"
        role-label="Reviewer"
    />
</template>
