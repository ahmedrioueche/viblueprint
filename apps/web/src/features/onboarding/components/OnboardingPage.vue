<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { onboardingApi } from '@/features/onboarding'
import StepIndicator from '@/features/onboarding/components/StepIndicator.vue'
import ReviewSummaryCard from '@/features/onboarding/components/ReviewSummaryCard.vue'
import BaseInput from '@/shared/components/base/BaseInput.vue'
import BaseTextarea from '@/shared/components/base/BaseTextarea.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import SelectableCard from '@/shared/components/base/SelectableCard.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import { useModalStore } from '@/shared/stores/useModalStore'
import { useAuthStore } from '@/features/auth'
import { projectsApi } from '@/features/projects'
import TemplateGallery from '@/features/templates/components/TemplateGallery.vue'
import type { OnboardingStep } from '@/shared/types/onboarding'
import { ApiError } from '@/shared/types/api'

const router = useRouter()
const { t } = useI18n()
const queryClient = useQueryClient()
const modalStore = useModalStore()
const auth = useAuthStore()

const steps: OnboardingStep[] = ['basics', 'stacks', 'features', 'review']

const name = ref('')
const description = ref('')
const frontendStack = ref('')
const backendStack = ref('')
const databaseStack = ref('')
const optionalFeatures = ref<string[]>([])
const selectedTemplate = ref('')
const error = ref('')

const stepIndex = ref(0)
let initialized = false

const featureIcons: Record<string, string> = {
  authentication: 'lock',
  payments: 'credit_card',
  file_uploads: 'upload_file',
  notifications: 'notifications',
  search: 'search',
  realtime: 'bolt',
  i18n: 'language',
  admin_panel: 'admin_panel_settings',
}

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
    if (!state) return
    if (state.status === 'completed') {
      auth.setOnboardingStatus('completed')
      router.replace({ name: 'dashboard' })
      return
    }
    if (state.draftProject) {
      name.value = state.draftProject.name ?? ''
      description.value = state.draftProject.description ?? ''
      frontendStack.value = state.draftProject.frontendStack ?? ''
      backendStack.value = state.draftProject.backendStack ?? ''
      databaseStack.value = state.draftProject.databaseStack ?? ''
      optionalFeatures.value = state.draftProject.optionalFeatures ?? []
    }
    if (!initialized) {
      stepIndex.value = Math.max(0, steps.indexOf(state.currentStep))
      initialized = true
    }
  },
  { immediate: true },
)

const currentStep = computed<OnboardingStep>(() => steps[stepIndex.value])
const isLastStep = computed(() => stepIndex.value === steps.length - 1)

const header = computed(() => ({
  title: t(`onboarding.${currentStep.value}.title`),
  subtitle: t(`onboarding.${currentStep.value}.subtitle`),
}))

const canContinue = computed(() => {
  switch (currentStep.value) {
    case 'basics':
      return name.value.trim().length > 0 && description.value.trim().length > 0
    case 'stacks':
      return !!frontendStack.value && !!backendStack.value && !!databaseStack.value
    default:
      return true
  }
})

const featureLabels = computed(() => {
  const map = new Map<string, string>()
  for (const option of stacksQuery.data.value?.optionalFeatures ?? []) {
    map.set(option.value, option.label)
  }
  return map
})

const frontendLabel = computed(
  () => stacksQuery.data.value?.frontend.find((option) => option.value === frontendStack.value)?.label ?? '',
)
const backendLabel = computed(
  () => stacksQuery.data.value?.backend.find((option) => option.value === backendStack.value)?.label ?? '',
)
const databaseLabel = computed(
  () => stacksQuery.data.value?.database.find((option) => option.value === databaseStack.value)?.label ?? '',
)

const featuresSummary = computed(() => {
  if (!optionalFeatures.value.length) return t('onboarding.review.noFeatures')
  return optionalFeatures.value.map((feature) => featureLabels.value.get(feature) ?? feature).join(', ')
})

const saveStepMutation = useMutation({
  mutationFn: (payload: { step: OnboardingStep; data: Record<string, unknown> }) =>
    onboardingApi.saveOnboardingStep(payload.step, payload.data),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['onboarding'] }),
})

const completeMutation = useMutation({
  mutationFn: onboardingApi.completeOnboarding,
  onSuccess: (result) => {
    auth.setOnboardingStatus('completed')
    router.push({
      name: 'onboarding-generating',
      query: {
        blueprintId: String(result.blueprint.id),
        projectId: String(result.project.id),
      },
    })
  },
})

const templateMutation = useMutation({
  mutationFn: (payload: { template: string; name?: string }) => projectsApi.createProjectFromTemplate(payload),
  onSuccess: (result) => {
    auth.setOnboardingStatus('completed')
    router.push({
      name: 'onboarding-generating',
      query: {
        blueprintId: String(result.blueprint.id),
        projectId: String(result.project.id),
      },
    })
  },
})

function stepPayload(step: OnboardingStep): Record<string, unknown> {
  switch (step) {
    case 'basics':
      return { name: name.value, description: description.value }
    case 'stacks':
      return {
        frontendStack: frontendStack.value,
        backendStack: backendStack.value,
        databaseStack: databaseStack.value,
      }
    case 'features':
      return { optionalFeatures: optionalFeatures.value }
    default:
      return {}
  }
}

async function goNext(): Promise<void> {
  error.value = ''

  if (isLastStep.value) {
    completeMutation.mutate()
    return
  }

  try {
    await saveStepMutation.mutateAsync({ step: currentStep.value, data: stepPayload(currentStep.value) })
    stepIndex.value = Math.min(stepIndex.value + 1, steps.length - 1)
  } catch (err) {
    error.value = err instanceof ApiError ? err.message : t('common.retry')
  }
}

function goBack(): void {
  error.value = ''
  stepIndex.value = Math.max(0, stepIndex.value - 1)
}

function toggleFeature(value: string): void {
  optionalFeatures.value = optionalFeatures.value.includes(value)
    ? optionalFeatures.value.filter((item) => item !== value)
    : [...optionalFeatures.value, value]
}

function useTemplate(): void {
  if (!selectedTemplate.value) return
  error.value = ''
  templateMutation.mutate({
    template: selectedTemplate.value,
    name: name.value.trim() || undefined,
  })
}

function openResetModal(): void {
  modalStore.open('resetOnboarding', {
    onConfirm: async () => {
      await onboardingApi.resetOnboarding()
      initialized = false
      await queryClient.invalidateQueries({ queryKey: ['onboarding'] })
    },
  })
}

const isBusy = computed(
  () => saveStepMutation.isPending.value || completeMutation.isPending.value || templateMutation.isPending.value,
)
</script>

<template>
  <div class="mx-auto flex max-w-3xl flex-col gap-8">
    <header class="flex items-start justify-between gap-4">
      <div>
        <p class="text-body m-0 text-sm">{{ t('onboarding.stepOf', { current: stepIndex + 1, total: steps.length }) }}</p>
        <h1 class="text-page-title mt-1">{{ t('onboarding.title') }}</h1>
        <p class="text-body mt-1">{{ t('onboarding.subtitle') }}</p>
      </div>
      <BaseButton variant="secondary" size="sm" @click="openResetModal">
        {{ t('onboarding.reset.action') }}
      </BaseButton>
    </header>

    <BaseSkeleton v-if="onboardingQuery.isLoading.value || stacksQuery.isLoading.value" :lines="6" />
    <ErrorState
      v-else-if="onboardingQuery.isError.value"
      :title="t('common.retry')"
      @retry="onboardingQuery.refetch()"
    />

    <template v-else>
      <StepIndicator :current="currentStep" :completed="onboardingQuery.data.value?.completedSteps ?? []" />

      <section class="rounded-xl border border-outline-variant bg-surface-container-low p-6 sm:p-8">
        <div class="mb-6">
          <h2 class="text-content-heading">{{ header.title }}</h2>
          <p class="text-body mt-1">{{ header.subtitle }}</p>
        </div>

        <Transition name="step" mode="out-in">
          <div :key="currentStep">
            <!-- Basics -->
            <div v-if="currentStep === 'basics'" class="flex flex-col gap-6">
              <div>
                <h3 class="text-section-title mb-1">{{ t('templates.title') }}</h3>
                <p class="text-body m-0 mb-4 text-sm text-on-surface-variant">{{ t('templates.subtitle') }}</p>
                <TemplateGallery :selected-slug="selectedTemplate" @select="selectedTemplate = $event" />
                <BaseButton
                  class="mt-4"
                  variant="secondary"
                  :disabled="!selectedTemplate"
                  :loading="templateMutation.isPending.value"
                  @click="useTemplate"
                >
                  {{ templateMutation.isPending.value ? t('templates.creating') : t('templates.useTemplate') }}
                </BaseButton>
              </div>

              <div class="border-t border-outline-variant pt-6">
                <p class="text-body m-0 mb-4 text-sm font-medium text-on-surface">{{ t('onboarding.basics.manualSetup') }}</p>
                <div class="flex flex-col gap-5">
                  <BaseInput
                    id="project-name"
                    v-model="name"
                    :label="t('onboarding.basics.name')"
                    :placeholder="t('onboarding.basics.namePlaceholder')"
                    required
                  />
                  <BaseTextarea
                    id="project-description"
                    v-model="description"
                    :label="t('onboarding.basics.description')"
                    :placeholder="t('onboarding.basics.descriptionPlaceholder')"
                    :rows="5"
                    required
                  />
                </div>
              </div>
            </div>

            <!-- Stacks -->
            <div v-else-if="currentStep === 'stacks'" class="flex flex-col gap-6">
              <div>
                <p class="mb-3 text-sm font-medium text-on-surface">{{ t('onboarding.stacks.frontend') }}</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  <SelectableCard
                    v-for="option in stacksQuery.data.value?.frontend ?? []"
                    :key="option.value"
                    :title="option.label"
                    icon="code"
                    :active="frontendStack === option.value"
                    @click="frontendStack = option.value"
                  />
                </div>
              </div>
              <div>
                <p class="mb-3 text-sm font-medium text-on-surface">{{ t('onboarding.stacks.backend') }}</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                  <SelectableCard
                    v-for="option in stacksQuery.data.value?.backend ?? []"
                    :key="option.value"
                    :title="option.label"
                    icon="dns"
                    :active="backendStack === option.value"
                    @click="backendStack = option.value"
                  />
                </div>
              </div>
              <div>
                <p class="mb-3 text-sm font-medium text-on-surface">{{ t('onboarding.stacks.database') }}</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  <SelectableCard
                    v-for="option in stacksQuery.data.value?.database ?? []"
                    :key="option.value"
                    :title="option.label"
                    icon="database"
                    :active="databaseStack === option.value"
                    @click="databaseStack = option.value"
                  />
                </div>
              </div>
            </div>

            <!-- Features -->
            <div v-else-if="currentStep === 'features'" class="grid gap-3 sm:grid-cols-2">
              <SelectableCard
                v-for="option in stacksQuery.data.value?.optionalFeatures ?? []"
                :key="option.value"
                :title="option.label"
                :description="option.description"
                :icon="featureIcons[option.value] ?? 'extension'"
                :active="optionalFeatures.includes(option.value)"
                @click="toggleFeature(option.value)"
              />
            </div>

            <!-- Review -->
            <div v-else class="grid gap-3 sm:grid-cols-2">
              <ReviewSummaryCard
                icon="badge"
                :label="t('onboarding.basics.name')"
                :value="name || t('onboarding.review.empty')"
              />
              <ReviewSummaryCard
                icon="code"
                :label="t('onboarding.stacks.frontend')"
                :value="frontendLabel || t('onboarding.review.empty')"
              />
              <ReviewSummaryCard
                icon="dns"
                :label="t('onboarding.stacks.backend')"
                :value="backendLabel || t('onboarding.review.empty')"
              />
              <ReviewSummaryCard
                icon="database"
                :label="t('onboarding.stacks.database')"
                :value="databaseLabel || t('onboarding.review.empty')"
              />
              <ReviewSummaryCard
                icon="description"
                :label="t('onboarding.basics.description')"
                :value="description || t('onboarding.review.empty')"
                wide
              />
              <ReviewSummaryCard
                icon="extension"
                :label="t('onboarding.features.title')"
                :value="featuresSummary"
                wide
              />
            </div>
          </div>
        </Transition>

        <p v-if="error" class="mt-4 text-sm text-error" role="alert">{{ error }}</p>
      </section>

      <footer class="flex items-center justify-between gap-3">
        <BaseButton variant="secondary" :disabled="stepIndex === 0 || isBusy" @click="goBack">
          {{ t('common.back') }}
        </BaseButton>

        <BaseButton
          variant="primary"
          :size="isLastStep ? 'lg' : 'md'"
          :loading="isBusy"
          :disabled="!canContinue"
          @click="goNext"
        >
          {{ isLastStep ? t('onboarding.review.generate') : t('common.continue') }}
          <BaseIcon v-if="!isBusy" :name="isLastStep ? 'auto_awesome' : 'arrow_forward'" :size="18" />
        </BaseButton>
      </footer>
    </template>
  </div>
</template>
