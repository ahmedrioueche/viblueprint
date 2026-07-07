<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { VueFlow, type NodeTypesObject } from '@vue-flow/core'
import { Background } from '@vue-flow/background'
import { Controls } from '@vue-flow/controls'
import { MiniMap } from '@vue-flow/minimap'
import '@vue-flow/core/dist/style.css'
import '@vue-flow/core/dist/theme-default.css'
import '@vue-flow/controls/dist/style.css'
import '@vue-flow/minimap/dist/style.css'
import { fetchDemoBlueprint, filterGraph } from '@/features/demo'
import { graphUtils } from '@/features/graph'
import DemoBanner from '@/features/demo/components/DemoBanner.vue'
import DemoSystemPanel from '@/features/demo/components/DemoSystemPanel.vue'
import GraphNode from '@/features/graph/components/GraphNode.vue'
import GraphToolbar from '@/features/graph/components/GraphToolbar.vue'
import GraphLegend from '@/features/graph/components/GraphLegend.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const { t } = useI18n()

const categoryFilter = ref('')
const progressFilter = ref('')
const selectedSystemId = ref<number | null>(null)
const highlightedIds = ref<number[]>([])

const demoQuery = useQuery({
  queryKey: ['demo'],
  queryFn: () => fetchDemoBlueprint(),
  staleTime: 1000 * 60 * 30,
})

const filteredGraph = computed(() => {
  const graph = demoQuery.data.value?.graph
  if (!graph) return null
  return filterGraph(graph, categoryFilter.value, progressFilter.value)
})

const flowNodes = computed(() => {
  const graph = filteredGraph.value
  if (!graph) return []
  return graphUtils.toFlowNodes(graph.nodes, selectedSystemId.value, highlightedIds.value).map((node) => ({
    ...node,
    type: 'graphNode',
  }))
})

const flowEdges = computed(() => {
  const graph = filteredGraph.value
  if (!graph) return []
  return graphUtils.toFlowEdges(graph, selectedSystemId.value, highlightedIds.value)
})

const categoryOptions = computed(
  () =>
    demoQuery.data.value?.graph.meta.categories.map((category) => ({
      value: category.value,
      label: category.label,
    })) ?? [],
)

const selectedSystem = computed(() =>
  demoQuery.data.value?.systems.find((system) => system.id === selectedSystemId.value) ?? null,
)

const nodeTypes = { graphNode: GraphNode } as NodeTypesObject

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
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col">
    <DemoBanner />

    <GraphToolbar
      :version="demoQuery.data.value?.graph.version"
      :categories="categoryOptions"
      :category-filter="categoryFilter"
      :progress-filter="progressFilter"
      readonly
      @update:category-filter="categoryFilter = $event"
      @update:progress-filter="progressFilter = $event"
    />

    <div class="relative min-h-0 flex-1">
      <BaseSkeleton v-if="demoQuery.isLoading.value" variant="canvas" />
      <ErrorState
        v-else-if="demoQuery.isError.value"
        :title="t('common.retry')"
        @retry="demoQuery.refetch()"
      />
      <template v-else-if="filteredGraph">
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
        <DemoSystemPanel
          v-if="selectedSystem"
          :system="selectedSystem"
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
