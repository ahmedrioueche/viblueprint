<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

export interface SelectOption {
  value: string
  label: string
}

interface Props {
  id?: string
  label?: string
  ariaLabel?: string
  modelValue: string
  options: SelectOption[]
  placeholder?: string
  error?: string
  disabled?: boolean
  size?: 'sm' | 'md'
}

withDefaults(defineProps<Props>(), {
  size: 'md',
  disabled: false,
})

defineEmits<{
  'update:modelValue': [value: string]
}>()

const sizeClasses = {
  sm: 'px-3 py-2 text-sm',
  md: 'px-4 py-3 text-[0.9375rem]',
} as const
</script>

<template>
  <div class="flex flex-col gap-2">
    <label v-if="label" :for="id" class="text-sm font-medium text-on-surface">{{ label }}</label>
    <div class="relative">
      <select
        :id="id"
        class="field-control w-full appearance-none pr-10"
        :class="[sizeClasses[size], { 'field-invalid': error }]"
        :value="modelValue"
        :disabled="disabled"
        :aria-label="ariaLabel ?? label"
        :aria-invalid="!!error"
        :aria-describedby="error ? `${id}-error` : undefined"
        @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
      >
        <option v-if="placeholder" value="">{{ placeholder }}</option>
        <option v-for="option in options" :key="option.value" :value="option.value">
          {{ option.label }}
        </option>
      </select>
      <BaseIcon
        name="expand_more"
        :size="20"
        class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-on-surface-variant"
      />
    </div>
    <p v-if="error" :id="`${id}-error`" class="m-0 text-[0.8125rem] text-error" role="alert">{{ error }}</p>
  </div>
</template>
