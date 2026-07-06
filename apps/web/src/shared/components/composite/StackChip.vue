<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  icon: string
  label: string
  variant?: 'primary' | 'default'
}

withDefaults(defineProps<Props>(), {
  variant: 'default',
})
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium"
    :class="
      variant === 'primary'
        ? 'border-primary/30 bg-primary/10 text-primary'
        : 'border-outline-variant bg-surface-container-high text-on-surface'
    "
  >
    <BaseIcon :name="icon" :size="14" />
    {{ label }}
  </span>
</template>
