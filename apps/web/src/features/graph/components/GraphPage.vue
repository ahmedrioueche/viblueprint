<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { VueFlow, type NodeTypesObject } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import { Controls } from '@vue-flow/controls'
import '@vue-flow/core/dist/style.css'
import '@vue-flow/core/dist/theme-default.css'
import '@vue-flow/controls/dist/style.css'
import { projectsApi } from '@/features/projects'
import { graphUtils } from '@/features/graph'
import GraphNode from '@/features/graph/components/GraphNode.vue'
import SystemPanel from '@/features/systems/components/SystemPanel.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'
import { useModalStore } from '@/shared/stores/useModalStore'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const modalStore = useModalStore()

const projectId = computed(() => Number(route.params.id))
const categoryFilter = ref('')
const progressFilter = ref('')
const selectedSystemId = ref<number | null>(null)
const highlightedIds = ref<number[]>([])

const graphQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'graph', categoryFilter.value, progressFilter.value]),
  queryFn: () =>
    projectsApi.fetchProjectGraph(projectId.value, {
      category: categoryFilter.value || undefined,
      progress: progressFilter.value || undefined,
    }),
  enabled: computed(() => Number.isFinite(projectId.value) && projectId.value > 0),
  refetchInterval: (query) => (query.state.data?.status === 'generating' ? 2000 : false),
})

const flowNodes = computed(() => {
  const graph = graphQuery.data.value
  if (!graph) return []
  return graphUtils.toFlowNodes(graph.nodes, selectedSystemId.value, highlightedIds.value).map((node) => ({
    ...node,
    type: 'graphNode',
  }))
})

const flowEdges = computed(() => {
  const graph = graphQuery.data.value
  if (!graph) return []
  return graphUtils.toFlowEdges(graph)
})

const nodeTypes = { graphNode: GraphNode } as NodeTypesObject

const regenerateMutation = useMutation({
  mutationFn: () => projectsApi.requestBlueprint(projectId.value),
  onSuccess: async (blueprint) => {
    await router.push({
      name: 'onboarding-generating',
      query: { projectId: String(projectId.value), blueprintId: String(blueprint.id) },
    })
  },
})

function onNodeClick(event: { node: { id: string } }): void {
  selectedSystemId.value = Number(event.node.id)
}

function onPanelNeighbors(ids: number[]): void {
  highlightedIds.value = ids
}

function handleRegenerate(): void {
  modalStore.open('regenerateBlueprint', {
    projectName: `Project #${projectId.value}`,
    onConfirm: async () => {
      await regenerateMutation.mutateAsync()
    },
  })
}

const selectClasses =
  'rounded-md border border-outline-variant bg-surface-container-high px-3 py-2 text-sm text-on-surface'
</script>

<template>
  <div class="flex h-screen flex-col">
    <header
      class="flex items-center justify-between gap-4 border-b border-outline-variant bg-surface-container px-6 py-4"
    >
      <div>
        <h1 class="m-0 text-lg font-semibold text-on-surface">{{ t('graph.title') }}</h1>
        <p v-if="graphQuery.data.value" class="m-0 text-[0.8125rem] text-on-surface-variant">
          v{{ graphQuery.data.value.version }}
        </p>
      </div>
      <div class="flex items-center gap-2">
        <select v-model="categoryFilter" :class="selectClasses" :aria-label="t('graph.filters.category')">
          <option value="">{{ t('graph.filters.all') }}</option>
          <option
            v-for="category in graphQuery.data.value?.meta.categories ?? []"
            :key="category.value"
            :value="category.value"
          >
            {{ category.label }}
          </option>
        </select>
        <select v-model="progressFilter" :class="selectClasses" :aria-label="t('graph.filters.progress')">
          <option value="">{{ t('graph.filters.all') }}</option>
          <option value="not_started">{{ t('graph.progress.not_started') }}</option>
          <option value="in_progress">{{ t('graph.progress.in_progress') }}</option>
          <option value="completed">{{ t('graph.progress.completed') }}</option>
        </select>
        <BaseButton variant="secondary" size="sm" @click="handleRegenerate">
          {{ t('graph.regenerate.action') }}
        </BaseButton>
        <BaseButton variant="secondary" size="sm" @click="router.push({ name: 'projects' })">
          {{ t('projects.title') }}
        </BaseButton>
      </div>
    </header>

    <div class="relative min-h-0 flex-1">
      <BaseSkeleton v-if="graphQuery.isLoading.value" />
      <ErrorState
        v-else-if="graphQuery.isError.value"
        :title="t('common.retry')"
        @retry="graphQuery.refetch()"
      />
      <EmptyState
        v-else-if="graphQuery.data.value?.status === 'generating'"
        :title="t('graph.generating.title')"
        :message="t('graph.generating.subtitle')"
      />
      <ErrorState
        v-else-if="graphQuery.data.value?.status === 'failed'"
        :title="t('graph.failed.title')"
        :message="graphQuery.data.value?.statusMessage ?? undefined"
        @retry="handleRegenerate"
      />
      <VueFlow
        v-else
        class="size-full"
        :nodes="flowNodes"
        :edges="flowEdges"
        :node-types="nodeTypes"
        fit-view-on-init
        @node-click="onNodeClick"
      >
        <Background />
        <Controls />
      </VueFlow>

      <SystemPanel
        v-if="selectedSystemId"
        :system-id="selectedSystemId"
        @close="selectedSystemId = null; highlightedIds = []"
        @neighbors="onPanelNeighbors"
        @select-system="selectedSystemId = $event"
      />
    </div>
  </div>
</template>
