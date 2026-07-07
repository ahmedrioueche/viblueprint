<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import SidebarNavItem from '@/shared/components/navigation/SidebarNavItem.vue'

const { t } = useI18n()

const items = [
  { name: 'settings-profile', icon: 'person', label: 'nav.profile' },
  { name: 'settings-security', icon: 'lock', label: 'nav.security' },
  { name: 'settings-appearance', icon: 'palette', label: 'nav.appearance' },
  { name: 'settings-billing', icon: 'payments', label: 'nav.billing' },
] as const
</script>

<template>
  <aside class="w-full shrink-0 lg:w-56">
    <nav
      class="flex flex-col gap-1 rounded-xl border border-outline-variant bg-surface-container-low p-2 lg:sticky lg:top-8 lg:self-start"
      :aria-label="t('settings.title')"
    >
      <SidebarNavItem
        v-for="item in items"
        :key="item.name"
        :to="{ name: item.name }"
        :icon="item.icon"
        :label="t(item.label)"
        exact
      />
    </nav>
  </aside>
</template>
