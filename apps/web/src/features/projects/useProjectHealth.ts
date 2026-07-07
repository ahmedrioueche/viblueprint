import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'

export function useProjectHealth(projectId: MaybeRefOrGetter<number>, options?: { enabled?: MaybeRefOrGetter<boolean> }) {
  const id = computed(() => toValue(projectId))
  const enabled = computed(() => {
    const base = id.value > 0
    if (options?.enabled === undefined) return base
    return base && toValue(options.enabled)
  })

  const healthQuery = useQuery({
    queryKey: computed(() => ['projects', id.value, 'health']),
    queryFn: () => projectsApi.fetchProjectHealth(id.value),
    enabled,
  })

  return {
    healthQuery,
    health: computed(() => healthQuery.data.value),
    score: computed(() => healthQuery.data.value?.score ?? null),
    grade: computed(() => healthQuery.data.value?.grade ?? null),
    issues: computed(() => healthQuery.data.value?.issues ?? []),
  }
}
