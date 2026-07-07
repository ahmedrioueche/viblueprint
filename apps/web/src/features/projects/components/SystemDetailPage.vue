<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { systemsApi } from '@/features/systems'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSelect from '@/shared/components/base/BaseSelect.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const queryClient = useQueryClient()

const projectId = computed(() => Number(route.params.id))
const systemId = computed(() => Number(route.params.systemId))

const copied = ref(false)
const notes = ref('')
const status = ref<'not_started' | 'in_progress' | 'completed' | 'deferred'>('not_started')

const systemQuery = useQuery({
  queryKey: computed(() => ['systems', systemId.value]),
  queryFn: () => systemsApi.fetchSystem(systemId.value),
  enabled: computed(() => systemId.value > 0),
})

const promptsQuery = useQuery({
  queryKey: computed(() => ['systems', systemId.value, 'prompts']),
  queryFn: () => systemsApi.fetchPrompts(systemId.value),
  enabled: computed(() => systemId.value > 0),
})

watch(
  () => systemQuery.data.value,
  (system) => {
    if (!system) return
    notes.value = system.progress.notes ?? ''
    status.value = system.progress.status
  },
  { immediate: true },
)

const progressMutation = useMutation({
  mutationFn: () => systemsApi.updateSystemProgress(systemId.value, { status: status.value, notes: notes.value }),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['systems', systemId.value] })
    queryClient.invalidateQueries({ queryKey: ['projects', projectId.value, 'graph'] })
  },
})

const promptMutation = useMutation({
  mutationFn: () => systemsApi.generatePrompt(systemId.value),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['systems', systemId.value, 'prompts'] }),
})

const latestPrompt = computed(() => promptMutation.data.value?.content ?? promptsQuery.data.value?.[0]?.content)

const sections = computed(() => {
  const s = systemQuery.data.value
  if (!s) return []
  return [
    { key: 'what', text: s.what },
    { key: 'why', text: s.why },
    { key: 'when', text: s.when },
    { key: 'connections', text: s.connections },
    { key: 'implementation', text: s.implementation },
  ]
})

async function copyPrompt(): Promise<void> {
  if (!latestPrompt.value) return
  await navigator.clipboard.writeText(latestPrompt.value)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

function openRelated(id: number): void {
  router.push({ name: 'project-system-detail', params: { id: projectId.value, systemId: id } })
}

const progressOptions = computed(() => [
  { value: 'not_started', label: t('graph.progress.not_started') },
  { value: 'in_progress', label: t('graph.progress.in_progress') },
  { value: 'completed', label: t('graph.progress.completed') },
])

const fieldClasses = 'field-control w-full px-3 py-2 text-sm'
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <button
      type="button"
      class="mb-4 flex w-fit items-center gap-2 text-sm font-medium text-on-surface-variant transition hover:text-on-surface"
      @click="router.push({ name: 'project-systems', params: { id: projectId } })"
    >
      <BaseIcon name="arrow_back" :size="16" />
      {{ t('project.systemDetail.back') }}
    </button>

    <BaseSkeleton v-if="systemQuery.isLoading.value" variant="page" />
    <ErrorState v-else-if="systemQuery.isError.value" :title="t('common.retry')" @retry="systemQuery.refetch()" />

    <template v-else-if="systemQuery.data.value">
      <PageHeader :title="systemQuery.data.value.name">
        <template #actions>
          <StatusBadge :status="status" :label="t(`graph.progress.${status}`)" />
        </template>
      </PageHeader>
      <BaseBadge variant="primary" class="mb-6 w-fit">{{ systemQuery.data.value.category }}</BaseBadge>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
          <SectionCard v-for="section in sections" :key="section.key" :title="t(`systems.panel.${section.key}`)">
            <p class="m-0 whitespace-pre-line text-sm leading-relaxed text-on-surface">{{ section.text }}</p>
          </SectionCard>

          <SectionCard
            v-if="systemQuery.data.value.dependencies.length || systemQuery.data.value.relatedSystems.length"
            :title="t('systems.panel.dependencies')"
          >
            <div class="flex flex-wrap gap-2">
              <button
                v-for="dep in [...systemQuery.data.value.dependencies, ...systemQuery.data.value.relatedSystems]"
                :key="dep.id"
                type="button"
                class="rounded-full border border-outline-variant bg-surface-container-high px-3 py-1.5 text-sm text-on-surface transition hover:border-primary hover:text-primary"
                @click="openRelated(dep.id)"
              >
                {{ dep.name }}
              </button>
            </div>
          </SectionCard>
        </div>

        <div class="flex flex-col gap-6">
          <SectionCard :title="t('systems.panel.progress')">
            <div class="flex flex-col gap-3">
              <BaseSelect
                id="system-progress"
                v-model="status"
                :aria-label="t('systems.panel.progress')"
                :options="progressOptions"
              />
              <textarea
                v-model="notes"
                :class="fieldClasses"
                rows="4"
                :placeholder="t('systems.panel.notes')"
              />
              <BaseButton
                variant="primary"
                size="sm"
                :loading="progressMutation.isPending.value"
                @click="progressMutation.mutate()"
              >
                {{ progressMutation.isSuccess.value ? t('project.systemDetail.saved') : t('project.systemDetail.save') }}
              </BaseButton>
            </div>
          </SectionCard>

          <SectionCard :title="t('systems.panel.prompts')">
            <div class="flex flex-col gap-3">
              <BaseButton
                variant="secondary"
                size="sm"
                :loading="promptMutation.isPending.value"
                @click="promptMutation.mutate()"
              >
                <BaseIcon name="auto_awesome" :size="16" />
                {{ t('systems.panel.generatePrompt') }}
              </BaseButton>
              <pre
                v-if="latestPrompt"
                class="max-h-80 w-full overflow-auto whitespace-pre-wrap rounded-lg bg-surface-container-high p-3 font-mono text-xs text-on-surface"
              >{{ latestPrompt }}</pre>
              <BaseButton v-if="latestPrompt" variant="secondary" size="sm" @click="copyPrompt">
                {{ copied ? t('common.copied') : t('common.copy') }}
              </BaseButton>
            </div>
          </SectionCard>
        </div>
      </div>
    </template>
  </div>
</template>
