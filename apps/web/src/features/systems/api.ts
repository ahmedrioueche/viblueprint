import { apiRequest } from '@/shared/api/client'
import type { GeneratedPrompt, SystemDetail } from '@/shared/types/system'

export function fetchSystem(id: number): Promise<SystemDetail> {
  return apiRequest<SystemDetail>('get', `/systems/${id}`)
}

export function updateSystemProgress(
  id: number,
  payload: { status: string; notes?: string | null },
): Promise<SystemDetail> {
  return apiRequest<SystemDetail>('patch', `/systems/${id}/progress`, payload)
}

export function fetchPrompts(systemId: number): Promise<GeneratedPrompt[]> {
  return apiRequest<GeneratedPrompt[]>('get', `/systems/${systemId}/prompts`)
}

export function generatePrompt(systemId: number): Promise<GeneratedPrompt> {
  return apiRequest<GeneratedPrompt>('post', `/systems/${systemId}/prompts`)
}
