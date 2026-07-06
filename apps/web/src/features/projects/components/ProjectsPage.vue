<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import ProjectCard from '@/features/projects/components/ProjectCard.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import type { Project } from '@/shared/types/project'

const router = useRouter()
const { t } = useI18n()
const modalStore = useModalStore()

const projectsQuery = useQuery({
  queryKey: ['projects'],
  queryFn: () => projectsApi.fetchProjects(),
})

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
  <div>
    <PageHeader :title="t('projects.title')" :subtitle="t('projects.subtitle')">
      <template #actions>
        <BaseButton variant="primary" @click="router.push({ name: 'projects-create' })">
          {{ t('projects.create') }}
        </BaseButton>
      </template>
    </PageHeader>

    <BaseSkeleton v-if="projectsQuery.isLoading.value" variant="page" />
    <ErrorState
      v-else-if="projectsQuery.isError.value"
      :title="t('common.retry')"
      @retry="projectsQuery.refetch()"
    />
    <EmptyState
      v-else-if="!projectsQuery.data.value?.items.length"
      icon="folder_open"
      :title="t('projects.empty.title')"
      :message="t('projects.empty.message')"
      :action-label="t('projects.create')"
      @action="router.push({ name: 'projects-create' })"
    />
    <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(18rem,1fr))] gap-4">
      <ProjectCard
        v-for="project in projectsQuery.data.value?.items"
        :key="project.id"
        :project="project"
        @delete="openDeleteModal"
      />
    </div>
  </div>
</template>
