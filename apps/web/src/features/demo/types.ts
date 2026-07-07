import type { ArchitectureGraph } from '@/shared/types/graph'
import type { SystemDetail } from '@/shared/types/system'

export interface DemoProject {
  name: string
  description: string
  frontendStack: string
  backendStack: string
  databaseStack: string
}

export interface DemoSystemDetail extends SystemDetail {
  samplePrompt?: string
}

export interface DemoBlueprint {
  project: DemoProject
  graph: ArchitectureGraph
  systems: DemoSystemDetail[]
}
