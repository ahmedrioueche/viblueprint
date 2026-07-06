<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import SettingsSidebar from '@/features/settings/components/SettingsSidebar.vue'

const { t } = useI18n()
</script>

<template>
  <div class="flex flex-col gap-8">
    <PageHeader :title="t('settings.title')" :subtitle="t('settings.subtitle')" />

    <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
      <SettingsSidebar />
      <div class="min-w-0 flex-1 lg:max-w-2xl">
        <RouterView />
      </div>
    </div>
  </div>
</template>
