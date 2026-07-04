export type OnboardingStep = 'basics' | 'stacks' | 'features' | 'review'
export type OnboardingFlowStatus = 'required' | 'in_progress' | 'completed'

export interface StackOption {
  value: string
  label: string
  description?: string
}

export interface StackCatalog {
  frontend: StackOption[]
  backend: StackOption[]
  database: StackOption[]
  optionalFeatures: StackOption[]
}

export interface ProjectDraft {
  id: number
  status: string
  name: string
  description: string | null
  frontendStack: string | null
  backendStack: string | null
  databaseStack: string | null
  optionalFeatures: string[]
}

export interface OnboardingState {
  status: OnboardingFlowStatus
  currentStep: OnboardingStep
  completedSteps: OnboardingStep[]
  draftProject: ProjectDraft | null
}

export interface OnboardingCompleteResult {
  project: ProjectDraft & { status: 'active' }
  blueprint: {
    id: number
    projectId: number
    version: number
    status: string
    statusMessage: string | null
  }
}
