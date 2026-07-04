<script setup lang="ts">
interface Props {
  id?: string
  label?: string
  modelValue: string
  type?: string
  placeholder?: string
  error?: string
  required?: boolean
  disabled?: boolean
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
    <label v-if="label" :for="id" class="text-sm font-medium text-on-surface">
      {{ label }}
      <span v-if="required" class="text-error">*</span>
    </label>
    <input
      :id="id"
      class="w-full rounded-input border-[1.5px] bg-surface-container px-4 py-3 text-[0.9375rem] text-on-surface transition placeholder:text-outline hover:bg-surface-container-high focus:border-primary focus:bg-surface-container-high focus:ring-[3px] focus:ring-primary/25 disabled:cursor-not-allowed disabled:opacity-55"
      :class="error ? 'border-error focus:ring-error/20' : 'border-outline-variant'"
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      :required="required"
      :disabled="disabled"
      :aria-invalid="!!error"
      :aria-describedby="error ? `${id}-error` : undefined"
      @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
    <p v-if="error" :id="`${id}-error`" class="m-0 text-[0.8125rem] text-error" role="alert">{{ error }}</p>
  </div>
</template>
