export interface SystemRelation {
  id: number
  name: string
  relationshipType: string
}

export interface SystemDetail {
  id: number
  projectId: number
  blueprintId: number
  version: number
  slug: string
  name: string
  category: string
  what: string
  why: string
  when: string
  connections: string
  implementation: string
  position: { x: number; y: number }
  dependencies: SystemRelation[]
  relatedSystems: SystemRelation[]
  neighborIds: number[]
  progress: {
    status: 'not_started' | 'in_progress' | 'completed' | 'deferred'
    notes: string | null
  }
}

export type ImplementationPath = 'mvp' | 'production'

export interface GeneratedPrompt {
  id: number
  systemId: number
  implementationPath?: ImplementationPath
  content: string
  createdAt: string
}
