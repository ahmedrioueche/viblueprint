import type { RouteRecordRaw } from 'vue-router'

export const onboardingRoutes: RouteRecordRaw[] = [
  {
    path: '/onboarding',
    name: 'onboarding',
    component: () => import('@/features/onboarding/components/OnboardingPage.vue'),
    meta: { layout: 'blank', requiresAuth: true },
  },
  {
    path: '/onboarding/generating',
    name: 'onboarding-generating',
    component: () => import('@/features/onboarding/components/OnboardingGeneratingPage.vue'),
    meta: { layout: 'blank', requiresAuth: true },
  },
]
