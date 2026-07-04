import type { Edge, Node } from '@vue-flow/core'
import type { ArchitectureGraph, GraphNode } from '@/shared/types/graph'

const categoryColors: Record<string, string> = {
  frontend: 'var(--color-category-frontend)',
  backend: 'var(--color-category-backend)',
  database: 'var(--color-category-database)',
  infrastructure: 'var(--color-category-infrastructure)',
}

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
      color: categoryColors[node.category] ?? 'var(--color-primary)',
      selected: node.id === selectedId,
      highlighted: highlightedIds.includes(node.id),
    },
    style: {
      borderColor: node.id === selectedId
        ? 'var(--color-primary)'
        : highlightedIds.includes(node.id)
          ? 'var(--color-warning)'
          : categoryColors[node.category] ?? 'var(--color-outline-variant)',
    },
  }))
}

export function toFlowEdges(graph: ArchitectureGraph): Edge[] {
  return graph.edges.map((edge) => ({
    id: String(edge.id),
    source: String(edge.sourceSystemId),
    target: String(edge.targetSystemId),
    label: edge.relationshipType.replace('_', ' '),
    animated: false,
  }))
}
