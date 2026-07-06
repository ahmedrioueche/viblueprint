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
      class="field-control w-full min-h-24 resize-y px-4 py-3 text-[0.9375rem]"
      :class="{ 'field-invalid': error }"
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
