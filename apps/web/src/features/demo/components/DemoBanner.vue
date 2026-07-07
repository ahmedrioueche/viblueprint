<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

const { t } = useI18n()
</script>

<template>
  <div
    class="flex shrink-0 flex-col gap-3 border-b border-outline-variant bg-primary/10 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6"
    role="banner"
  >
    <div class="flex min-w-0 items-start gap-3">
      <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
        <BaseIcon name="visibility" :size="18" />
      </span>
      <div class="min-w-0">
        <p class="text-content-heading m-0 text-sm font-semibold">{{ t('demo.banner.title') }}</p>
        <p class="text-body m-0 text-xs text-on-surface-variant">{{ t('demo.banner.subtitle') }}</p>
      </div>
    </div>

    <div class="flex shrink-0 items-center gap-2">
      <RouterLink to="/login" class="no-underline">
        <BaseButton variant="secondary" size="sm">{{ t('demo.banner.login') }}</BaseButton>
      </RouterLink>
      <RouterLink to="/register" class="no-underline">
        <BaseButton variant="primary" size="sm">
          {{ t('demo.banner.cta') }}
          <BaseIcon name="arrow_forward" :size="16" />
        </BaseButton>
      </RouterLink>
    </div>
  </div>
</template>
