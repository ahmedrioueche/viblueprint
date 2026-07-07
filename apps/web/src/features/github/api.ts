import { apiRequest } from '@/shared/api/client'

export interface GithubConnection {
  connected: boolean
  scopes: string[]
}

export interface GithubRepository {
  id: number
  owner: string
  name: string
  fullName: string
  description: string
  defaultBranch: string
  htmlUrl: string
  private: boolean
  updatedAt: string
}

export interface ProjectRepositoryLink {
  projectId: number
  githubRepoId: number
  owner: string
  name: string
  fullName: string
  defaultBranch: string
  htmlUrl: string
  syncStatus: 'pending' | 'syncing' | 'completed' | 'failed'
  syncMessage: string | null
  lastSyncedAt: string | null
  analysis: {
    systems?: Record<string, { status: string; matchedPaths: string[]; matchCount: number }>
    scannedPaths?: number
    scannedAt?: string
  } | null
}

export function fetchGithubConnection(): Promise<GithubConnection> {
  return apiRequest<GithubConnection>('get', '/github/connection')
}

export function createGithubAuthorizationUrl(projectId?: number): Promise<{ authorizationUrl: string }> {
  return apiRequest<{ authorizationUrl: string }>('post', '/github/authorization-url', {
    projectId,
  })
}

export function fetchGithubRepositories(): Promise<GithubRepository[]> {
  return apiRequest<GithubRepository[]>('get', '/github/repositories')
}

export function fetchProjectRepository(projectId: number): Promise<ProjectRepositoryLink | null> {
  return apiRequest<ProjectRepositoryLink | null>('get', `/projects/${projectId}/repository`)
}

export function linkProjectRepository(
  projectId: number,
  payload: { owner: string; name: string },
): Promise<ProjectRepositoryLink> {
  return apiRequest<ProjectRepositoryLink>('post', `/projects/${projectId}/repository`, payload)
}

export function syncProjectRepository(projectId: number): Promise<ProjectRepositoryLink> {
  return apiRequest<ProjectRepositoryLink>('post', `/projects/${projectId}/repository/sync`)
}

export function unlinkProjectRepository(projectId: number): Promise<void> {
  return apiRequest<void>('delete', `/projects/${projectId}/repository`)
}
