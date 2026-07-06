import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { onboardingApi } from '@/features/onboarding'

export function useStackLabels() {
  const stacksQuery = useQuery({
    queryKey: ['stacks'],
    queryFn: onboardingApi.fetchStacks,
    staleTime: 1000 * 60 * 60,
  })

  const labelMap = computed(() => {
    const map = new Map<string, string>()
    const catalog = stacksQuery.data.value
    if (catalog) {
      for (const option of [
        ...catalog.frontend,
        ...catalog.backend,
        ...catalog.database,
        ...catalog.optionalFeatures,
      ]) {
        map.set(option.value, option.label)
      }
    }
    return map
  })

  function label(value: string): string {
    return labelMap.value.get(value) ?? value
  }

  return { label, isLoading: stacksQuery.isLoading }
}
