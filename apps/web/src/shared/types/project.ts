export interface Project {
  id: number
  status: string
  templateSlug?: string | null
  name: string
  description: string
  frontendStack: string
  backendStack: string
  databaseStack: string
  optionalFeatures: string[]
  createdAt: string
  updatedAt: string
}

export interface CreateProjectPayload {
  name: string
  description: string
  frontendStack: string
  backendStack: string
  databaseStack: string
  optionalFeatures?: string[]
}
