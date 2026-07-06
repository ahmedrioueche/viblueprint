import { computed, inject, ref, watch, type InjectionKey } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { activeProjectKey } from '@/features/projects/context'

export function createProjectSettingsForm() {
  const project = inject(activeProjectKey)
  const queryClient = useQueryClient()
  const projectId = computed(() => project?.value?.id ?? 0)

  const name = ref('')
  const description = ref('')
  const frontendStack = ref('')
  const backendStack = ref('')
  const databaseStack = ref('')
  const optionalFeatures = ref<string[]>([])

  watch(
    () => project?.value,
    (value) => {
      if (!value) return
      name.value = value.name
      description.value = value.description
      frontendStack.value = value.frontendStack
      backendStack.value = value.backendStack
      databaseStack.value = value.databaseStack
      optionalFeatures.value = [...value.optionalFeatures]
    },
    { immediate: true },
  )

  const updateMutation = useMutation({
    mutationFn: () =>
      projectsApi.updateProject(projectId.value, {
        name: name.value,
        description: description.value,
        frontendStack: frontendStack.value,
        backendStack: backendStack.value,
        databaseStack: databaseStack.value,
        optionalFeatures: optionalFeatures.value,
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['projects', projectId.value, 'detail'] })
      queryClient.invalidateQueries({ queryKey: ['projects'] })
    },
  })

  function toggleFeature(value: string): void {
    optionalFeatures.value = optionalFeatures.value.includes(value)
      ? optionalFeatures.value.filter((item) => item !== value)
      : [...optionalFeatures.value, value]
  }

  function save(): void {
    updateMutation.mutate()
  }

  return {
    project,
    projectId,
    name,
    description,
    frontendStack,
    backendStack,
    databaseStack,
    optionalFeatures,
    toggleFeature,
    save,
    isSaving: computed(() => updateMutation.isPending.value),
    isSaved: computed(() => updateMutation.isSuccess.value),
  }
}

export type ProjectSettingsForm = ReturnType<typeof createProjectSettingsForm>

export const projectSettingsFormKey: InjectionKey<ProjectSettingsForm> = Symbol('projectSettingsForm')

export function useProjectSettingsForm(): ProjectSettingsForm {
  const form = inject(projectSettingsFormKey)
  if (!form) {
    throw new Error('useProjectSettingsForm must be used within ProjectSettingsLayout')
  }
  return form
}
