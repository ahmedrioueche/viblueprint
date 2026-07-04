<script setup lang="ts">
import { computed, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()

const blueprintId = computed(() => Number(route.query.blueprintId))
const projectId = computed(() => Number(route.query.projectId))

const statusQuery = useQuery({
  queryKey: computed(() => ['blueprints', blueprintId.value, 'status']),
  queryFn: () => projectsApi.fetchBlueprintStatus(blueprintId.value),
  enabled: computed(() => Number.isFinite(blueprintId.value) && blueprintId.value > 0),
  refetchInterval: (query) => {
    const status = query.state.data?.status
    return status === 'pending' || status === 'processing' ? 2000 : false
  },
})

const status = computed(() => statusQuery.data.value?.status)

const stop = watch(
  status,
  (value) => {
    if (value === 'completed' && projectId.value) {
      router.replace({ name: 'project-graph', params: { id: projectId.value } })
    }
  },
  { immediate: true },
)
onUnmounted(() => stop())
</script>

<template>
  <div class="mx-auto max-w-lg text-center">
    <BaseSkeleton v-if="statusQuery.isLoading.value" :lines="4" />
    <template v-else-if="status === 'failed'">
      <ErrorState
        :title="t('graph.failed.title')"
        :message="statusQuery.data.value?.statusMessage ?? undefined"
        @retry="statusQuery.refetch()"
      />
    </template>
    <template v-else>
      <h1 class="text-2xl font-bold text-on-surface">{{ t('onboarding.generating.title') }}</h1>
      <p class="mt-2 text-on-surface-variant">{{ t('onboarding.generating.subtitle') }}</p>
      <div class="mx-auto mt-6 size-12 animate-pulse-dot rounded-full bg-primary" aria-hidden="true" />
    </template>
  </div>
</template>
