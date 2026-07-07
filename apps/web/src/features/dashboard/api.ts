import { apiRequest } from '@/shared/api/client'

export type DashboardProjectHealth = {
  projectId: number
  projectName: string
  score: number
  grade: string
  issueCount: number
}

export type DashboardSummary = {
  status: string
  userId: number
  projectHealth: DashboardProjectHealth[]
}

export function fetchDashboard(): Promise<DashboardSummary> {
  return apiRequest<DashboardSummary>('get', '/dashboard')
}
