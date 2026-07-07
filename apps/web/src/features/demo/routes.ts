import type { RouteRecordRaw } from 'vue-router'

export const demoRoutes: RouteRecordRaw[] = [
  {
    path: '/demo',
    name: 'demo',
    component: () => import('@/features/demo/components/DemoPage.vue'),
    meta: { layout: 'demo', public: true },
  },
]
