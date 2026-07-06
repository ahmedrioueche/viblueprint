<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { onboardingApi } from '@/features/onboarding'
import { useProjectSettingsForm } from '@/features/projects/useProjectSettingsForm'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseChip from '@/shared/components/base/BaseChip.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const { t } = useI18n()
const {
  frontendStack,
  backendStack,
  databaseStack,
  optionalFeatures,
  toggleFeature,
  save,
  isSaving,
  isSaved,
} = useProjectSettingsForm()

const stacksQuery = useQuery({
  queryKey: ['stacks'],
  queryFn: onboardingApi.fetchStacks,
  staleTime: 1000 * 60 * 60,
})
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('project.settings.techStack') }}</h2>
      <p class="text-body mt-1">{{ t('project.settings.techStackDescription') }}</p>
    </header>

    <form class="flex flex-col gap-6" @submit.prevent="save()">
      <SectionCard :title="t('onboarding.stacks.title')">
        <div class="flex flex-col gap-5">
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
        </div>
      </SectionCard>

      <SectionCard :title="t('onboarding.features.title')">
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
      </SectionCard>

      <div class="flex items-center gap-3">
        <BaseButton type="submit" variant="primary" :loading="isSaving">
          {{ t('project.settings.save') }}
        </BaseButton>
        <span v-if="isSaved" class="text-sm text-success">{{ t('project.settings.saved') }}</span>
      </div>
    </form>
  </div>
</template>
