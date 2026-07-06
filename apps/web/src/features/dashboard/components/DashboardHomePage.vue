<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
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

const projects = computed(() => projectsQuery.data.value?.items ?? [])
const totalProjects = computed(() => projectsQuery.data.value?.meta?.total ?? projects.value.length)
const activeCount = computed(() => projects.value.filter((p) => p.status === 'active').length)
const recentProjects = computed(() => projects.value.slice(0, 6))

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
