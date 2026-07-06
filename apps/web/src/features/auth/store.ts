import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import type { OnboardingStatus, User } from '@/shared/types/auth'

export type AuthStatus = 'idle' | 'authenticating' | 'authenticated' | 'unauthenticated'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(null)
  const status = ref<AuthStatus>('idle')

  const isAuthenticated = computed(() => status.value === 'authenticated' && !!token.value)
  const onboardingStatus = computed(() => user.value?.onboardingStatus ?? 'required')

  function setSession(nextUser: User, nextToken: string): void {
    user.value = nextUser
    token.value = nextToken
    status.value = 'authenticated'
  }

  function setUser(nextUser: User): void {
    user.value = nextUser
    status.value = 'authenticated'
  }

  function setOnboardingStatus(next: OnboardingStatus): void {
    if (user.value) {
      user.value = { ...user.value, onboardingStatus: next }
    }
  }

  function clearSession(): void {
    user.value = null
    token.value = null
    status.value = 'unauthenticated'
  }

  function setAuthenticating(): void {
    status.value = 'authenticating'
  }

  return {
    user,
    token,
    status,
    isAuthenticated,
    onboardingStatus,
    setSession,
    setUser,
    setOnboardingStatus,
    clearSession,
    setAuthenticating,
  }
})
