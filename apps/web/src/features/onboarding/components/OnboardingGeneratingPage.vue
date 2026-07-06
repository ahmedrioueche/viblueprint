<script setup lang="ts">
import { computed, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import BlueprintGeneratingView from '@/shared/components/composite/BlueprintGeneratingView.vue'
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

const steps = computed(() => [
  t('onboarding.generating.steps.analyzing'),
  t('onboarding.generating.steps.mapping'),
  t('onboarding.generating.steps.drawing'),
])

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
  <div class="relative mx-auto min-h-[24rem] max-w-lg">
    <BaseSkeleton v-if="statusQuery.isLoading.value" variant="page" />
    <ErrorState
      v-else-if="status === 'failed'"
      :title="t('graph.failed.title')"
      :message="statusQuery.data.value?.statusMessage ?? undefined"
      @retry="statusQuery.refetch()"
    />
    <BlueprintGeneratingView
      v-else
      :title="t('onboarding.generating.title')"
      :subtitle="t('onboarding.generating.subtitle')"
      :steps="steps"
      :overlay="false"
    />
  </div>
</template>
