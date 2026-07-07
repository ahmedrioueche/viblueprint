import { createRouter, createWebHistory } from 'vue-router'
import { authRoutes } from '@/features/auth/routes'
import { demoRoutes } from '@/features/demo/routes'
import { shareRoutes } from '@/features/share/routes'
import { onboardingRoutes } from '@/features/onboarding/routes'
import { projectsRoutes } from '@/features/projects/routes'
import { dashboardRoutes } from '@/features/dashboard/routes'
import { settingsRoutes } from '@/features/settings/routes'
import { useAuthStore } from '@/features/auth'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      redirect: () => {
        const auth = useAuthStore()
        if (!auth.isAuthenticated) return '/login'
        if (auth.onboardingStatus !== 'completed') return '/onboarding'
        return '/dashboard'
      },
    },
    ...authRoutes,
    ...shareRoutes,
    ...demoRoutes,
    ...onboardingRoutes,
    ...dashboardRoutes,
    ...settingsRoutes,
    ...projectsRoutes,
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/app/pages/NotFoundPage.vue'),
      meta: { layout: 'blank' },
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (to.meta.public) {
    return true
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    if (auth.onboardingStatus !== 'completed') {
      return { name: 'onboarding' }
    }
    return { name: 'dashboard' }
  }

  if (
    auth.isAuthenticated &&
    auth.onboardingStatus !== 'completed' &&
    !to.meta.public &&
    !to.path.startsWith('/onboarding') &&
    to.name !== 'login' &&
    to.name !== 'register'
  ) {
    return { name: 'onboarding' }
  }

  return true
})
