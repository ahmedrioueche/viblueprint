<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { categoryColors, legendCategories } from '@/features/graph/constants'

const { t } = useI18n()
</script>

<template>
  <div
    class="pointer-events-none absolute bottom-4 left-4 z-10 flex flex-wrap items-center gap-3 rounded-xl border border-outline-variant bg-surface-container/95 px-4 py-2.5 shadow-elevated backdrop-blur-sm"
    aria-hidden="true"
  >
    <span
      v-for="item in legendCategories"
      :key="item.value"
      class="flex items-center gap-1.5 text-xs font-medium text-on-surface-variant"
    >
      <span class="size-2.5 rounded-full" :style="{ backgroundColor: categoryColors[item.value] }" />
      {{ t(item.labelKey) }}
    </span>
  </div>
</template>
