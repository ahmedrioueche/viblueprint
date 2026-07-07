import type { RouteRecordRaw } from 'vue-router'

export const settingsRoutes: RouteRecordRaw[] = [
  {
    path: '/settings',
    name: 'settings',
    component: () => import('@/features/settings/components/SettingsLayout.vue'),
    redirect: { name: 'settings-profile' },
    meta: { layout: 'workspace', requiresAuth: true },
    children: [
      {
        path: 'profile',
        name: 'settings-profile',
        component: () => import('@/features/settings/components/SettingsProfilePage.vue'),
      },
      {
        path: 'security',
        name: 'settings-security',
        component: () => import('@/features/settings/components/SettingsSecurityPage.vue'),
      },
      {
        path: 'appearance',
        name: 'settings-appearance',
        component: () => import('@/features/settings/components/SettingsAppearancePage.vue'),
      },
      {
        path: 'billing',
        name: 'settings-billing',
        component: () => import('@/features/billing/components/SettingsBillingPage.vue'),
      },
    ],
  },
]
