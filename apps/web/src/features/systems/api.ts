import { apiRequest } from '@/shared/api/client'
import type { GeneratedPrompt, ImplementationPath, SystemDetail } from '@/shared/types/system'

export function fetchSystem(id: number): Promise<SystemDetail> {
  return apiRequest<SystemDetail>('get', `/systems/${id}`)
}

export function updateSystemProgress(
  id: number,
  payload: { status: string; notes?: string | null },
): Promise<SystemDetail> {
  return apiRequest<SystemDetail>('patch', `/systems/${id}/progress`, payload)
}

export function fetchPrompts(systemId: number, path?: ImplementationPath): Promise<GeneratedPrompt[]> {
  return apiRequest<GeneratedPrompt[]>('get', `/systems/${systemId}/prompts`, undefined, {
    params: path ? { path } : undefined,
  })
}

export function generatePrompt(systemId: number, implementationPath: ImplementationPath = 'mvp'): Promise<GeneratedPrompt> {
  return apiRequest<GeneratedPrompt>('post', `/systems/${systemId}/prompts`, { implementationPath })
}

export function deferSystem(systemId: number): Promise<{ systemId: number; status: string }> {
  return apiRequest<{ systemId: number; status: string }>('post', `/systems/${systemId}/defer`)
}

export function buildEditorContext(system: SystemDetail, prompt: string): string {
  return [
    '# ViBlueprint system context',
    '',
    `System: ${system.name} (${system.slug})`,
    `Category: ${system.category}`,
    '',
    '## What',
    system.what,
    '',
    '## Why',
    system.why,
    '',
    '## Implementation prompt',
    prompt,
  ].join('\n')
}
