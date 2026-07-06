<script setup lang="ts">
import { inject } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import ProfileMenu from '@/shared/components/navigation/ProfileMenu.vue'
import { activeProjectKey } from '@/features/projects/context'
import { sidebarNavKey } from '@/shared/components/navigation/useSidebarNav'

interface Props {
  variant: 'workspace' | 'project'
}

defineProps<Props>()

const { t } = useI18n()
const project = inject(activeProjectKey, undefined)
const sidebarContext = inject(sidebarNavKey)
if (!sidebarContext) throw new Error('Navbar requires sidebarNavKey provider')
const sidebar = sidebarContext
</script>

<template>
  <header class="flex min-h-16 shrink-0 items-center justify-between gap-2 px-3 md:min-h-20 md:gap-3 md:px-6">
    <div class="flex min-w-0 items-center gap-2 md:gap-3">
      <button
        v-if="sidebar.isMobile.value"
        type="button"
        class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-outline-variant bg-surface-container shadow-soft transition hover:bg-surface-container-high"
        :aria-label="t('nav.openMenu')"
        @click="sidebar.toggleMobileSidebar()"
      >
        <BaseIcon name="menu" :size="22" />
      </button>

      <div
        v-if="variant === 'project'"
        class="flex min-w-0 max-w-[calc(100vw-5.5rem)] items-center gap-1.5 sm:max-w-md sm:gap-2 md:max-w-lg"
      >
        <RouterLink
          :to="{ name: 'projects' }"
          class="flex size-9 shrink-0 items-center justify-center rounded-lg text-on-surface-variant no-underline transition hover:bg-surface-container-high hover:text-on-surface sm:hidden"
          :aria-label="t('nav.backToWorkspace')"
        >
          <BaseIcon name="arrow_back" :size="20" />
        </RouterLink>
        <RouterLink
          :to="{ name: 'projects' }"
          class="hidden shrink-0 items-center gap-2 rounded-lg px-2.5 py-1.5 text-sm font-medium text-on-surface-variant no-underline transition hover:bg-surface-container-high hover:text-on-surface sm:flex"
        >
          <BaseIcon name="arrow_back" :size="18" />
          {{ t('nav.backToWorkspace') }}
        </RouterLink>
        <span class="hidden shrink-0 text-outline-variant sm:inline" aria-hidden="true">/</span>
        <div
          class="flex min-w-0 items-center gap-2 rounded-xl border border-outline-variant bg-surface-container px-2.5 py-1.5 sm:px-3 md:px-4 md:py-2"
        >
          <BaseIcon name="account_tree" :size="18" class="shrink-0 text-primary" />
          <div class="min-w-0 overflow-hidden">
            <p class="m-0 truncate text-sm font-semibold text-on-surface">
              {{ project?.name ?? t('nav.project') }}
            </p>
            <p class="m-0 hidden truncate text-xs text-on-surface-variant md:block">
              {{ t('nav.projectContext') }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <ProfileMenu class="shrink-0" />
  </header>
</template>
