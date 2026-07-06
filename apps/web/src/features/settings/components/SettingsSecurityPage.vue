<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

const { t } = useI18n()
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('settings.security.heading') }}</h2>
      <p class="text-body mt-1">{{ t('settings.security.description') }}</p>
    </header>

    <SectionCard :title="t('settings.security.password')">
      <div class="flex items-start gap-3 rounded-lg bg-surface-container-high p-4">
        <BaseIcon name="lock" :size="20" class="mt-0.5 shrink-0 text-on-surface-variant" />
        <p class="m-0 text-sm text-on-surface-variant">{{ t('settings.security.note') }}</p>
      </div>
    </SectionCard>
  </div>
</template>
