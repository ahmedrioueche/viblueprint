<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  icon: string
  label: string
  value: string | number
}

defineProps<Props>()
</script>

<template>
  <div class="flex items-center gap-4 rounded-xl border border-outline-variant bg-surface-container p-4">
    <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
      <BaseIcon :name="icon" :size="22" />
    </span>
    <div class="min-w-0">
      <p class="m-0 text-2xl font-bold leading-tight text-on-surface">{{ value }}</p>
      <p class="m-0 truncate text-sm text-on-surface-variant">{{ label }}</p>
    </div>
  </div>
</template>
