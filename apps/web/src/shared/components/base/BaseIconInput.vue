<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  id?: string
  modelValue: string
  label?: string
  ariaLabel?: string
  type?: string
  placeholder?: string
  icon?: string
  error?: string
  required?: boolean
  disabled?: boolean
  labelAction?: string
  labelActionHref?: string
}

withDefaults(defineProps<Props>(), {
  type: 'text',
  required: false,
  disabled: false,
})

defineEmits<{
  'update:modelValue': [value: string]
}>()
</script>

<template>
  <div class="flex flex-col gap-2">
    <div
      v-if="label || (labelAction && labelActionHref)"
      class="flex items-center justify-between gap-4"
      :class="{ 'justify-end': !label }"
    >
      <label v-if="label" :for="id" class="text-sm font-medium tracking-[-0.01em] text-on-surface">
        {{ label }}
        <span v-if="required" class="ml-0.5 text-error" aria-hidden="true">*</span>
      </label>
      <a
        v-if="labelAction && labelActionHref"
        :href="labelActionHref"
        class="whitespace-nowrap text-[0.8125rem] font-medium text-primary transition hover:underline hover:opacity-85"
      >
        {{ labelAction }}
      </a>
    </div>
    <div
      class="group relative flex items-center rounded-input transition"
      :class="error ? 'focus-within:ring-[3px] focus-within:ring-error/20' : 'focus-within:ring-[3px] focus-within:ring-primary/25'"
    >
      <BaseIcon
        v-if="icon"
        :name="icon"
        :size="20"
        class="pointer-events-none absolute left-4 z-10 text-outline transition group-focus-within:text-primary"
      />
      <input
        :id="id"
        class="h-13 w-full rounded-input border-[1.5px] bg-surface-container pr-4 text-[0.9375rem] text-on-surface transition placeholder:text-outline/85 hover:bg-surface-container-high focus:border-primary focus:bg-surface-container-high disabled:cursor-not-allowed disabled:opacity-55"
        :class="[icon ? 'pl-11' : 'pl-4', error ? 'border-error' : 'border-outline-variant']"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :aria-label="ariaLabel ?? label"
        :aria-invalid="!!error"
        :aria-describedby="error ? `${id}-error` : undefined"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      />
    </div>
    <p v-if="error" :id="`${id}-error`" class="m-0 text-[0.8125rem] text-error" role="alert">{{ error }}</p>
  </div>
</template>
