export interface ProjectHealthIssue {
  code: string
  severity: 'high' | 'medium' | 'low'
  message: string
  systemId: number | null
  systemSlug: string | null
}

export interface ProjectHealth {
  projectId: number
  blueprintId: number
  version: number
  score: number
  grade: 'excellent' | 'good' | 'fair' | 'needs_attention'
  issues: ProjectHealthIssue[]
}
