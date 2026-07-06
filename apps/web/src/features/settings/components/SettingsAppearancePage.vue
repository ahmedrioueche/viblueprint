<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSelect from '@/shared/components/base/BaseSelect.vue'

const { t, locale } = useI18n()

const languageOptions = computed(() => [{ value: 'en', label: t('settings.appearance.english') }])
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('settings.appearance.heading') }}</h2>
      <p class="text-body mt-1">{{ t('settings.appearance.description') }}</p>
    </header>

    <SectionCard :title="t('settings.appearance.theme')">
      <div class="flex items-center justify-between gap-4 rounded-lg border border-primary bg-primary/10 p-4">
        <div class="flex items-center gap-3">
          <span class="size-8 rounded-md bg-gradient-to-br from-primary to-primary-container" aria-hidden="true" />
          <div>
            <p class="m-0 text-sm font-semibold text-on-surface">{{ t('settings.appearance.themeName') }}</p>
            <p class="text-body m-0 text-xs">{{ t('settings.appearance.themeNote') }}</p>
          </div>
        </div>
        <BaseIcon name="check_circle" :size="22" class="text-primary" />
      </div>
    </SectionCard>

    <SectionCard :title="t('settings.appearance.language')">
      <BaseSelect
        id="settings-locale"
        v-model="locale"
        :label="t('settings.appearance.language')"
        :options="languageOptions"
      />
    </SectionCard>
  </div>
</template>
