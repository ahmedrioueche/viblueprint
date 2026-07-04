export type OnboardingStatus = 'required' | 'in_progress' | 'completed'

export interface User {
  id: number
  name: string
  email: string
  emailVerifiedAt: string | null
  onboardingStatus: OnboardingStatus
}

export interface AuthTokenPayload {
  user: User
  token: string
}
