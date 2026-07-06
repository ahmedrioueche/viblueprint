<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import type { OnboardingStep } from '@/shared/types/onboarding'

interface Props {
  current: OnboardingStep
  completed: OnboardingStep[]
}

const props = defineProps<Props>()

const { t } = useI18n()

const steps: OnboardingStep[] = ['basics', 'stacks', 'features', 'review']

const currentIndex = computed(() => steps.indexOf(props.current))

const progressPercent = computed(() => ((currentIndex.value + 1) / steps.length) * 100)

function isDone(step: OnboardingStep, index: number): boolean {
  return props.completed.includes(step) || index < currentIndex.value
}

function isActive(step: OnboardingStep): boolean {
  return step === props.current
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="h-1 overflow-hidden rounded-full bg-surface-container-highest">
      <div
        class="h-full rounded-full bg-gradient-to-r from-primary to-primary-container transition-[width] duration-300"
        :style="{ width: `${progressPercent}%` }"
      />
    </div>

    <ol class="flex items-center gap-2 sm:gap-3">
      <li
        v-for="(step, index) in steps"
        :key="step"
        class="flex items-center gap-2 sm:gap-3"
        :class="index < steps.length - 1 ? 'flex-1' : 'flex-none'"
      >
        <div class="flex items-center gap-2.5">
          <span
            class="flex size-8 shrink-0 items-center justify-center rounded-full border text-sm font-semibold transition"
            :class="
              isActive(step)
                ? 'border-primary bg-primary text-on-primary shadow-button'
                : isDone(step, index)
                  ? 'border-primary/50 bg-primary/15 text-primary'
                  : 'border-outline-variant text-on-surface-variant'
            "
          >
            <BaseIcon v-if="isDone(step, index) && !isActive(step)" name="check" :size="16" />
            <template v-else>{{ index + 1 }}</template>
          </span>
          <span
            class="hidden text-sm font-medium transition sm:block"
            :class="isActive(step) || isDone(step, index) ? 'text-on-surface' : 'text-on-surface-variant'"
          >
            {{ t(`onboarding.steps.${step}`) }}
          </span>
        </div>
        <span
          v-if="index < steps.length - 1"
          class="h-0.5 flex-1 rounded-full transition"
          :class="index < currentIndex ? 'bg-primary/60' : 'bg-outline-variant'"
        />
      </li>
    </ol>
  </div>
</template>
