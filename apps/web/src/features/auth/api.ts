import { apiRequest } from '@/shared/api/client'
import { config } from '@/config'
import type { AuthTokenPayload, User } from '@/shared/types/auth'

export interface LoginPayload {
  email: string
  password: string
}

export interface RegisterPayload {
  name: string
  email: string
  password: string
  passwordConfirmation: string
}

export function login(payload: LoginPayload): Promise<AuthTokenPayload> {
  return apiRequest<AuthTokenPayload>('post', '/auth/login', payload)
}

export function register(payload: RegisterPayload): Promise<AuthTokenPayload> {
  return apiRequest<AuthTokenPayload>('post', '/auth/register', payload)
}

export function logout(): Promise<void> {
  return apiRequest<void>('post', '/auth/logout')
}

export function fetchMe(): Promise<User> {
  return apiRequest<User>('get', '/auth/me')
}

export type OAuthProvider = 'google' | 'github'

export function redirectToOAuth(provider: OAuthProvider): void {
  window.location.assign(config.oauth[provider])
}

export function forgotPassword(email: string): Promise<{ message: string }> {
  return apiRequest<{ message: string }>('post', '/auth/forgot-password', { email })
}

export function resetPassword(payload: {
  email: string
  token: string
  password: string
  passwordConfirmation: string
}): Promise<{ message: string }> {
  return apiRequest<{ message: string }>('post', '/auth/reset-password', payload)
}

export function resendVerificationEmail(): Promise<{ message: string }> {
  return apiRequest<{ message: string }>('post', '/auth/email/resend')
}
