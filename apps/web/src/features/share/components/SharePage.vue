<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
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
import { fetchSharedProject } from '@/features/share/api'
import { graphUtils } from '@/features/graph'
import GraphNode from '@/features/graph/components/GraphNode.vue'
import GraphToolbar from '@/features/graph/components/GraphToolbar.vue'
import GraphLegend from '@/features/graph/components/GraphLegend.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const { t } = useI18n()

const token = computed(() => String(route.params.token))
const categoryFilter = ref('')
const progressFilter = ref('')
const selectedSystemId = ref<number | null>(null)
const highlightedIds = ref<number[]>([])

const shareQuery = useQuery({
  queryKey: computed(() => ['share', token.value]),
  queryFn: () => fetchSharedProject(token.value),
  enabled: computed(() => token.value.length > 0),
})

const filteredGraph = computed(() => {
  const graph = shareQuery.data.value?.graph
  if (!graph) return null
  if (!categoryFilter.value && !progressFilter.value) return graph
  return {
    ...graph,
    nodes: graph.nodes.filter((node) => {
      if (categoryFilter.value && node.category !== categoryFilter.value) return false
      if (progressFilter.value && node.progress.status !== progressFilter.value) return false
      return true
    }),
    edges: graph.edges,
  }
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
    shareQuery.data.value?.graph.meta.categories.map((category) => ({
      value: category.value,
      label: category.label,
    })) ?? [],
)

const nodeTypes = { graphNode: GraphNode } as NodeTypesObject

function onNodeClick(event: { node: { id: string } }): void {
  selectedSystemId.value = Number(event.node.id)
}

function onPaneClick(): void {
  selectedSystemId.value = null
  highlightedIds.value = []
}
</script>

<template>
  <div class="flex h-screen flex-col bg-surface">
    <header class="border-b border-outline-variant bg-surface-container px-6 py-4">
      <p class="m-0 text-xs font-semibold uppercase tracking-wide text-primary">{{ t('share.banner') }}</p>
      <h1 class="m-0 mt-1 text-xl font-semibold text-on-surface">{{ shareQuery.data.value?.project.name }}</h1>
      <p class="m-0 mt-1 text-sm text-on-surface-variant">{{ shareQuery.data.value?.project.description }}</p>
    </header>

    <BaseSkeleton v-if="shareQuery.isLoading.value" class="m-8" variant="page" />
    <ErrorState
      v-else-if="shareQuery.isError.value"
      class="m-auto"
      :title="t('share.invalid')"
      @retry="shareQuery.refetch()"
    />

    <div v-else class="relative min-h-0 flex-1">
      <GraphToolbar
        :categories="categoryOptions"
        :category-filter="categoryFilter"
        :progress-filter="progressFilter"
        readonly
        @update:category-filter="categoryFilter = $event"
        @update:progress-filter="progressFilter = $event"
      />
      <VueFlow
        :nodes="flowNodes"
        :edges="flowEdges"
        :node-types="nodeTypes"
        fit-view-on-init
        class="h-full w-full"
        @node-click="onNodeClick"
        @pane-click="onPaneClick"
      >
        <Background />
        <Controls />
        <MiniMap />
      </VueFlow>
      <GraphLegend class="absolute bottom-4 left-4" />
    </div>
  </div>
</template>
