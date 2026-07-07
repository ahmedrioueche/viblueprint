import { apiRequest } from '@/shared/api/client'
import type { ProjectShareLink, SharedProject, SystemComment } from '@/shared/types/share'

export function fetchSharedProject(token: string): Promise<SharedProject> {
  return apiRequest<SharedProject>('get', `/share/${token}`)
}

export function fetchShareLinks(projectId: number): Promise<ProjectShareLink[]> {
  return apiRequest<ProjectShareLink[]>('get', `/projects/${projectId}/share-links`)
}

export function createShareLink(projectId: number, expiresInDays?: number): Promise<ProjectShareLink> {
  return apiRequest<ProjectShareLink>('post', `/projects/${projectId}/share-links`, {
    expiresInDays: expiresInDays ?? null,
  })
}

export function revokeShareLink(projectId: number, linkId: number): Promise<void> {
  return apiRequest<void>('delete', `/projects/${projectId}/share-links/${linkId}`)
}

export function fetchSystemComments(systemId: number): Promise<SystemComment[]> {
  return apiRequest<SystemComment[]>('get', `/systems/${systemId}/comments`)
}

export function createSystemComment(systemId: number, body: string): Promise<SystemComment> {
  return apiRequest<SystemComment>('post', `/systems/${systemId}/comments`, { body })
}
