import type { RouteRecordRaw } from 'vue-router'

export const projectsRoutes: RouteRecordRaw[] = [
  {
    path: '/projects',
    name: 'projects',
    component: () => import('@/features/projects/components/ProjectsPage.vue'),
    meta: { layout: 'app', requiresAuth: true },
  },
  {
    path: '/projects/new',
    name: 'projects-create',
    component: () => import('@/features/projects/components/CreateProjectPage.vue'),
    meta: { layout: 'app', requiresAuth: true },
  },
  {
    path: '/projects/:id/graph',
    name: 'project-graph',
    component: () => import('@/features/graph/components/GraphPage.vue'),
    meta: { layout: 'graph', requiresAuth: true },
  },
]
