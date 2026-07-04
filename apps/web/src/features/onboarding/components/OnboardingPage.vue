<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { onboardingApi } from '@/features/onboarding'
import StepIndicator from '@/features/onboarding/components/StepIndicator.vue'
import BaseInput from '@/shared/components/base/BaseInput.vue'
import BaseTextarea from '@/shared/components/base/BaseTextarea.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseChip from '@/shared/components/base/BaseChip.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import type { OnboardingStep } from '@/shared/types/onboarding'
import { ApiError } from '@/shared/types/api'

const router = useRouter()
const { t } = useI18n()
const queryClient = useQueryClient()
const modalStore = useModalStore()

const name = ref('')
const description = ref('')
const frontendStack = ref('')
const backendStack = ref('')
const databaseStack = ref('')
const optionalFeatures = ref<string[]>([])
const error = ref('')

const onboardingQuery = useQuery({
  queryKey: ['onboarding'],
  queryFn: onboardingApi.fetchOnboarding,
})

const stacksQuery = useQuery({
  queryKey: ['stacks'],
  queryFn: onboardingApi.fetchStacks,
})

watch(
  () => onboardingQuery.data.value,
  (state) => {
    if (!state?.draftProject) return
    name.value = state.draftProject.name ?? ''
    description.value = state.draftProject.description ?? ''
    frontendStack.value = state.draftProject.frontendStack ?? ''
    backendStack.value = state.draftProject.backendStack ?? ''
    databaseStack.value = state.draftProject.databaseStack ?? ''
    optionalFeatures.value = state.draftProject.optionalFeatures ?? []
  },
  { immediate: true },
)

const currentStep = computed<OnboardingStep>(
  () => onboardingQuery.data.value?.currentStep ?? 'basics',
)

const saveStepMutation = useMutation({
  mutationFn: (payload: { step: OnboardingStep; data: Record<string, unknown> }) =>
    onboardingApi.saveOnboardingStep(payload.step, payload.data),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['onboarding'] }),
})

const completeMutation = useMutation({
  mutationFn: onboardingApi.completeOnboarding,
  onSuccess: (result) => {
    router.push({
      name: 'onboarding-generating',
      query: {
        blueprintId: String(result.blueprint.id),
        projectId: String(result.project.id),
      },
    })
  },
})

async function saveAndAdvance(step: OnboardingStep, data: Record<string, unknown>): Promise<void> {
  error.value = ''
  try {
    await saveStepMutation.mutateAsync({ step, data })
  } catch (err) {
    error.value = err instanceof ApiError ? err.message : t('common.retry')
  }
}

function toggleFeature(value: string): void {
  if (optionalFeatures.value.includes(value)) {
    optionalFeatures.value = optionalFeatures.value.filter((item) => item !== value)
  } else {
    optionalFeatures.value = [...optionalFeatures.value, value]
  }
}

function openResetModal(): void {
  modalStore.open('resetOnboarding', {
    onConfirm: async () => {
      await onboardingApi.resetOnboarding()
      await queryClient.invalidateQueries({ queryKey: ['onboarding'] })
    },
  })
}
</script>

<template>
  <div class="mx-auto max-w-2xl">
    <div class="mb-4 flex items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-on-surface">{{ t('onboarding.title') }}</h1>
        <p class="text-on-surface-variant">{{ t('onboarding.subtitle') }}</p>
      </div>
      <BaseButton variant="secondary" size="sm" @click="openResetModal">
        {{ t('onboarding.reset.action') }}
      </BaseButton>
    </div>

    <BaseSkeleton v-if="onboardingQuery.isLoading.value || stacksQuery.isLoading.value" />
    <ErrorState
      v-else-if="onboardingQuery.isError.value"
      :title="t('common.retry')"
      @retry="onboardingQuery.refetch()"
    />
    <template v-else>
      <StepIndicator
        :current="currentStep"
        :completed="onboardingQuery.data.value?.completedSteps ?? []"
      />

      <section v-if="currentStep === 'basics'" class="flex flex-col gap-4">
        <BaseInput id="project-name" v-model="name" :label="t('onboarding.basics.name')" required />
        <BaseTextarea
          id="project-description"
          v-model="description"
          :label="t('onboarding.basics.description')"
          required
        />
        <BaseButton
          variant="primary"
          :loading="saveStepMutation.isPending.value"
          @click="saveAndAdvance('basics', { name, description })"
        >
          {{ t('common.continue') }}
        </BaseButton>
      </section>

      <section v-else-if="currentStep === 'stacks'" class="flex flex-col gap-4">
        <label class="text-sm font-medium text-on-surface">{{ t('onboarding.stacks.frontend') }}</label>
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
        <label class="text-sm font-medium text-on-surface">{{ t('onboarding.stacks.backend') }}</label>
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
        <label class="text-sm font-medium text-on-surface">{{ t('onboarding.stacks.database') }}</label>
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
        <BaseButton
          variant="primary"
          :loading="saveStepMutation.isPending.value"
          @click="saveAndAdvance('stacks', { frontendStack, backendStack, databaseStack })"
        >
          {{ t('common.continue') }}
        </BaseButton>
      </section>

      <section v-else-if="currentStep === 'features'" class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-on-surface">{{ t('onboarding.features.title') }}</h2>
        <p class="text-on-surface-variant">{{ t('onboarding.features.subtitle') }}</p>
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
        <BaseButton
          variant="primary"
          :loading="saveStepMutation.isPending.value"
          @click="saveAndAdvance('features', { optionalFeatures })"
        >
          {{ t('common.continue') }}
        </BaseButton>
      </section>

      <section v-else class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-on-surface">{{ t('onboarding.review.title') }}</h2>
        <p class="text-on-surface-variant">{{ t('onboarding.review.subtitle') }}</p>
        <dl class="grid grid-cols-[8rem_1fr] gap-x-4 gap-y-2">
          <dt class="text-on-surface-variant">{{ t('onboarding.basics.name') }}</dt>
          <dd class="m-0 text-on-surface">{{ name }}</dd>
          <dt class="text-on-surface-variant">{{ t('onboarding.basics.description') }}</dt>
          <dd class="m-0 text-on-surface">{{ description }}</dd>
          <dt class="text-on-surface-variant">{{ t('onboarding.stacks.frontend') }}</dt>
          <dd class="m-0 text-on-surface">{{ frontendStack }}</dd>
          <dt class="text-on-surface-variant">{{ t('onboarding.stacks.backend') }}</dt>
          <dd class="m-0 text-on-surface">{{ backendStack }}</dd>
          <dt class="text-on-surface-variant">{{ t('onboarding.stacks.database') }}</dt>
          <dd class="m-0 text-on-surface">{{ databaseStack }}</dd>
        </dl>
        <BaseButton variant="primary" size="lg" :loading="completeMutation.isPending.value" @click="completeMutation.mutate()">
          {{ t('onboarding.review.generate') }}
        </BaseButton>
      </section>

      <p v-if="error" class="mt-4 text-error" role="alert">{{ error }}</p>
    </template>
  </div>
</template>
