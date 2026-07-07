export type BlueprintStatus = 'pending' | 'processing' | 'completed' | 'failed'

export interface BlueprintStatusResource {
  id: number
  projectId: number
  version: number
  status: BlueprintStatus
  statusMessage: string | null
  generatedAt: string | null
  createdAt: string
  isReference?: boolean
}
