import type { ArchitectureGraph, GraphNode } from '@/shared/types/graph'

export function filterGraph(
  graph: ArchitectureGraph,
  categoryFilter: string,
  progressFilter: string,
): ArchitectureGraph {
  let nodes: GraphNode[] = graph.nodes

  if (categoryFilter) {
    nodes = nodes.filter((node) => node.category === categoryFilter)
  }

  if (progressFilter) {
    nodes = nodes.filter((node) => node.progress.status === progressFilter)
  }

  const visibleIds = new Set(nodes.map((node) => node.id))
  const edges = graph.edges.filter(
    (edge) => visibleIds.has(edge.sourceSystemId) && visibleIds.has(edge.targetSystemId),
  )

  const outgoingCounts = new Map<number, number>()
  const incomingCounts = new Map<number, number>()

  for (const edge of edges) {
    outgoingCounts.set(edge.sourceSystemId, (outgoingCounts.get(edge.sourceSystemId) ?? 0) + 1)
    incomingCounts.set(edge.targetSystemId, (incomingCounts.get(edge.targetSystemId) ?? 0) + 1)
  }

  const filteredNodes = nodes.map((node) => ({
    ...node,
    outgoingCount: outgoingCounts.get(node.id) ?? 0,
    incomingCount: incomingCounts.get(node.id) ?? 0,
  }))

  const xs = filteredNodes.map((node) => node.position.x)
  const ys = filteredNodes.map((node) => node.position.y)

  return {
    ...graph,
    nodes: filteredNodes,
    edges,
    meta: {
      ...graph.meta,
      nodeCount: filteredNodes.length,
      edgeCount: edges.length,
      bounds:
        filteredNodes.length === 0
          ? null
          : {
              minX: Math.min(...xs),
              minY: Math.min(...ys),
              maxX: Math.max(...xs),
              maxY: Math.max(...ys),
            },
    },
  }
}
