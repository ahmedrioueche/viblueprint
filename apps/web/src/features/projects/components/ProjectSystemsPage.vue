<script setup lang="ts">
import { computed, inject, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { activeProjectKey } from '@/features/projects/context'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSelect from '@/shared/components/base/BaseSelect.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'

const router = useRouter()
const { t } = useI18n()

const project = inject(activeProjectKey)
const projectId = computed(() => project?.value?.id ?? 0)

const categoryFilter = ref('')
const progressFilter = ref('')

const graphQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'graph', categoryFilter.value, progressFilter.value]),
  queryFn: () =>
    projectsApi.fetchProjectGraph(projectId.value, {
      category: categoryFilter.value || undefined,
      progress: progressFilter.value || undefined,
    }),
  enabled: computed(() => projectId.value > 0),
})

const categories = computed(() => graphQuery.data.value?.meta.categories ?? [])
const nodes = computed(() => graphQuery.data.value?.nodes ?? [])

function categoryLabel(value: string): string {
  return categories.value.find((c) => c.value === value)?.label ?? value
}

function openSystem(systemId: number): void {
  router.push({ name: 'project-system-detail', params: { id: projectId.value, systemId } })
}

const progressOptions = computed(() => [
  { value: 'not_started', label: t('graph.progress.not_started') },
  { value: 'in_progress', label: t('graph.progress.in_progress') },
  { value: 'completed', label: t('graph.progress.completed') },
])

const categoryOptions = computed(() =>
  categories.value.map((category) => ({
    value: category.value,
    label: category.label,
  })),
)
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <PageHeader :title="t('nav.systems')" :subtitle="t('project.systems.subtitle')">
      <template #actions>
        <div class="w-40">
          <BaseSelect
            id="systems-category-filter"
            v-model="categoryFilter"
            size="sm"
            :aria-label="t('graph.filters.category')"
            :placeholder="t('graph.filters.category')"
            :options="categoryOptions"
          />
        </div>
        <div class="w-40">
          <BaseSelect
            id="systems-progress-filter"
            v-model="progressFilter"
            size="sm"
            :aria-label="t('graph.filters.progress')"
            :placeholder="t('graph.filters.progress')"
            :options="progressOptions"
          />
        </div>
      </template>
    </PageHeader>

    <BaseSkeleton v-if="graphQuery.isLoading.value" variant="page" />
    <ErrorState v-else-if="graphQuery.isError.value" :title="t('common.retry')" @retry="graphQuery.refetch()" />
    <EmptyState
      v-else-if="graphQuery.data.value?.status === 'generating'"
      icon="progress_activity"
      :title="t('graph.generating.title')"
      :message="t('graph.generating.subtitle')"
    />
    <EmptyState v-else-if="!nodes.length" icon="list" :title="t('project.systems.empty')" />
    <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(20rem,1fr))] gap-4">
      <button
        v-for="node in nodes"
        :key="node.id"
        type="button"
        class="group flex flex-col gap-3 rounded-xl border border-outline-variant bg-surface-container p-5 text-left transition hover:border-primary/50 hover:bg-surface-container-high"
        @click="openSystem(node.id)"
      >
        <div class="flex items-start justify-between gap-3">
          <h3 class="m-0 text-base font-semibold text-on-surface">{{ node.name }}</h3>
          <StatusBadge :status="node.progress.status" :label="t(`graph.progress.${node.progress.status}`)" />
        </div>
        <div class="flex items-center justify-between gap-3">
          <BaseBadge variant="primary">{{ categoryLabel(node.category) }}</BaseBadge>
          <span class="flex items-center gap-2 text-xs text-on-surface-variant">
            <span class="flex items-center gap-1"><BaseIcon name="north_east" :size="14" />{{ node.outgoingCount }}</span>
            <span class="flex items-center gap-1"><BaseIcon name="south_west" :size="14" />{{ node.incomingCount }}</span>
          </span>
        </div>
      </button>
    </div>
  </div>
</template>
