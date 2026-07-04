<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { systemsApi } from '@/features/systems'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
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
const copied = ref(false)
const notes = ref('')
const status = ref<'not_started' | 'in_progress' | 'completed'>('not_started')

const systemQuery = useQuery({
  queryKey: computed(() => ['systems', props.systemId]),
  queryFn: () => systemsApi.fetchSystem(props.systemId),
})

const promptsQuery = useQuery({
  queryKey: computed(() => ['systems', props.systemId, 'prompts']),
  queryFn: () => systemsApi.fetchPrompts(props.systemId),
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
  mutationFn: () => systemsApi.generatePrompt(props.systemId),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['systems', props.systemId, 'prompts'] })
  },
})

const latestPrompt = computed(() => promptMutation.data.value?.content ?? promptsQuery.data.value?.[0]?.content)

async function copyPrompt(): Promise<void> {
  if (!latestPrompt.value) return
  await navigator.clipboard.writeText(latestPrompt.value)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

const fieldClasses =
  'mt-2 w-full rounded-md border border-outline-variant bg-surface-container-high px-3 py-2 text-on-surface'
const headingClasses = 'mb-2 text-sm uppercase tracking-wide text-on-surface-variant'
</script>

<template>
  <aside
    class="absolute inset-y-0 right-0 z-10 h-full w-[min(24rem,100%)] overflow-auto border-l border-outline-variant bg-surface-container shadow-elevated"
    role="complementary"
    :aria-label="systemQuery.data.value?.name"
  >
    <header class="flex items-start justify-between gap-3 border-b border-outline-variant p-4">
      <div>
        <h2 class="mb-2 text-lg font-semibold text-on-surface">
          {{ systemQuery.data.value?.name ?? t('common.loading') }}
        </h2>
        <BaseBadge v-if="systemQuery.data.value" variant="primary">{{ systemQuery.data.value.category }}</BaseBadge>
      </div>
      <button
        type="button"
        class="cursor-pointer border-none bg-transparent text-2xl leading-none text-on-surface-variant hover:text-on-surface"
        :aria-label="t('common.cancel')"
        @click="emit('close')"
      >
        ×
      </button>
    </header>

    <BaseSkeleton v-if="systemQuery.isLoading.value" />
    <ErrorState
      v-else-if="systemQuery.isError.value"
      :title="t('common.retry')"
      @retry="systemQuery.refetch()"
    />
    <div v-else-if="systemQuery.data.value" class="flex flex-col gap-5 p-4">
      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.what') }}</h3>
        <p class="m-0 text-sm leading-relaxed text-on-surface">{{ systemQuery.data.value.what }}</p>
      </section>
      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.why') }}</h3>
        <p class="m-0 text-sm leading-relaxed text-on-surface">{{ systemQuery.data.value.why }}</p>
      </section>
      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.when') }}</h3>
        <p class="m-0 text-sm leading-relaxed text-on-surface">{{ systemQuery.data.value.when }}</p>
      </section>
      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.connections') }}</h3>
        <p class="m-0 text-sm leading-relaxed text-on-surface">{{ systemQuery.data.value.connections }}</p>
      </section>
      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.implementation') }}</h3>
        <p class="m-0 text-sm leading-relaxed text-on-surface">{{ systemQuery.data.value.implementation }}</p>
      </section>

      <section v-if="systemQuery.data.value.dependencies.length">
        <h3 :class="headingClasses">{{ t('systems.panel.dependencies') }}</h3>
        <ul class="m-0 flex list-none flex-col gap-1 p-0">
          <li v-for="dep in systemQuery.data.value.dependencies" :key="dep.id">
            <button
              type="button"
              class="cursor-pointer border-none bg-transparent p-0 text-primary hover:underline"
              @click="emit('selectSystem', dep.id)"
            >
              {{ dep.name }}
            </button>
          </li>
        </ul>
      </section>

      <section>
        <h3 :class="headingClasses">{{ t('systems.panel.progress') }}</h3>
        <select v-model="status" :class="fieldClasses" @change="progressMutation.mutate()">
          <option value="not_started">{{ t('graph.progress.not_started') }}</option>
          <option value="in_progress">{{ t('graph.progress.in_progress') }}</option>
          <option value="completed">{{ t('graph.progress.completed') }}</option>
        </select>
        <label class="mt-3 block text-[0.8125rem] text-on-surface" for="notes">{{ t('systems.panel.notes') }}</label>
        <textarea
          id="notes"
          v-model="notes"
          :class="fieldClasses"
          rows="3"
          @blur="progressMutation.mutate()"
        />
      </section>

      <section class="flex flex-col items-start gap-3">
        <h3 :class="headingClasses">{{ t('systems.panel.prompts') }}</h3>
        <BaseButton variant="primary" size="sm" :loading="promptMutation.isPending.value" @click="promptMutation.mutate()">
          {{ t('systems.panel.generatePrompt') }}
        </BaseButton>
        <pre
          v-if="latestPrompt"
          class="w-full overflow-auto whitespace-pre-wrap rounded-md bg-surface-container-high p-3 text-[0.8125rem] text-on-surface"
        >{{ latestPrompt }}</pre>
        <BaseButton v-if="latestPrompt" variant="secondary" size="sm" @click="copyPrompt">
          {{ copied ? t('common.copied') : t('common.copy') }}
        </BaseButton>
      </section>
    </div>
  </aside>
</template>
