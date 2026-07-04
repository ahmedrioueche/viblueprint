export interface GraphNodePosition {
  x: number
  y: number
}

export interface GraphNodeProgress {
  status: 'not_started' | 'in_progress' | 'completed'
  notes: string | null
}

export interface GraphNode {
  id: number
  slug: string
  name: string
  category: string
  position: GraphNodePosition
  progress: GraphNodeProgress
  outgoingCount: number
  incomingCount: number
}

export interface GraphEdge {
  id: number
  sourceSystemId: number
  targetSystemId: number
  relationshipType: string
}

export interface GraphMeta {
  nodeCount: number
  edgeCount: number
  bounds: {
    minX: number
    minY: number
    maxX: number
    maxY: number
  } | null
  categories: Array<{ value: string; label: string }>
}

export interface ArchitectureGraph {
  blueprintId: number
  projectId: number
  version: number
  status: string
  statusMessage: string | null
  pollUrl?: string | null
  nodes: GraphNode[]
  edges: GraphEdge[]
  meta: GraphMeta
}
