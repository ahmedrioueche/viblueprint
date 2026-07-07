import { apiDownload, apiRequest, apiRequestWithEnvelope } from '@/shared/api/client'
import type { CreateProjectFromTemplatePayload, CreateProjectFromTemplateResponse } from '@/features/templates/types'
import type { BuildPlan, ProjectExportFormat } from '@/shared/types/buildPlan'
import type { PaginationMeta } from '@/shared/types/api'
import type { ArchitectureReview } from '@/shared/types/architectureReview'
import type { BlueprintComparison } from '@/shared/types/blueprintCompare'
import type { BlueprintStatusResource } from '@/shared/types/blueprint'
import type { ArchitectureGraph } from '@/shared/types/graph'
import type { ProjectHealth } from '@/shared/types/health'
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

export function updateGraphPositions(
  projectId: number,
  positions: Array<{ systemId: number; x: number; y: number }>,
): Promise<{ message: string }> {
  return apiRequest<{ message: string }>('patch', `/projects/${projectId}/graph/positions`, { positions })
}

export function autoLayoutGraph(projectId: number): Promise<ArchitectureGraph> {
  return apiRequest<ArchitectureGraph>('post', `/projects/${projectId}/graph/auto-layout`)
}

export function requestBlueprint(projectId: number): Promise<BlueprintStatusResource> {
  return apiRequest<BlueprintStatusResource>('post', `/projects/${projectId}/blueprints`)
}

export function fetchBlueprintStatus(blueprintId: number): Promise<BlueprintStatusResource> {
  return apiRequest<BlueprintStatusResource>('get', `/blueprints/${blueprintId}/status`)
}

export function fetchBuildPlan(projectId: number): Promise<BuildPlan> {
  return apiRequest<BuildPlan>('get', `/projects/${projectId}/build-plan`)
}

export function fetchProjectHealth(projectId: number): Promise<ProjectHealth> {
  return apiRequest<ProjectHealth>('get', `/projects/${projectId}/health`)
}

export function createProjectFromTemplate(
  payload: CreateProjectFromTemplatePayload,
): Promise<CreateProjectFromTemplateResponse> {
  return apiRequest<CreateProjectFromTemplateResponse>('post', '/projects/from-template', payload)
}

export async function exportProject(projectId: number, format: ProjectExportFormat): Promise<void> {
  const { blob, filename } = await apiDownload(`/projects/${projectId}/export`, { format })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}

export function fetchBlueprintCompare(
  projectId: number,
  fromBlueprintId: number,
  toBlueprintId: number,
): Promise<BlueprintComparison> {
  return apiRequest<BlueprintComparison>('get', `/projects/${projectId}/blueprints/compare`, undefined, {
    params: {
      from: String(fromBlueprintId),
      to: String(toBlueprintId),
    },
  })
}

export function setBlueprintReference(blueprintId: number): Promise<BlueprintStatusResource> {
  return apiRequest<BlueprintStatusResource>('post', `/blueprints/${blueprintId}/reference`)
}

export function requestArchitectureReview(projectId: number): Promise<ArchitectureReview> {
  return apiRequest<ArchitectureReview>('post', `/projects/${projectId}/architecture-review`)
}
