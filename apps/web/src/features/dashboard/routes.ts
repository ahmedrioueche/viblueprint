import type { RouteRecordRaw } from 'vue-router'

export const dashboardRoutes: RouteRecordRaw[] = [
  {
    path: '/dashboard',
    name: 'dashboard',
    component: () => import('@/features/dashboard/components/DashboardHomePage.vue'),
    meta: { layout: 'workspace', requiresAuth: true },
  },
]
