<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { fetchDashboard } from '@/features/dashboard/api'
import { fetchMarketplaceTemplates } from '@/features/templates/api'
import { projectsApi } from '@/features/projects'
import { useAuthStore } from '@/features/auth'
import ProjectCard from '@/features/projects/components/ProjectCard.vue'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import StatCard from '@/shared/components/composite/StatCard.vue'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import type { Project } from '@/shared/types/project'

const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()
const modalStore = useModalStore()

const projectsQuery = useQuery({
  queryKey: ['projects'],
  queryFn: () => projectsApi.fetchProjects(),
})

const dashboardQuery = useQuery({
  queryKey: ['dashboard'],
  queryFn: fetchDashboard,
})

const marketplaceQuery = useQuery({
  queryKey: ['templates', 'marketplace'],
  queryFn: fetchMarketplaceTemplates,
})

const projects = computed(() => projectsQuery.data.value?.items ?? [])
const totalProjects = computed(() => projectsQuery.data.value?.meta?.total ?? projects.value.length)
const activeCount = computed(() => projects.value.filter((p) => p.status === 'active').length)
const recentProjects = computed(() => projects.value.slice(0, 6))
const projectHealth = computed(() => dashboardQuery.data.value?.projectHealth ?? [])
const featuredTemplates = computed(() => marketplaceQuery.data.value ?? [])

function openDeleteModal(project: Project): void {
  modalStore.open('deleteProject', {
    projectName: project.name,
    onConfirm: async () => {
      await projectsApi.deleteProject(project.id)
      await projectsQuery.refetch()
    },
  })
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <PageHeader :title="t('dashboard.welcome', { name: auth.user?.name ?? '' })" :subtitle="t('dashboard.subtitle')">
      <template #actions>
        <BaseButton variant="primary" @click="router.push({ name: 'projects-create' })">
          <BaseIcon name="add" :size="18" />
          {{ t('dashboard.newProject') }}
        </BaseButton>
      </template>
    </PageHeader>

    <BaseSkeleton v-if="projectsQuery.isLoading.value" variant="page" />
    <ErrorState v-else-if="projectsQuery.isError.value" :title="t('common.retry')" @retry="projectsQuery.refetch()" />

    <template v-else>
      <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-4">
        <StatCard icon="folder" :label="t('dashboard.stats.projects')" :value="totalProjects" />
        <StatCard icon="bolt" :label="t('dashboard.stats.active')" :value="activeCount" />
      </div>

      <SectionCard v-if="projectHealth.length" :title="t('dashboard.health.title')">
        <ul class="m-0 flex list-none flex-col gap-2 p-0">
          <li
            v-for="item in projectHealth"
            :key="item.projectId"
            class="flex items-center justify-between rounded-lg border border-outline-variant bg-surface-container-high px-4 py-3"
          >
            <span class="font-medium text-on-surface">{{ item.projectName }}</span>
            <span class="text-sm text-on-surface-variant">{{ item.score }}/100 · {{ item.issueCount }} issues</span>
          </li>
        </ul>
      </SectionCard>

      <SectionCard v-if="featuredTemplates.length" :title="t('dashboard.marketplace.title')">
        <div class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-3">
          <article
            v-for="template in featuredTemplates"
            :key="template.slug"
            class="rounded-xl border border-outline-variant bg-surface-container-high p-4"
          >
            <p class="m-0 text-sm font-semibold text-on-surface">{{ template.name }}</p>
            <p class="m-0 mt-1 text-xs text-on-surface-variant">{{ template.curator }}</p>
          </article>
        </div>
      </SectionCard>

      <SectionCard :title="t('dashboard.recentProjects')">
        <template #actions>
          <BaseButton variant="secondary" size="sm" @click="router.push({ name: 'projects' })">
            {{ t('dashboard.browseProjects') }}
          </BaseButton>
        </template>

        <EmptyState
          v-if="!recentProjects.length"
          icon="folder_open"
          :title="t('dashboard.empty.title')"
          :message="t('dashboard.empty.message')"
          :action-label="t('dashboard.newProject')"
          @action="router.push({ name: 'projects-create' })"
        />
        <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(17rem,1fr))] gap-4">
          <ProjectCard
            v-for="project in recentProjects"
            :key="project.id"
            :project="project"
            @delete="openDeleteModal"
          />
        </div>
      </SectionCard>
    </template>
  </div>
</template>
