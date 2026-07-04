<script setup lang="ts">
interface Props {
  id?: string
  label?: string
  modelValue: string
  placeholder?: string
  rows?: number
  error?: string
  required?: boolean
}

withDefaults(defineProps<Props>(), {
  rows: 4,
  required: false,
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
    <textarea
      :id="id"
      class="min-h-24 w-full resize-y rounded-input border-[1.5px] bg-surface-container px-4 py-3 text-[0.9375rem] text-on-surface transition placeholder:text-outline hover:bg-surface-container-high focus:border-primary focus:bg-surface-container-high focus:ring-[3px] focus:ring-primary/25"
      :class="error ? 'border-error focus:ring-error/20' : 'border-outline-variant'"
      :rows="rows"
      :value="modelValue"
      :placeholder="placeholder"
      :required="required"
      :aria-invalid="!!error"
      @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    />
    <p v-if="error" class="m-0 text-[0.8125rem] text-error" role="alert">{{ error }}</p>
  </div>
</template>
