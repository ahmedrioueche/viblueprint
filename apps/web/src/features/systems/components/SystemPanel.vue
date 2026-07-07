<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { systemsApi } from '@/features/systems'
import { createSystemComment, fetchSystemComments } from '@/features/share/api'
import { categoryIcons } from '@/features/graph/constants'
import type { ImplementationPath } from '@/shared/types/system'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseChip from '@/shared/components/base/BaseChip.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import ProgressSegment from '@/shared/components/base/ProgressSegment.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ContentAccordion from '@/shared/components/composite/ContentAccordion.vue'
import PromptBlock from '@/shared/components/composite/PromptBlock.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

interface Props {
  systemId: number
}

const props = defineProps<Props>()

const emit = defineEmits<{
  close: []
  neighbors: [ids: number[]]
  selectSystem: [id: number]
}>()

const { t } = useI18n()
const queryClient = useQueryClient()
const notes = ref('')
const status = ref<'not_started' | 'in_progress' | 'completed' | 'deferred'>('not_started')
const implementationPath = ref<ImplementationPath>('mvp')
const copiedEditor = ref(false)
const copiedCursor = ref(false)
const commentBody = ref('')

const commentsQuery = useQuery({
  queryKey: computed(() => ['systems', props.systemId, 'comments']),
  queryFn: () => fetchSystemComments(props.systemId),
  enabled: computed(() => props.systemId > 0),
})

const commentMutation = useMutation({
  mutationFn: () => createSystemComment(props.systemId, commentBody.value),
  onSuccess: () => {
    commentBody.value = ''
    queryClient.invalidateQueries({ queryKey: ['systems', props.systemId, 'comments'] })
  },
})

const systemQuery = useQuery({
  queryKey: computed(() => ['systems', props.systemId]),
  queryFn: () => systemsApi.fetchSystem(props.systemId),
})

const promptsQuery = useQuery({
  queryKey: computed(() => ['systems', props.systemId, 'prompts', implementationPath.value]),
  queryFn: () => systemsApi.fetchPrompts(props.systemId, implementationPath.value),
})

watch(
  () => systemQuery.data.value,
  (system) => {
    if (!system) return
    notes.value = system.progress.notes ?? ''
    status.value = system.progress.status
    emit('neighbors', system.neighborIds)
  },
  { immediate: true },
)

const progressMutation = useMutation({
  mutationFn: () =>
    systemsApi.updateSystemProgress(props.systemId, {
      status: status.value,
      notes: notes.value,
    }),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['systems', props.systemId] })
    queryClient.invalidateQueries({ queryKey: ['projects'] })
  },
})

const promptMutation = useMutation({
  mutationFn: () => systemsApi.generatePrompt(props.systemId, implementationPath.value),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['systems', props.systemId, 'prompts'] })
  },
})

const deferMutation = useMutation({
  mutationFn: () => systemsApi.deferSystem(props.systemId),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['systems', props.systemId] })
    queryClient.invalidateQueries({ queryKey: ['projects'] })
  },
})

const latestPrompt = computed(() => promptMutation.data.value?.content ?? promptsQuery.data.value?.[0]?.content)

const learningSections = computed(() => {
  const system = systemQuery.data.value
  if (!system) return []
  return [
    { key: 'what', title: t('systems.panel.what'), content: system.what },
    { key: 'why', title: t('systems.panel.why'), content: system.why },
    { key: 'when', title: t('systems.panel.when'), content: system.when },
    { key: 'connections', title: t('systems.panel.connections'), content: system.connections },
    { key: 'implementation', title: t('systems.panel.implementation'), content: system.implementation },
  ]
})

const progressOptions = computed(() => [
  { value: 'not_started', label: t('graph.progress.not_started') },
  { value: 'in_progress', label: t('graph.progress.in_progress') },
  { value: 'completed', label: t('graph.progress.completed') },
  { value: 'deferred', label: t('graph.progress.deferred') },
])

const pathOptions = computed(() => [
  { value: 'mvp' as const, label: t('systems.panel.pathMvp') },
  { value: 'production' as const, label: t('systems.panel.pathProduction') },
])

const categoryIcon = computed(
  () => categoryIcons[systemQuery.data.value?.category ?? ''] ?? 'hub',
)

function onStatusChange(value: string): void {
  status.value = value as typeof status.value
  progressMutation.mutate()
}

async function copyForEditor(): Promise<void> {
  const system = systemQuery.data.value
  const prompt = latestPrompt.value
  if (!system || !prompt) return
  await navigator.clipboard.writeText(systemsApi.buildEditorContext(system, prompt))
  copiedEditor.value = true
  setTimeout(() => {
    copiedEditor.value = false
  }, 2000)
}

function openInCursor(): void {
  const system = systemQuery.data.value
  const prompt = latestPrompt.value
  if (!system || !prompt) return
  const text = systemsApi.buildEditorContext(system, prompt)
  window.open(`cursor://anysphere.cursor-deeplink/prompt?text=${encodeURIComponent(text)}`, '_blank')
  copiedCursor.value = true
  setTimeout(() => {
    copiedCursor.value = false
  }, 2000)
}

const fieldClasses = 'field-control mt-2 w-full px-3 py-2 text-sm'
</script>

<template>
  <aside
    class="absolute inset-y-0 right-0 z-10 flex h-full w-[min(26rem,100%)] flex-col border-l border-outline-variant bg-surface-container shadow-elevated"
    role="complementary"
    :aria-label="systemQuery.data.value?.name"
  >
    <header class="flex shrink-0 items-start justify-between gap-3 border-b border-outline-variant p-4">
      <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2">
          <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
            <BaseIcon :name="categoryIcon" :size="18" />
          </span>
          <h2 class="text-content-heading m-0 truncate">
            {{ systemQuery.data.value?.name ?? t('common.loading') }}
          </h2>
        </div>
        <BaseBadge v-if="systemQuery.data.value" variant="primary">{{ systemQuery.data.value.category }}</BaseBadge>
      </div>
      <button
        type="button"
        class="flex size-8 shrink-0 items-center justify-center rounded-md text-on-surface-variant transition hover:bg-surface-container-high hover:text-on-surface"
        :aria-label="t('common.cancel')"
        @click="emit('close')"
      >
        <BaseIcon name="close" :size="20" />
      </button>
    </header>

    <div v-if="systemQuery.isLoading.value" class="overflow-auto p-4">
      <BaseSkeleton :lines="8" />
    </div>
    <ErrorState
      v-else-if="systemQuery.isError.value"
      :title="t('common.retry')"
      @retry="systemQuery.refetch()"
    />
    <div v-else-if="systemQuery.data.value" class="flex flex-1 flex-col gap-5 overflow-auto p-4">
      <ContentAccordion :sections="learningSections" default-open="what" />

      <section v-if="systemQuery.data.value.dependencies.length">
        <h3 class="text-section-title mb-2">{{ t('systems.panel.dependencies') }}</h3>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="dep in systemQuery.data.value.dependencies"
            :key="dep.id"
            type="button"
            class="rounded-full border border-outline-variant bg-surface-container-high px-3 py-1.5 text-sm text-primary transition hover:border-primary"
            @click="emit('selectSystem', dep.id)"
          >
            {{ dep.name }}
          </button>
        </div>
      </section>

      <section>
        <h3 class="text-section-title mb-2">{{ t('systems.panel.progress') }}</h3>
        <ProgressSegment
          :model-value="status"
          :options="progressOptions"
          :ariaLabel="t('systems.panel.progress')"
          @update:model-value="onStatusChange"
        />
        <label class="mt-3 block text-sm font-medium text-on-surface" for="panel-notes">{{ t('systems.panel.notes') }}</label>
        <textarea
          id="panel-notes"
          v-model="notes"
          :class="fieldClasses"
          rows="3"
          @blur="progressMutation.mutate()"
        />
        <BaseButton
          variant="secondary"
          size="sm"
          class="mt-3"
          :loading="deferMutation.isPending.value"
          @click="deferMutation.mutate()"
        >
          {{ t('systems.panel.defer') }}
        </BaseButton>
      </section>

      <section class="flex flex-col gap-3">
        <h3 class="text-section-title m-0">{{ t('systems.panel.prompts') }}</h3>
        <div class="flex flex-wrap gap-2">
          <BaseChip
            v-for="option in pathOptions"
            :key="option.value"
            :active="implementationPath === option.value"
            @click="implementationPath = option.value"
          >
            {{ option.label }}
          </BaseChip>
        </div>
        <BaseButton variant="primary" size="sm" :loading="promptMutation.isPending.value" @click="promptMutation.mutate()">
          <BaseIcon name="auto_awesome" :size="16" />
          {{ t('systems.panel.generatePrompt') }}
        </BaseButton>
        <PromptBlock v-if="latestPrompt" :content="latestPrompt" />
        <BaseButton v-if="latestPrompt" variant="secondary" size="sm" @click="copyForEditor">
          <BaseIcon :name="copiedEditor ? 'check' : 'terminal'" :size="16" />
          {{ copiedEditor ? t('common.copied') : t('systems.panel.copyForEditor') }}
        </BaseButton>
        <BaseButton v-if="latestPrompt" variant="secondary" size="sm" @click="openInCursor">
          <BaseIcon :name="copiedCursor ? 'check' : 'open_in_new'" :size="16" />
          {{ copiedCursor ? t('common.copied') : t('systems.panel.openInCursor') }}
        </BaseButton>
      </section>

      <section class="flex flex-col gap-3">
        <h3 class="text-section-title m-0">{{ t('systems.panel.comments') }}</h3>
        <ul v-if="commentsQuery.data.value?.length" class="m-0 flex list-none flex-col gap-2 p-0">
          <li
            v-for="comment in commentsQuery.data.value"
            :key="comment.id"
            class="rounded-lg border border-outline-variant bg-surface-container-high px-3 py-2 text-sm"
          >
            <p class="m-0 font-medium text-on-surface">{{ comment.author.name }}</p>
            <p class="m-0 mt-1 text-on-surface-variant">{{ comment.body }}</p>
          </li>
        </ul>
        <textarea v-model="commentBody" :class="fieldClasses" rows="2" :placeholder="t('systems.panel.commentPlaceholder')" />
        <BaseButton variant="secondary" size="sm" :loading="commentMutation.isPending.value" @click="commentMutation.mutate()">
          {{ t('systems.panel.addComment') }}
        </BaseButton>
      </section>
    </div>
  </aside>
</template>
