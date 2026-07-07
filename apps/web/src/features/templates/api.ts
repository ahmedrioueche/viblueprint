import { apiRequest } from '@/shared/api/client'
import type {
  CreateProjectFromTemplatePayload,
  CreateProjectFromTemplateResponse,
  ProjectTemplate,
} from '@/features/templates/types'

export function fetchTemplates(): Promise<ProjectTemplate[]> {
  return apiRequest<ProjectTemplate[]>('get', '/templates')
}

export function fetchMarketplaceTemplates(): Promise<ProjectTemplate[]> {
  return apiRequest<ProjectTemplate[]>('get', '/templates/marketplace')
}

export function createProjectFromTemplate(
  payload: CreateProjectFromTemplatePayload,
): Promise<CreateProjectFromTemplateResponse> {
  return apiRequest<CreateProjectFromTemplateResponse>('post', '/projects/from-template', payload)
}
