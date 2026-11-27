<script setup lang="ts">
import { useTemplateRef } from 'vue';
import Component from './common/PasswordInput.vue';

const inner = useTemplateRef<InstanceType<typeof Component>>('inner');

defineExpose({
    focus: () => inner.value?.focus(),
});
</script>

<template>
    <Component ref="inner" v-bind="$attrs">
        <template v-for="(_, slot) in $slots" #[slot]="scope">
            <slot :name="slot" v-bind="scope" />
        </template>
    </Component>
</template>
