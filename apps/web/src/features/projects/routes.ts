import type { RouteRecordRaw } from 'vue-router'

export const projectsRoutes: RouteRecordRaw[] = [
  {
    path: '/projects',
    name: 'projects',
    component: () => import('@/features/projects/components/ProjectsPage.vue'),
    meta: { layout: 'workspace', requiresAuth: true },
  },
  {
    path: '/projects/new',
    name: 'projects-create',
    component: () => import('@/features/projects/components/CreateProjectPage.vue'),
    meta: { layout: 'workspace', requiresAuth: true },
  },
  {
    path: '/projects/:id',
    name: 'project-overview',
    component: () => import('@/features/projects/components/ProjectOverviewPage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/graph',
    name: 'project-graph',
    component: () => import('@/features/graph/components/GraphPage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/systems',
    name: 'project-systems',
    component: () => import('@/features/projects/components/ProjectSystemsPage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/systems/:systemId',
    name: 'project-system-detail',
    component: () => import('@/features/projects/components/SystemDetailPage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/blueprints/compare',
    name: 'project-blueprints-compare',
    component: () => import('@/features/projects/components/ProjectBlueprintComparePage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/blueprints',
    name: 'project-blueprints',
    component: () => import('@/features/projects/components/ProjectBlueprintsPage.vue'),
    meta: { layout: 'project', requiresAuth: true },
  },
  {
    path: '/projects/:id/settings',
    name: 'project-settings',
    component: () => import('@/features/projects/components/ProjectSettingsLayout.vue'),
    redirect: { name: 'project-settings-general' },
    meta: { layout: 'project', requiresAuth: true },
    children: [
      {
        path: 'general',
        name: 'project-settings-general',
        component: () => import('@/features/projects/components/ProjectSettingsGeneralPage.vue'),
      },
      {
        path: 'stack',
        name: 'project-settings-stack',
        component: () => import('@/features/projects/components/ProjectSettingsTechStackPage.vue'),
      },
      {
        path: 'repository',
        name: 'project-settings-repository',
        component: () => import('@/features/projects/components/ProjectSettingsRepositoryPage.vue'),
      },
      {
        path: 'sharing',
        name: 'project-settings-sharing',
        component: () => import('@/features/projects/components/ProjectSettingsSharePage.vue'),
      },
      {
        path: 'danger',
        name: 'project-settings-danger',
        component: () => import('@/features/projects/components/ProjectSettingsDangerPage.vue'),
      },
    ],
  },
]
