import { computed, type MaybeRefOrGetter, toValue } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import type { GraphNode } from '@/shared/types/graph'

export function useProjectGraph(
  projectId: MaybeRefOrGetter<number>,
  options?: { enabled?: MaybeRefOrGetter<boolean> },
) {
  const id = computed(() => toValue(projectId))

  const graphQuery = useQuery({
    queryKey: computed(() => ['projects', id.value, 'graph', '', '']),
    queryFn: () => projectsApi.fetchProjectGraph(id.value),
    enabled: computed(() => {
      const baseEnabled = id.value > 0
      const extraEnabled = options?.enabled !== undefined ? toValue(options.enabled) : true
      return baseEnabled && extraEnabled
    }),
    staleTime: 1000 * 60,
  })

  const graphReady = computed(() => {
    const status = graphQuery.data.value?.status
    return !!status && status !== 'generating' && status !== 'failed'
  })

  const nodes = computed(() => graphQuery.data.value?.nodes ?? [])
  const totalSystems = computed(() => nodes.value.length)
  const completedSystems = computed(() => nodes.value.filter((n) => n.progress.status === 'completed').length)
  const inProgressSystems = computed(() => nodes.value.filter((n) => n.progress.status === 'in_progress').length)

  const nextSystem = computed((): GraphNode | null => {
    const inProgress = nodes.value.find((n) => n.progress.status === 'in_progress')
    if (inProgress) return inProgress
    return nodes.value.find((n) => n.progress.status === 'not_started') ?? null
  })

  const allComplete = computed(
    () => totalSystems.value > 0 && completedSystems.value === totalSystems.value,
  )

  return {
    graphQuery,
    graphReady,
    nodes,
    totalSystems,
    completedSystems,
    inProgressSystems,
    nextSystem,
    allComplete,
  }
}
