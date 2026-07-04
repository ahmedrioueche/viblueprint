<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { onboardingApi } from '@/features/onboarding'
import BaseInput from '@/shared/components/base/BaseInput.vue'
import BaseTextarea from '@/shared/components/base/BaseTextarea.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseChip from '@/shared/components/base/BaseChip.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'

const router = useRouter()
const { t } = useI18n()

const name = ref('')
const description = ref('')
const frontendStack = ref('vue')
const backendStack = ref('laravel')
const databaseStack = ref('postgresql')
const optionalFeatures = ref<string[]>([])

const stacksQuery = useQuery({
  queryKey: ['stacks'],
  queryFn: onboardingApi.fetchStacks,
})

const createMutation = useMutation({
  mutationFn: async () => {
    const project = await projectsApi.createProject({
      name: name.value,
      description: description.value,
      frontendStack: frontendStack.value,
      backendStack: backendStack.value,
      databaseStack: databaseStack.value,
      optionalFeatures: optionalFeatures.value,
    })
    const blueprint = await projectsApi.requestBlueprint(project.id)
    return { project, blueprint }
  },
  onSuccess: ({ project, blueprint }) => {
    router.push({
      name: 'onboarding-generating',
      query: {
        projectId: String(project.id),
        blueprintId: String(blueprint.id),
      },
    })
  },
})

function toggleFeature(value: string): void {
  optionalFeatures.value = optionalFeatures.value.includes(value)
    ? optionalFeatures.value.filter((item) => item !== value)
    : [...optionalFeatures.value, value]
}
</script>

<template>
  <div class="mx-auto max-w-xl">
    <h1 class="mb-6 text-2xl font-bold text-on-surface">{{ t('projects.createForm.title') }}</h1>
    <BaseSkeleton v-if="stacksQuery.isLoading.value" />
    <form v-else class="flex flex-col gap-4" @submit.prevent="createMutation.mutate()">
      <BaseInput id="name" v-model="name" :label="t('onboarding.basics.name')" required />
      <BaseTextarea id="description" v-model="description" :label="t('onboarding.basics.description')" required />
      <div>
        <label class="mb-2 block text-sm font-medium text-on-surface">{{ t('onboarding.stacks.frontend') }}</label>
        <div class="flex flex-wrap gap-2">
          <BaseChip
            v-for="option in stacksQuery.data.value?.frontend ?? []"
            :key="option.value"
            :active="frontendStack === option.value"
            @click="frontendStack = option.value"
          >
            {{ option.label }}
          </BaseChip>
        </div>
      </div>
      <div>
        <label class="mb-2 block text-sm font-medium text-on-surface">{{ t('onboarding.stacks.backend') }}</label>
        <div class="flex flex-wrap gap-2">
          <BaseChip
            v-for="option in stacksQuery.data.value?.backend ?? []"
            :key="option.value"
            :active="backendStack === option.value"
            @click="backendStack = option.value"
          >
            {{ option.label }}
          </BaseChip>
        </div>
      </div>
      <div>
        <label class="mb-2 block text-sm font-medium text-on-surface">{{ t('onboarding.stacks.database') }}</label>
        <div class="flex flex-wrap gap-2">
          <BaseChip
            v-for="option in stacksQuery.data.value?.database ?? []"
            :key="option.value"
            :active="databaseStack === option.value"
            @click="databaseStack = option.value"
          >
            {{ option.label }}
          </BaseChip>
        </div>
      </div>
      <div>
        <label class="mb-2 block text-sm font-medium text-on-surface">{{ t('onboarding.features.title') }}</label>
        <div class="flex flex-wrap gap-2">
          <BaseChip
            v-for="option in stacksQuery.data.value?.optionalFeatures ?? []"
            :key="option.value"
            :active="optionalFeatures.includes(option.value)"
            @click="toggleFeature(option.value)"
          >
            {{ option.label }}
          </BaseChip>
        </div>
      </div>
      <BaseButton type="submit" variant="primary" :loading="createMutation.isPending.value">
        {{ t('projects.createForm.submit') }}
      </BaseButton>
    </form>
  </div>
</template>
