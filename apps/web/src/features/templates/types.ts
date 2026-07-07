export interface ProjectTemplate {
  slug: string
  name: string
  description: string
  icon: string
  frontendStack: string
  backendStack: string
  databaseStack: string
  frontendStackLabel: string
  backendStackLabel: string
  databaseStackLabel: string
  optionalFeatures: string[]
  suggestedSystems: string[]
  featured?: boolean
  curator?: string
  category?: string
}

export interface CreateProjectFromTemplatePayload {
  template: string
  name?: string
  description?: string
}

export interface CreateProjectFromTemplateResponse {
  project: import('@/shared/types/project').Project
  blueprint: import('@/shared/types/blueprint').BlueprintStatusResource
}
