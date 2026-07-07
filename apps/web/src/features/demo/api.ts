import { apiRequest } from '@/shared/api/client'
import type { DemoBlueprint } from '@/features/demo/types'

export function fetchDemoBlueprint(): Promise<DemoBlueprint> {
  return apiRequest<DemoBlueprint>('get', '/demo')
}
