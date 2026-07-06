<script setup lang="ts">
import { computed, inject } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { useStackLabels } from '@/features/projects/useStackLabels'
import { useProjectGraph } from '@/features/projects/useProjectGraph'
import { activeProjectKey } from '@/features/projects/context'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import StatCard from '@/shared/components/composite/StatCard.vue'
import ProgressBar from '@/shared/components/composite/ProgressBar.vue'
import ProgressRing from '@/shared/components/composite/ProgressRing.vue'
import StackChip from '@/shared/components/composite/StackChip.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import { formatDate } from '@/shared/utils/format'

const router = useRouter()
const { t } = useI18n()
const modalStore = useModalStore()
const { label: stackLabel } = useStackLabels()

const project = inject(activeProjectKey)
const projectId = computed(() => project?.value?.id ?? 0)

const {
  graphQuery,
  graphReady,
  totalSystems,
  completedSystems,
  inProgressSystems,
  nextSystem,
  allComplete,
} = useProjectGraph(projectId)

const blueprintsQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'blueprints']),
  queryFn: () => projectsApi.fetchBlueprints(projectId.value),
  enabled: computed(() => projectId.value > 0),
})

const latestBlueprint = computed(() => blueprintsQuery.data.value?.[0] ?? null)
const features = computed(() => project?.value?.optionalFeatures ?? [])
const graphFailed = computed(() => graphQuery.data.value?.status === 'failed')
const graphGenerating = computed(() => graphQuery.data.value?.status === 'generating')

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

function continueBuilding(): void {
  if (nextSystem.value) {
    router.push({
      name: 'project-system-detail',
      params: { id: projectId.value, systemId: nextSystem.value.id },
    })
    return
  }
  router.push({ name: 'project-graph', params: { id: projectId.value } })
}
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <section
      class="mb-8 rounded-2xl border border-outline-variant bg-surface-container p-6 shadow-soft"
    >
      <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-5">
          <ProgressRing
            v-if="graphReady && totalSystems > 0"
            :value="completedSystems"
            :max="totalSystems"
          />
          <div
            v-else
            class="flex size-[5.5rem] shrink-0 items-center justify-center rounded-full border border-outline-variant bg-surface-container-high"
          >
            <BaseIcon name="account_tree" :size="32" class="text-on-surface-variant" />
          </div>

          <div class="min-w-0">
            <div class="mb-2 flex flex-wrap items-center gap-2">
              <h1 class="text-page-title m-0 truncate">{{ project?.name ?? t('nav.overview') }}</h1>
              <StatusBadge
                v-if="project"
                :status="project.status"
                :label="t(`project.status.${project.status}`)"
              />
            </div>
            <p class="text-body m-0">{{ t('project.overview.subtitle') }}</p>

            <p v-if="graphReady && allComplete" class="m-0 mt-2 text-sm font-medium text-success">
              {{ t('project.overview.allComplete') }}
            </p>
            <p v-else-if="graphReady && nextSystem" class="m-0 mt-2 text-sm text-on-surface-variant">
              {{ t('project.overview.upNext') }}
              <span class="font-medium text-on-surface">{{ nextSystem.name }}</span>
            </p>
            <p v-else-if="graphGenerating" class="m-0 mt-2 text-sm text-on-surface-variant">
              {{ t('project.overview.notReady') }}
            </p>
            <p v-else-if="graphFailed" class="m-0 mt-2 text-sm text-danger">
              {{ t('project.overview.failed') }}
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <BaseButton
            v-if="graphReady"
            variant="primary"
            @click="continueBuilding"
          >
            <BaseIcon name="play_arrow" :size="18" />
            {{ allComplete ? t('project.overview.viewGraph') : t('project.overview.continueBuilding') }}
          </BaseButton>
          <BaseButton variant="secondary" @click="router.push({ name: 'project-graph', params: { id: projectId } })">
            <BaseIcon name="account_tree" :size="18" />
            {{ t('project.overview.openGraph') }}
          </BaseButton>
          <BaseButton
            v-if="graphFailed"
            variant="secondary"
            :loading="regenerateMutation.isPending.value"
            @click="handleRegenerate"
          >
            {{ t('graph.regenerate.action') }}
          </BaseButton>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
      <div class="flex flex-col gap-6 lg:col-span-2">
        <SectionCard :title="t('project.overview.about')">
          <p class="text-body m-0 whitespace-pre-line text-on-surface">{{ project?.description }}</p>
        </SectionCard>

        <SectionCard :title="t('project.overview.progress')">
          <div v-if="graphReady" class="flex flex-col gap-4">
            <ProgressBar :value="completedSystems" :max="totalSystems" />
            <p class="text-body m-0">
              {{ t('project.overview.systemsCompleted', { completed: completedSystems, total: totalSystems }) }}
            </p>
            <div class="grid grid-cols-3 gap-3">
              <StatCard icon="list" :label="t('nav.systems')" :value="totalSystems" />
              <StatCard icon="pending" :label="t('graph.progress.in_progress')" :value="inProgressSystems" />
              <StatCard icon="check_circle" :label="t('graph.progress.completed')" :value="completedSystems" />
            </div>
          </div>
          <p v-else-if="graphGenerating" class="text-body m-0">{{ t('project.overview.notReady') }}</p>
          <p v-else class="text-body m-0 text-danger">{{ t('project.overview.failed') }}</p>
        </SectionCard>
      </div>

      <div class="flex flex-col gap-6">
        <SectionCard :title="t('project.overview.techStack')">
          <div class="flex flex-wrap gap-2">
            <StackChip icon="code" :label="stackLabel(project?.frontendStack ?? '')" variant="primary" />
            <StackChip icon="dns" :label="stackLabel(project?.backendStack ?? '')" />
            <StackChip icon="database" :label="stackLabel(project?.databaseStack ?? '')" />
          </div>
          <div class="mt-4">
            <p class="text-section-title mb-2">{{ t('project.overview.features') }}</p>
            <div v-if="features.length" class="flex flex-wrap gap-2">
              <StackChip
                v-for="feature in features"
                :key="feature"
                icon="extension"
                :label="stackLabel(feature)"
              />
            </div>
            <p v-else class="text-body m-0">{{ t('project.overview.noFeatures') }}</p>
          </div>
        </SectionCard>

        <SectionCard :title="t('project.overview.latestBlueprint')">
          <div v-if="latestBlueprint" class="flex flex-col gap-3">
            <div class="flex items-center justify-between gap-3">
              <span class="text-section-title">
                {{ t('project.overview.version', { version: latestBlueprint.version }) }}
              </span>
              <StatusBadge
                :status="latestBlueprint.status"
                :label="t(`project.blueprints.statuses.${latestBlueprint.status}`)"
              />
            </div>
            <p class="text-body m-0">
              {{ t('project.blueprints.generatedAt', { date: formatDate(latestBlueprint.generatedAt) }) }}
            </p>
            <BaseButton
              variant="secondary"
              size="sm"
              @click="router.push({ name: 'project-blueprints', params: { id: projectId } })"
            >
              {{ t('nav.blueprints') }}
            </BaseButton>
          </div>
          <p v-else class="text-body m-0">{{ t('project.blueprints.empty') }}</p>
        </SectionCard>
      </div>
    </div>
  </div>
</template>
