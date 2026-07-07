export type BuildPlanSystem = {
  id: number
  slug: string
  name: string
  category: string
  progress: {
    status: 'not_started' | 'in_progress' | 'completed' | 'deferred'
    notes: string | null
  }
  latestPrompt?: {
    content: string
    implementationPath: 'mvp' | 'production'
  } | null
}

export type BuildPlan = {
  blueprintId: number
  version: number
  nextSystem: BuildPlanSystem | null
  blockers: BuildPlanSystem[]
  orderedSystems: BuildPlanSystem[]
  allComplete: boolean
}

export type ProjectExportFormat = 'markdown' | 'json' | 'zip'
