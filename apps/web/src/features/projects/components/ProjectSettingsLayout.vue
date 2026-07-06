<script setup lang="ts">
import { provide } from 'vue'
import { useI18n } from 'vue-i18n'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import ProjectSettingsSidebar from '@/features/projects/components/ProjectSettingsSidebar.vue'
import {
  createProjectSettingsForm,
  projectSettingsFormKey,
} from '@/features/projects/useProjectSettingsForm'

const { t } = useI18n()

provide(projectSettingsFormKey, createProjectSettingsForm())
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <div class="flex flex-col gap-8">
      <PageHeader :title="t('nav.projectSettings')" :subtitle="t('project.settings.subtitle')" />

      <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
        <ProjectSettingsSidebar />
        <div class="min-w-0 flex-1 lg:max-w-2xl">
          <RouterView />
        </div>
      </div>
    </div>
  </div>
</template>
