<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import SidebarNavItem from '@/shared/components/navigation/SidebarNavItem.vue'

const route = useRoute()
const { t } = useI18n()

const projectId = computed(() => Number(route.params.id))

const items = [
  { name: 'project-settings-general', icon: 'info', label: 'project.settings.general' },
  { name: 'project-settings-stack', icon: 'layers', label: 'project.settings.techStack' },
  { name: 'project-settings-repository', icon: 'code', label: 'project.settings.repository' },
  { name: 'project-settings-sharing', icon: 'share', label: 'project.settings.sharing' },
  { name: 'project-settings-danger', icon: 'warning', label: 'project.settings.dangerZone' },
] as const
</script>

<template>
  <aside class="w-full shrink-0 lg:w-56">
    <nav
      class="flex flex-col gap-1 rounded-xl border border-outline-variant bg-surface-container-low p-2 lg:sticky lg:top-8 lg:self-start"
      :aria-label="t('nav.projectSettings')"
    >
      <SidebarNavItem
        v-for="item in items"
        :key="item.name"
        :to="{ name: item.name, params: { id: projectId } }"
        :icon="item.icon"
        :label="t(item.label)"
        exact
      />
    </nav>
  </aside>
</template>
