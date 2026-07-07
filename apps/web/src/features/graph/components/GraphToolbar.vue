<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BaseChip from '@/shared/components/base/BaseChip.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface FilterOption {
  value: string
  label: string
}

interface Props {
  version?: number
  categories: FilterOption[]
  categoryFilter: string
  progressFilter: string
  regenerating?: boolean
  layouting?: boolean
  layoutSaving?: boolean
  layoutSaved?: boolean
  readonly?: boolean
}

defineProps<Props>()

const emit = defineEmits<{
  'update:categoryFilter': [value: string]
  'update:progressFilter': [value: string]
  regenerate: []
  autoLayout: []
}>()

const { t } = useI18n()

const progressFilters = [
  { value: '', label: t('graph.filters.all') },
  { value: 'not_started', label: t('graph.progress.not_started') },
  { value: 'in_progress', label: t('graph.progress.in_progress') },
  { value: 'completed', label: t('graph.progress.completed') },
  { value: 'deferred', label: t('graph.progress.deferred') },
] as const
</script>

<template>
  <header class="flex flex-col gap-4 border-b border-outline-variant bg-surface-container px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="min-w-0">
      <h1 class="text-page-title m-0 text-lg">{{ t('graph.title') }}</h1>
      <p v-if="version" class="text-body m-0 text-xs">{{ t('graph.version', { version }) }}</p>
    </div>

    <div class="flex flex-col gap-3 lg:items-end">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-on-surface-variant">{{ t('graph.filters.category') }}</span>
        <BaseChip :active="categoryFilter === ''" @click="emit('update:categoryFilter', '')">
          {{ t('graph.filters.all') }}
        </BaseChip>
        <BaseChip
          v-for="category in categories"
          :key="category.value"
          :active="categoryFilter === category.value"
          @click="emit('update:categoryFilter', category.value)"
        >
          {{ category.label }}
        </BaseChip>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-on-surface-variant">{{ t('graph.filters.progress') }}</span>
        <BaseChip
          v-for="filter in progressFilters"
          :key="filter.value || 'all'"
          :active="progressFilter === filter.value"
          @click="emit('update:progressFilter', filter.value)"
        >
          {{ filter.label }}
        </BaseChip>
        <BaseButton
          v-if="!readonly"
          variant="secondary"
          size="sm"
          :loading="layouting"
          @click="emit('autoLayout')"
        >
          <BaseIcon name="account_tree" :size="16" />
          {{ t('graph.autoLayout.action') }}
        </BaseButton>
        <span
          v-if="layoutSaving"
          class="text-xs text-on-surface-variant"
        >
          {{ t('graph.layout.saving') }}
        </span>
        <span
          v-else-if="layoutSaved"
          class="text-xs text-success"
        >
          {{ t('graph.layout.saved') }}
        </span>
        <BaseButton
          v-if="!readonly"
          variant="secondary"
          size="sm"
          class="ml-auto lg:ml-2"
          :loading="regenerating"
          @click="emit('regenerate')"
        >
          <BaseIcon name="refresh" :size="16" />
          {{ t('graph.regenerate.action') }}
        </BaseButton>
      </div>
    </div>
  </header>
</template>
