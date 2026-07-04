import { describe, expect, it } from 'vitest'
import { graphUtils } from '@/features/graph'

describe('graphUtils', () => {
  it('maps nodes and edges for vue-flow', () => {
    const nodes = graphUtils.toFlowNodes(
      [
        {
          id: 1,
          slug: 'auth',
          name: 'Auth',
          category: 'backend',
          position: { x: 10, y: 20 },
          progress: { status: 'not_started', notes: null },
          outgoingCount: 1,
          incomingCount: 0,
        },
      ],
      1,
      [],
    )

    expect(nodes[0]?.id).toBe('1')
    expect(nodes[0]?.data.label).toBe('Auth')

    const edges = graphUtils.toFlowEdges({
      blueprintId: 1,
      projectId: 1,
      version: 1,
      status: 'completed',
      statusMessage: null,
      nodes: [],
      edges: [{ id: 5, sourceSystemId: 1, targetSystemId: 2, relationshipType: 'depends_on' }],
      meta: { nodeCount: 0, edgeCount: 1, bounds: null, categories: [] },
    })

    expect(edges[0]?.source).toBe('1')
    expect(edges[0]?.target).toBe('2')
  })
})
