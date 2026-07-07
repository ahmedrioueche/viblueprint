<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { ProjectTemplate } from '@/features/templates/types'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'

interface Props {
  template: ProjectTemplate
  selected?: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  select: []
}>()

const { t } = useI18n()
</script>

<template>
  <button
    type="button"
    class="flex h-full w-full flex-col rounded-xl border p-4 text-left transition"
    :class="
      selected
        ? 'border-primary bg-primary/10 shadow-soft'
        : 'border-outline-variant bg-surface-container hover:border-primary/50 hover:bg-surface-container-high'
    "
    @click="emit('select')"
  >
    <div class="mb-3 flex items-start gap-3">
      <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
        <BaseIcon :name="template.icon" :size="22" />
      </span>
      <div class="min-w-0">
        <h3 class="text-content-heading m-0 text-sm font-semibold">{{ template.name }}</h3>
        <p class="text-body m-0 mt-1 text-xs text-on-surface-variant">{{ template.description }}</p>
      </div>
    </div>

    <div class="mb-3 flex flex-wrap gap-1.5">
      <BaseBadge variant="neutral">{{ template.frontendStackLabel }}</BaseBadge>
      <BaseBadge variant="neutral">{{ template.backendStackLabel }}</BaseBadge>
      <BaseBadge variant="neutral">{{ template.databaseStackLabel }}</BaseBadge>
    </div>

    <p class="text-body m-0 text-xs text-on-surface-variant">
      {{ t('templates.includes') }}: {{ template.suggestedSystems.slice(0, 4).join(', ') }}
    </p>
  </button>
</template>
