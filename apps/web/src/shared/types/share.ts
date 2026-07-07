export type ProjectShareLink = {
  id: number
  token: string
  url: string
  expiresAt: string | null
  revokedAt: string | null
  isActive: boolean
  createdAt: string
}

export type SharedProject = {
  project: {
    name: string
    description: string
  }
  graph: import('@/shared/types/graph').ArchitectureGraph
  readOnly: boolean
}

export type SystemComment = {
  id: number
  systemId: number
  body: string
  author: {
    id: number
    name: string
  }
  createdAt: string
}
