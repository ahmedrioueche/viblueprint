<script setup lang="ts">
export interface SegmentOption {
  value: string
  label: string
}

interface Props {
  modelValue: string
  options: SegmentOption[]
  ariaLabel?: string
}

withDefaults(defineProps<Props>(), {
  ariaLabel: undefined,
})

defineEmits<{
  'update:modelValue': [value: string]
}>()
</script>

<template>
  <div
    class="flex rounded-lg border border-outline-variant bg-surface-container-high p-1"
    role="group"
    :aria-label="ariaLabel"
  >
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      class="flex-1 rounded-md px-2 py-2 text-xs font-medium transition"
      :class="
        modelValue === option.value
          ? 'bg-primary/15 text-primary shadow-soft'
          : 'text-on-surface-variant hover:text-on-surface'
      "
      :aria-pressed="modelValue === option.value"
      @click="$emit('update:modelValue', option.value)"
    >
      {{ option.label }}
    </button>
  </div>
</template>
