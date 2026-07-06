<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useProjectSettingsForm } from '@/features/projects/useProjectSettingsForm'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseInput from '@/shared/components/base/BaseInput.vue'
import BaseTextarea from '@/shared/components/base/BaseTextarea.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const { t } = useI18n()
const { name, description, save, isSaving, isSaved } = useProjectSettingsForm()
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('project.settings.general') }}</h2>
      <p class="text-body mt-1">{{ t('project.settings.generalDescription') }}</p>
    </header>

    <SectionCard :title="t('project.settings.details')">
      <form class="flex flex-col gap-4" @submit.prevent="save()">
        <BaseInput id="name" v-model="name" :label="t('onboarding.basics.name')" required />
        <BaseTextarea id="description" v-model="description" :label="t('onboarding.basics.description')" required />

        <div class="flex items-center gap-3">
          <BaseButton type="submit" variant="primary" :loading="isSaving">
            {{ t('project.settings.save') }}
          </BaseButton>
          <span v-if="isSaved" class="text-sm text-success">{{ t('project.settings.saved') }}</span>
        </div>
      </form>
    </SectionCard>
  </div>
</template>
