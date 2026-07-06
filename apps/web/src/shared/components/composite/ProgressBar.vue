<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  value: number
  max?: number
}

const props = withDefaults(defineProps<Props>(), {
  max: 100,
})

const percent = computed(() => {
  if (props.max <= 0) return 0
  return Math.round(Math.min(100, Math.max(0, (props.value / props.max) * 100)))
})
</script>

<template>
  <div class="flex items-center gap-3">
    <div class="h-2 flex-1 overflow-hidden rounded-full bg-surface-container-highest">
      <div
        class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container transition-[width] duration-500"
        :style="{ width: `${percent}%` }"
      />
    </div>
    <span class="w-10 shrink-0 text-right text-sm font-semibold text-on-surface">{{ percent }}%</span>
  </div>
</template>
