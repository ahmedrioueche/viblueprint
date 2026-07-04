<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import { useModalStore } from '@/shared/stores/useModalStore'

const router = useRouter()
const { t } = useI18n()
const modalStore = useModalStore()

const projectsQuery = useQuery({
  queryKey: ['projects'],
  queryFn: () => projectsApi.fetchProjects(),
})

function openDeleteModal(project: { id: number; name: string }): void {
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
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-bold text-on-surface">{{ t('projects.title') }}</h1>
      <BaseButton variant="primary" @click="router.push({ name: 'projects-create' })">
        {{ t('projects.create') }}
      </BaseButton>
    </div>

    <BaseSkeleton v-if="projectsQuery.isLoading.value" />
    <ErrorState
      v-else-if="projectsQuery.isError.value"
      :title="t('common.retry')"
      @retry="projectsQuery.refetch()"
    />
    <EmptyState
      v-else-if="!projectsQuery.data.value?.items.length"
      :title="t('projects.empty.title')"
      :message="t('projects.empty.message')"
      :action-label="t('projects.create')"
      @action="router.push({ name: 'projects-create' })"
    />
    <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(18rem,1fr))] gap-4">
      <article
        v-for="project in projectsQuery.data.value?.items"
        :key="project.id"
        class="rounded-lg border border-outline-variant bg-surface-container p-5"
      >
        <div class="flex items-start justify-between gap-3">
          <h2 class="m-0 text-lg font-semibold text-on-surface">{{ project.name }}</h2>
          <BaseBadge variant="primary">{{ project.frontendStack }}</BaseBadge>
        </div>
        <p class="my-3 mb-4 text-sm text-on-surface-variant">{{ project.description }}</p>
        <div class="flex gap-2">
          <BaseButton variant="primary" size="sm" @click="router.push({ name: 'project-graph', params: { id: project.id } })">
            {{ t('projects.openGraph') }}
          </BaseButton>
          <BaseButton variant="secondary" size="sm" @click="openDeleteModal(project)">
            {{ t('projects.delete.confirm') }}
          </BaseButton>
        </div>
      </article>
    </div>
  </div>
</template>
