<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/features/auth'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseInput from '@/shared/components/base/BaseInput.vue'

const { t } = useI18n()
const auth = useAuthStore()

const name = computed(() => auth.user?.name ?? '')
const email = computed(() => auth.user?.email ?? '')
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('settings.profile.heading') }}</h2>
      <p class="text-body mt-1">{{ t('settings.profile.description') }}</p>
    </header>

    <SectionCard :title="t('settings.profile.personalInfo')">
      <div class="flex flex-col gap-4">
        <BaseInput id="profile-name" :model-value="name" :label="t('settings.profile.name')" disabled />
        <BaseInput id="profile-email" :model-value="email" :label="t('settings.profile.email')" disabled />
        <p class="m-0 text-sm text-on-surface-variant">{{ t('settings.profile.note') }}</p>
      </div>
    </SectionCard>
  </div>
</template>
