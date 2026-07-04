import { apiRequest } from '@/shared/api/client'
import type {
  OnboardingCompleteResult,
  OnboardingState,
  OnboardingStep,
  StackCatalog,
} from '@/shared/types/onboarding'

export function fetchOnboarding(): Promise<OnboardingState> {
  return apiRequest<OnboardingState>('get', '/onboarding')
}

export function fetchStacks(): Promise<StackCatalog> {
  return apiRequest<StackCatalog>('get', '/stacks')
}

export function saveOnboardingStep(
  step: OnboardingStep,
  payload: Record<string, unknown>,
): Promise<OnboardingState> {
  return apiRequest<OnboardingState>('patch', '/onboarding', { step, ...payload })
}

export function completeOnboarding(): Promise<OnboardingCompleteResult> {
  return apiRequest<OnboardingCompleteResult>('post', '/onboarding/complete')
}

export function resetOnboarding(): Promise<void> {
  return apiRequest<void>('delete', '/onboarding')
}
