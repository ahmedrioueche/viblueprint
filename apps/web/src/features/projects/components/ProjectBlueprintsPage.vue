<script setup lang="ts">
import { computed, inject } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { activeProjectKey } from '@/features/projects/context'
import type { ProjectExportFormat } from '@/shared/types/buildPlan'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import EmptyState from '@/shared/components/composite/EmptyState.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import { formatDateTime } from '@/shared/utils/format'

const router = useRouter()
const { t } = useI18n()
const modalStore = useModalStore()

const project = inject(activeProjectKey)
const projectId = computed(() => project?.value?.id ?? 0)

const blueprintsQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'blueprints']),
  queryFn: () => projectsApi.fetchBlueprints(projectId.value),
  enabled: computed(() => projectId.value > 0),
})

const blueprints = computed(() => blueprintsQuery.data.value ?? [])

const regenerateMutation = useMutation({
  mutationFn: () => projectsApi.requestBlueprint(projectId.value),
  onSuccess: async (blueprint) => {
    await router.push({
      name: 'onboarding-generating',
      query: { projectId: String(projectId.value), blueprintId: String(blueprint.id) },
    })
  },
})

function handleRegenerate(): void {
  modalStore.open('regenerateBlueprint', {
    projectName: project?.value?.name ?? '',
    onConfirm: async () => {
      await regenerateMutation.mutateAsync()
    },
  })
}

const exportMutation = useMutation({
  mutationFn: (format: ProjectExportFormat) => projectsApi.exportProject(projectId.value, format),
})

const referenceMutation = useMutation({
  mutationFn: (blueprintId: number) => projectsApi.setBlueprintReference(blueprintId),
  onSuccess: () => blueprintsQuery.refetch(),
})
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <PageHeader :title="t('nav.blueprints')" :subtitle="t('project.blueprints.subtitle')">
      <template #actions>
        <BaseButton
          variant="secondary"
          :loading="exportMutation.isPending.value"
          @click="exportMutation.mutate('zip')"
        >
          {{ t('project.overview.exportZip') }}
        </BaseButton>
        <BaseButton variant="primary" :loading="regenerateMutation.isPending.value" @click="handleRegenerate">
          {{ t('graph.regenerate.action') }}
        </BaseButton>
      </template>
    </PageHeader>

    <BaseSkeleton v-if="blueprintsQuery.isLoading.value" variant="page" />
    <ErrorState
      v-else-if="blueprintsQuery.isError.value"
      :title="t('common.retry')"
      @retry="blueprintsQuery.refetch()"
    />
    <EmptyState v-else-if="!blueprints.length" icon="layers" :title="t('project.blueprints.empty')" />
    <ul v-else class="m-0 flex list-none flex-col gap-3 p-0">
      <li
        v-for="(blueprint, index) in blueprints"
        :key="blueprint.id"
        class="flex flex-col gap-2 rounded-xl border border-outline-variant bg-surface-container p-5"
      >
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span class="text-base font-semibold text-on-surface">
              {{ t('project.overview.version', { version: blueprint.version }) }}
            </span>
            <BaseBadge v-if="index === 0" variant="primary">{{ t('project.blueprints.current') }}</BaseBadge>
            <BaseBadge v-if="blueprint.isReference" variant="neutral">{{ t('project.blueprints.reference') }}</BaseBadge>
            <StatusBadge
              :status="blueprint.status"
              :label="t(`project.blueprints.statuses.${blueprint.status}`)"
            />
          </div>
          <div class="flex flex-wrap gap-2">
            <BaseButton
              v-if="blueprint.status === 'completed' && index < blueprints.length - 1"
              variant="secondary"
              size="sm"
              @click="
                router.push({
                  name: 'project-blueprints-compare',
                  params: { id: projectId },
                  query: { from: blueprints[index + 1]?.id, to: blueprint.id },
                })
              "
            >
              {{ t('project.blueprints.comparePrevious', { version: blueprints[index + 1]?.version }) }}
            </BaseButton>
            <BaseButton
              v-if="blueprint.status === 'completed' && index > 0"
              variant="secondary"
              size="sm"
              @click="
                router.push({
                  name: 'project-blueprints-compare',
                  params: { id: projectId },
                  query: { from: blueprint.id, to: blueprints[0]?.id },
                })
              "
            >
              {{ t('project.blueprints.compareLatest') }}
            </BaseButton>
            <BaseButton
              v-if="blueprint.status === 'completed' && !blueprint.isReference"
              variant="secondary"
              size="sm"
              :loading="referenceMutation.isPending.value"
              @click="referenceMutation.mutate(blueprint.id)"
            >
              {{ t('project.blueprints.markReference') }}
            </BaseButton>
            <BaseButton
              v-if="blueprint.status === 'completed'"
              variant="secondary"
              size="sm"
              @click="router.push({ name: 'project-graph', params: { id: projectId } })"
            >
              {{ t('project.blueprints.openGraph') }}
            </BaseButton>
          </div>
        </div>
        <p class="m-0 text-sm text-on-surface-variant">
          {{ t('project.blueprints.generatedAt', { date: formatDateTime(blueprint.generatedAt ?? blueprint.createdAt) }) }}
        </p>
        <p v-if="blueprint.statusMessage" class="m-0 text-sm text-danger">{{ blueprint.statusMessage }}</p>
      </li>
    </ul>
  </div>
</template>
