<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  icon: string
  label: string
  value: string
  wide?: boolean
}

withDefaults(defineProps<Props>(), {
  wide: false,
})
</script>

<template>
  <div
    class="rounded-xl border border-outline-variant bg-surface-container p-4"
    :class="wide ? 'sm:col-span-2' : ''"
  >
    <div class="flex items-start gap-3">
      <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
        <BaseIcon :name="icon" :size="18" />
      </span>
      <div class="min-w-0 flex-1">
        <p class="text-body m-0 text-xs">{{ label }}</p>
        <p class="text-section-title m-0 mt-1" :class="wide ? 'whitespace-pre-line' : 'truncate'">{{ value }}</p>
      </div>
    </div>
  </div>
</template>
