import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'

export function useBuildPlan(
  projectId: MaybeRefOrGetter<number>,
  options?: { enabled?: MaybeRefOrGetter<boolean> },
) {
  const id = computed(() => toValue(projectId))

  const buildPlanQuery = useQuery({
    queryKey: computed(() => ['projects', id.value, 'build-plan']),
    queryFn: () => projectsApi.fetchBuildPlan(id.value),
    enabled: computed(() => {
      const baseEnabled = id.value > 0
      const extraEnabled = options?.enabled !== undefined ? toValue(options.enabled) : true
      return baseEnabled && extraEnabled
    }),
    staleTime: 1000 * 30,
  })

  const nextSystem = computed(() => buildPlanQuery.data.value?.nextSystem ?? null)
  const blockers = computed(() => buildPlanQuery.data.value?.blockers ?? [])
  const allComplete = computed(() => buildPlanQuery.data.value?.allComplete ?? false)
  const orderedSystems = computed(() => buildPlanQuery.data.value?.orderedSystems ?? [])

  return {
    buildPlanQuery,
    nextSystem,
    blockers,
    allComplete,
    orderedSystems,
  }
}
