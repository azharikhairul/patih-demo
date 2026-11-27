<script setup lang="ts">
import type { SwitchRootEmits, SwitchRootProps } from "reka-ui"
import type { HTMLAttributes } from "vue"
import { computed } from "vue"
import {
  SwitchRoot,
  SwitchThumb,
} from "reka-ui"
import { cn } from "@/lib/utils"

const props = defineProps<SwitchRootProps & {
  class?: HTMLAttributes["class"]
  checked?: boolean
}>()

const emits = defineEmits<{
  'update:modelValue': [payload: boolean]
  'update:checked': [payload: boolean]
}>()

const isChecked = computed<boolean>(() => {
  if (props.modelValue !== undefined && props.modelValue !== null) {
    return Boolean(props.modelValue)
  }
  if (props.checked !== undefined) {
    return Boolean(props.checked)
  }
  return false
})

const handleUpdate = (val: boolean) => {
  emits('update:modelValue', val)
  emits('update:checked', val)
}
</script>

<template>
  <SwitchRoot
    v-slot="slotProps"
    data-slot="switch"
    :model-value="isChecked"
    :disabled="props.disabled"
    :id="props.id"
    :name="props.name"
    :value="props.value"
    :required="props.required"
    @update:model-value="handleUpdate"
    :class="cn(
      'peer data-[state=checked]:bg-primary data-[state=unchecked]:bg-input focus-visible:border-ring focus-visible:ring-ring/50 dark:data-[state=unchecked]:bg-input/80 inline-flex h-[1.15rem] w-8 shrink-0 items-center rounded-full border border-transparent shadow-xs transition-all outline-none focus-visible:ring-3 disabled:cursor-not-allowed disabled:opacity-50',
      props.class,
    )"
  >
    <SwitchThumb
      data-slot="switch-thumb"
      :class="cn('bg-background dark:data-[state=unchecked]:bg-foreground dark:data-[state=checked]:bg-primary-foreground pointer-events-none block size-4 rounded-full ring-0 transition-transform data-[state=checked]:translate-x-[calc(100%-2px)] data-[state=unchecked]:translate-x-0')"
    >
      <slot name="thumb" v-bind="slotProps" />
    </SwitchThumb>
  </SwitchRoot>
</template>
