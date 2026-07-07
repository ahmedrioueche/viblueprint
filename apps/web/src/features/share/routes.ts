import type { RouteRecordRaw } from 'vue-router'

export const shareRoutes: RouteRecordRaw[] = [
  {
    path: '/share/:token',
    name: 'share',
    component: () => import('@/features/share/components/SharePage.vue'),
    meta: { layout: 'blank', public: true },
  },
]
