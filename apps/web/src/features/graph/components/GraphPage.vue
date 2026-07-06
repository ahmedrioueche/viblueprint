<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { VueFlow, type NodeTypesObject } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import { Controls } from '@vue-flow/controls'
import { MiniMap } from '@vue-flow/minimap'
import '@vue-flow/core/dist/style.css'
import '@vue-flow/core/dist/theme-default.css'
import '@vue-flow/controls/dist/style.css'
import '@vue-flow/minimap/dist/style.css'
import { projectsApi } from '@/features/projects'
import { graphUtils } from '@/features/graph'
import GraphNode from '@/features/graph/components/GraphNode.vue'
import GraphToolbar from '@/features/graph/components/GraphToolbar.vue'
import GraphLegend from '@/features/graph/components/GraphLegend.vue'
import GraphGeneratingOverlay from '@/features/graph/components/GraphGeneratingOverlay.vue'
import SystemPanel from '@/features/systems/components/SystemPanel.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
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
  return graphUtils.toFlowEdges(graph, selectedSystemId.value, highlightedIds.value)
})

const categoryOptions = computed(
  () =>
    graphQuery.data.value?.meta.categories.map((category) => ({
      value: category.value,
      label: category.label,
    })) ?? [],
)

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

function onPaneClick(): void {
  selectedSystemId.value = null
  highlightedIds.value = []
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
</script>

<template>
  <div class="flex h-full flex-col">
    <GraphToolbar
      :version="graphQuery.data.value?.version"
      :categories="categoryOptions"
      :category-filter="categoryFilter"
      :progress-filter="progressFilter"
      :regenerating="regenerateMutation.isPending.value"
      @update:category-filter="categoryFilter = $event"
      @update:progress-filter="progressFilter = $event"
      @regenerate="handleRegenerate"
    />

    <div class="relative min-h-0 flex-1">
      <BaseSkeleton v-if="graphQuery.isLoading.value" variant="canvas" />
      <ErrorState
        v-else-if="graphQuery.isError.value"
        :title="t('common.retry')"
        @retry="graphQuery.refetch()"
      />
      <GraphGeneratingOverlay v-else-if="graphQuery.data.value?.status === 'generating'" />
      <ErrorState
        v-else-if="graphQuery.data.value?.status === 'failed'"
        :title="t('graph.failed.title')"
        :message="graphQuery.data.value?.statusMessage ?? undefined"
        @retry="handleRegenerate"
      />
      <template v-else>
        <VueFlow
          class="graph-canvas size-full"
          :nodes="flowNodes"
          :edges="flowEdges"
          :node-types="nodeTypes"
          :default-viewport="{ zoom: 0.85 }"
          :min-zoom="0.2"
          :max-zoom="1.5"
          fit-view-on-init
          @node-click="onNodeClick"
          @pane-click="onPaneClick"
        >
          <Background pattern-color="var(--color-outline-variant)" :gap="24" />
          <Controls class="graph-controls" />
          <MiniMap
            class="graph-minimap"
            :node-color="(node) => (node.data?.color as string) ?? 'var(--color-primary)'"
            :mask-color="'rgb(5 5 8 / 0.75)'"
          />
        </VueFlow>

        <GraphLegend />
      </template>

      <Transition name="panel-slide">
        <SystemPanel
          v-if="selectedSystemId"
          :system-id="selectedSystemId"
          @close="selectedSystemId = null; highlightedIds = []"
          @neighbors="onPanelNeighbors"
          @select-system="selectedSystemId = $event"
        />
      </Transition>
    </div>
  </div>
</template>

<style>
.graph-canvas .vue-flow__edge-text {
  font-family: var(--font-sans);
}

.graph-controls {
  display: flex;
  gap: 0.25rem;
  border: 1px solid var(--color-outline-variant);
  border-radius: var(--radius-lg);
  background: color-mix(in srgb, var(--color-surface-container) 92%, transparent);
  box-shadow: var(--shadow-soft);
  overflow: hidden;
}

.graph-controls button {
  border: none;
  background: transparent;
  color: var(--color-on-surface-variant);
  width: 2rem;
  height: 2rem;
}

.graph-controls button:hover {
  background: var(--color-surface-container-high);
  color: var(--color-on-surface);
}

.graph-minimap {
  border: 1px solid var(--color-outline-variant);
  border-radius: var(--radius-lg);
  background: color-mix(in srgb, var(--color-surface-container) 92%, transparent);
  box-shadow: var(--shadow-soft);
  overflow: hidden;
}

.panel-slide-enter-active,
.panel-slide-leave-active {
  transition:
    transform 0.22s ease,
    opacity 0.22s ease;
}

.panel-slide-enter-from,
.panel-slide-leave-to {
  transform: translateX(100%);
  opacity: 0;
}
</style>
