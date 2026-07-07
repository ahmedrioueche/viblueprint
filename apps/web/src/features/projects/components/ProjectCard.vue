<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useStackLabels } from '@/features/projects/useStackLabels'
import { useProjectGraph } from '@/features/projects/useProjectGraph'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import ProgressRing from '@/shared/components/composite/ProgressRing.vue'
import StackChip from '@/shared/components/composite/StackChip.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import type { Project } from '@/shared/types/project'

interface Props {
  project: Project
}

const props = defineProps<Props>()

const emit = defineEmits<{
  delete: [project: Project]
}>()

const router = useRouter()
const { t } = useI18n()
const { label: stackLabel } = useStackLabels()

const projectId = computed(() => props.project.id)
const graphEnabled = computed(() => props.project.status === 'active')
const { graphReady, totalSystems, completedSystems } = useProjectGraph(projectId, {
  enabled: graphEnabled,
})

const showProgress = computed(
  () => props.project.status === 'active' && graphReady.value && totalSystems.value > 0,
)

const progressPercent = computed(() => {
  if (!showProgress.value) return 0
  return Math.round((completedSystems.value / totalSystems.value) * 100)
})

function open(): void {
  router.push({ name: 'project-overview', params: { id: props.project.id } })
}
</script>

<template>
  <article
    class="group flex cursor-pointer flex-col rounded-xl border border-outline-variant bg-surface-container p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:bg-surface-container-high hover:shadow-[0_8px_24px_rgb(0_0_0/0.22)]"
    @click="open"
  >
    <div class="flex items-start justify-between gap-3">
      <h3 class="m-0 truncate text-lg font-semibold text-on-surface transition group-hover:text-primary">
        {{ project.name }}
      </h3>
      <StatusBadge :status="project.status" :label="t(`project.status.${project.status}`)" />
    </div>

    <p class="mt-2 mb-4 line-clamp-2 flex-1 text-sm text-on-surface-variant">{{ project.description }}</p>

    <div v-if="showProgress" class="mb-4 flex items-center gap-3">
      <ProgressRing :value="completedSystems" :max="totalSystems" class="size-12 shrink-0" />
      <div class="min-w-0 flex-1">
        <div class="mb-1.5 flex items-center justify-between text-xs text-on-surface-variant">
          <span>{{ t('project.overview.progress') }}</span>
          <span class="font-semibold text-on-surface">{{ progressPercent }}%</span>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-surface-container-highest">
          <div
            class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container transition-[width] duration-500"
            :style="{ width: `${progressPercent}%` }"
          />
        </div>
      </div>
    </div>

    <div class="flex items-center justify-between gap-2">
      <div class="flex flex-wrap gap-1.5">
        <StackChip icon="code" :label="stackLabel(project.frontendStack)" variant="primary" />
        <StackChip icon="dns" :label="stackLabel(project.backendStack)" />
      </div>
      <button
        type="button"
        class="flex size-8 shrink-0 items-center justify-center rounded-md text-on-surface-variant opacity-0 transition hover:bg-danger/15 hover:text-danger group-hover:opacity-100"
        :aria-label="t('projects.delete.confirm')"
        @click.stop="emit('delete', project)"
      >
        <BaseIcon name="delete" :size="18" />
      </button>
    </div>
  </article>
</template>
