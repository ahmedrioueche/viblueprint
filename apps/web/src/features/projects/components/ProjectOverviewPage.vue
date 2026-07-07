<script setup lang="ts">
import { computed, inject, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { useStackLabels } from '@/features/projects/useStackLabels'
import { useProjectGraph } from '@/features/projects/useProjectGraph'
import { useBuildPlan } from '@/features/projects/useBuildPlan'
import { useProjectHealth } from '@/features/projects/useProjectHealth'
import type { ProjectExportFormat } from '@/shared/types/buildPlan'
import { activeProjectKey } from '@/features/projects/context'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import StatCard from '@/shared/components/composite/StatCard.vue'
import ProgressBar from '@/shared/components/composite/ProgressBar.vue'
import ProgressRing from '@/shared/components/composite/ProgressRing.vue'
import StackChip from '@/shared/components/composite/StackChip.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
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
} = useProjectGraph(projectId)

const {
  nextSystem,
  blockers,
  allComplete,
} = useBuildPlan(projectId, { enabled: graphReady })

const { healthQuery, health, issues } = useProjectHealth(projectId, { enabled: graphReady })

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

const exportMutation = useMutation({
  mutationFn: (format: ProjectExportFormat) => projectsApi.exportProject(projectId.value, format),
})

const reviewMutation = useMutation({
  mutationFn: () => projectsApi.requestArchitectureReview(projectId.value),
})

const copiedPrompt = ref(false)
const showExportModal = ref(false)

function handleExport(format: ProjectExportFormat): void {
  showExportModal.value = false
  exportMutation.mutate(format)
}

async function copyNextPrompt(): Promise<void> {
  const prompt = nextSystem.value?.latestPrompt?.content
  if (!prompt) return
  await navigator.clipboard.writeText(prompt)
  copiedPrompt.value = true
  setTimeout(() => {
    copiedPrompt.value = false
  }, 2000)
}

function openExportModal(): void {
  showExportModal.value = true
}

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
            <p v-else-if="graphReady && nextSystem && !blockers.length" class="m-0 mt-2 text-sm text-on-surface-variant">
              {{ t('project.overview.upNext') }}
              <span class="font-medium text-on-surface">{{ nextSystem.name }}</span>
            </p>
            <p
              v-else-if="graphReady && nextSystem && blockers.length"
              class="m-0 mt-2 text-sm text-warning"
            >
              {{ t('project.overview.upNext') }}
              <span class="font-medium text-on-surface">{{ nextSystem.name }}</span>
              —
              {{ t('project.overview.blockedBy', { system: blockers[0]?.name ?? '' }) }}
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
            v-if="graphReady && nextSystem?.latestPrompt?.content"
            variant="secondary"
            @click="copyNextPrompt"
          >
            <BaseIcon :name="copiedPrompt ? 'check' : 'content_copy'" :size="18" />
            {{ copiedPrompt ? t('common.copied') : t('project.overview.copyNextPrompt') }}
          </BaseButton>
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
          <div v-if="graphReady" class="flex flex-wrap gap-2">
            <BaseButton
              variant="secondary"
              size="sm"
              :loading="exportMutation.isPending.value"
              @click="openExportModal"
            >
              <BaseIcon name="download" :size="18" />
              {{ t('project.overview.export') }}
            </BaseButton>
          </div>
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

        <SectionCard :title="t('health.title')">
          <BaseSkeleton v-if="healthQuery.isLoading.value" :lines="3" />
          <ErrorState
            v-else-if="healthQuery.isError.value"
            :title="t('common.retry')"
            @retry="healthQuery.refetch()"
          />
          <div v-else-if="health" class="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-8">
            <div class="flex shrink-0 items-center gap-4">
              <ProgressRing :value="health.score" :max="100" />
              <div>
                <p class="text-section-title m-0">{{ health.score }}/100</p>
                <p class="text-body m-0 text-sm text-on-surface-variant">
                  {{ t(`health.grade.${health.grade}`) }}
                </p>
              </div>
            </div>
            <div class="min-w-0 flex-1">
              <ul v-if="issues.length" class="m-0 flex list-none flex-col gap-2 p-0">
                <li
                  v-for="issue in issues"
                  :key="issue.code + (issue.systemId ?? '')"
                  class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-2 text-sm"
                >
                  <span
                    class="mr-2 inline-block rounded px-1.5 py-0.5 text-[0.6875rem] font-semibold uppercase"
                    :class="{
                      'bg-danger/15 text-danger': issue.severity === 'high',
                      'bg-warning/15 text-warning': issue.severity === 'medium',
                      'bg-surface-container text-on-surface-variant': issue.severity === 'low',
                    }"
                  >
                    {{ issue.severity }}
                  </span>
                  {{ issue.message }}
                  <BaseButton
                    v-if="issue.systemId"
                    variant="secondary"
                    size="sm"
                    class="ml-2 mt-2"
                    @click="router.push({ name: 'project-system-detail', params: { id: projectId, systemId: issue.systemId } })"
                  >
                    {{ t('health.viewSystem') }}
                  </BaseButton>
                </li>
              </ul>
              <p v-else class="text-body m-0 text-sm text-success">{{ t('health.noIssues') }}</p>
              <BaseButton
                variant="secondary"
                size="sm"
                class="mt-4"
                :loading="reviewMutation.isPending.value"
                @click="reviewMutation.mutate()"
              >
                {{ t('project.overview.aiReview') }}
              </BaseButton>
              <div v-if="reviewMutation.data.value" class="mt-4 rounded-lg border border-outline-variant bg-surface-container-high p-4 text-sm">
                <p class="m-0 font-medium text-on-surface">{{ reviewMutation.data.value.summary }}</p>
                <ul v-if="reviewMutation.data.value.recommendations.length" class="mt-3 mb-0 pl-4">
                  <li v-for="item in reviewMutation.data.value.recommendations" :key="item">{{ item }}</li>
                </ul>
              </div>
            </div>
          </div>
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

    <div
      v-if="showExportModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
      @click.self="showExportModal = false"
    >
      <div class="w-full max-w-md rounded-2xl border border-outline-variant bg-surface-container p-6 shadow-elevated">
        <h2 class="text-section-title m-0">{{ t('project.overview.exportTitle') }}</h2>
        <p class="text-body mt-2 text-on-surface-variant">{{ t('project.overview.exportSubtitle') }}</p>
        <div class="mt-4 flex flex-col gap-2">
          <BaseButton variant="secondary" :loading="exportMutation.isPending.value" @click="handleExport('markdown')">
            {{ t('project.overview.exportMarkdown') }}
          </BaseButton>
          <BaseButton variant="secondary" :loading="exportMutation.isPending.value" @click="handleExport('json')">
            {{ t('project.overview.exportJson') }}
          </BaseButton>
          <BaseButton variant="primary" :loading="exportMutation.isPending.value" @click="handleExport('zip')">
            {{ t('project.overview.exportZip') }}
          </BaseButton>
        </div>
      </div>
    </div>
  </div>
</template>
