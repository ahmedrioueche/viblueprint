import { ApiError } from '@/shared/types/api'

export type AuthFlow = 'login' | 'register'

/**
 * Maps any thrown error to a safe, user-friendly i18n key.
 * Never surfaces raw backend/server messages (SQL errors, stack traces, etc.).
 */
export function resolveAuthErrorKey(err: unknown, flow: AuthFlow): string {
  if (!(err instanceof ApiError)) {
    return 'auth.errors.generic'
  }

  if (err.code === 'NETWORK_ERROR' || err.status === 0) {
    return 'auth.errors.network'
  }

  if (err.status === 401) {
    return 'auth.errors.invalidCredentials'
  }

  if (err.status === 429) {
    return 'auth.errors.rateLimited'
  }

  if (err.status === 422) {
    if (flow === 'login') {
      return 'auth.errors.invalidCredentials'
    }
    if ('email' in (err.errors ?? {})) {
      return 'auth.errors.emailTaken'
    }
    return 'auth.errors.validation'
  }

  if (err.status >= 500) {
    return 'auth.errors.server'
  }

  return 'auth.errors.generic'
}
