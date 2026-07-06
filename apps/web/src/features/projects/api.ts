import { apiRequest, apiRequestWithEnvelope } from '@/shared/api/client'
import type { PaginationMeta } from '@/shared/types/api'
import type { BlueprintStatusResource } from '@/shared/types/blueprint'
import type { ArchitectureGraph } from '@/shared/types/graph'
import type { CreateProjectPayload, Project } from '@/shared/types/project'

export interface ProjectListResponse {
  items: Project[]
  meta: PaginationMeta
}

export async function fetchProjects(page = 1): Promise<ProjectListResponse> {
  const response = await apiRequestWithEnvelope<Project[]>('get', '/projects', {
    params: { page },
  })

  return {
    items: response.data,
    meta: response.meta as unknown as PaginationMeta,
  }
}

export function fetchProject(id: number): Promise<Project> {
  return apiRequest<Project>('get', `/projects/${id}`)
}

export function createProject(payload: CreateProjectPayload): Promise<Project> {
  return apiRequest<Project>('post', '/projects', payload)
}

export function updateProject(id: number, payload: CreateProjectPayload): Promise<Project> {
  return apiRequest<Project>('put', `/projects/${id}`, payload)
}

export function fetchBlueprints(projectId: number): Promise<BlueprintStatusResource[]> {
  return apiRequest<BlueprintStatusResource[]>('get', `/projects/${projectId}/blueprints`)
}

export function deleteProject(id: number): Promise<void> {
  return apiRequest<void>('delete', `/projects/${id}`)
}

export function fetchProjectGraph(
  projectId: number,
  filters?: { category?: string; progress?: string },
): Promise<ArchitectureGraph> {
  return apiRequest<ArchitectureGraph>('get', `/projects/${projectId}/graph`, undefined, {
    params: filters,
  })
}

export function requestBlueprint(projectId: number): Promise<BlueprintStatusResource> {
  return apiRequest<BlueprintStatusResource>('post', `/projects/${projectId}/blueprints`)
}

export function fetchBlueprintStatus(blueprintId: number): Promise<BlueprintStatusResource> {
  return apiRequest<BlueprintStatusResource>('get', `/blueprints/${blueprintId}/status`)
}
