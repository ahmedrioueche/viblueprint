import { MarkerType, type Edge, type Node } from '@vue-flow/core'
import type { ArchitectureGraph, GraphNode } from '@/shared/types/graph'
import { categoryColors, categoryIcons } from '@/features/graph/constants'

export { categoryColors, categoryIcons, legendCategories, progressStyles } from '@/features/graph/constants'

export function toFlowNodes(
  nodes: GraphNode[],
  selectedId: number | null,
  highlightedIds: number[] = [],
): Node[] {
  return nodes.map((node) => ({
    id: String(node.id),
    position: node.position,
    data: {
      label: node.name,
      category: node.category,
      progress: node.progress.status,
      repoStatus: node.repoStatus,
      color: categoryColors[node.category] ?? 'var(--color-primary)',
      icon: categoryIcons[node.category] ?? 'hub',
      selected: node.id === selectedId,
      highlighted: highlightedIds.includes(node.id),
    },
  }))
}

export function toFlowEdges(
  graph: ArchitectureGraph,
  selectedId: number | null = null,
  highlightedIds: number[] = [],
): Edge[] {
  const activeIds = new Set<number>([
    ...(selectedId !== null ? [selectedId] : []),
    ...highlightedIds,
  ])
  const hasFocus = activeIds.size > 0

  return graph.edges.map((edge) => {
    const connected = activeIds.has(edge.sourceSystemId) || activeIds.has(edge.targetSystemId)

    return {
      id: String(edge.id),
      source: String(edge.sourceSystemId),
      target: String(edge.targetSystemId),
      label: edge.relationshipType.replace(/_/g, ' '),
      type: 'smoothstep',
      animated: connected,
      markerEnd: MarkerType.ArrowClosed,
      style: {
        stroke: connected ? 'var(--color-primary)' : 'var(--color-outline-variant)',
        strokeWidth: connected ? 2.5 : 1.5,
        opacity: hasFocus && !connected ? 0.25 : 0.85,
      },
      labelStyle: {
        fill: 'var(--color-on-surface-variant)',
        fontSize: 10,
        fontWeight: 500,
      },
      labelBgStyle: {
        fill: 'var(--color-surface-container)',
        fillOpacity: 0.92,
      },
      labelBgPadding: [6, 4] as [number, number],
      labelBgBorderRadius: 4,
    }
  })
}
