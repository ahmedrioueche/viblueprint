<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { OnboardingStep } from '@/shared/types/onboarding'

interface Props {
  current: OnboardingStep
  completed: OnboardingStep[]
}

defineProps<Props>()

const { t } = useI18n()

const steps: OnboardingStep[] = ['basics', 'stacks', 'features', 'review']

function stepClasses(step: OnboardingStep, current: OnboardingStep, completed: OnboardingStep[]): string {
  if (step === current) return 'border-primary text-primary'
  if (completed.includes(step)) return 'border-success text-success'
  return 'border-outline-variant text-on-surface-variant'
}
</script>

<template>
  <ol class="m-0 mb-6 flex list-none flex-wrap gap-3 p-0">
    <li
      v-for="step in steps"
      :key="step"
      class="rounded-full border px-3 py-2 text-[0.8125rem]"
      :class="stepClasses(step, current, completed)"
    >
      {{ t(`onboarding.steps.${step}`) }}
    </li>
  </ol>
</template>
