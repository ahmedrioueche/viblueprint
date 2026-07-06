<script setup lang="ts">
import { computed, provide } from 'vue'
import { useRoute } from 'vue-router'
import AppShellSidebar from '@/shared/components/navigation/AppShellSidebar.vue'
import Navbar from '@/shared/components/navigation/Navbar.vue'
import {
  sidebarNavKey,
  useSidebarLinks,
  useSidebarNav,
} from '@/shared/components/navigation/useSidebarNav'

interface Props {
  variant: 'workspace' | 'project'
}

const props = defineProps<Props>()

const route = useRoute()
const sidebarNav = useSidebarNav()
provide(sidebarNavKey, sidebarNav)

const projectId = computed(() => Number(route.params.id))
const links = useSidebarLinks(props.variant, projectId)

const showMobileOverlay = computed(() => sidebarNav.isMobile.value && sidebarNav.sidebarOpen.value)
</script>

<template>
  <div class="relative flex h-screen w-full overflow-hidden bg-surface">
    <div class="blueprint-grid pointer-events-none fixed inset-0 opacity-40" aria-hidden="true" />
    <div
      class="pointer-events-none fixed inset-0 bg-[radial-gradient(ellipse_80%_50%_at_50%_0%,var(--color-accent-glow),transparent_70%)]"
      aria-hidden="true"
    />

    <AppShellSidebar :links="links" />

    <button
      v-if="showMobileOverlay"
      type="button"
      class="fixed inset-0 z-30 bg-black/40 backdrop-blur-sm md:hidden"
      :aria-label="$t('common.cancel')"
      @click="sidebarNav.closeMobileSidebar()"
    />

    <div class="relative z-10 flex min-w-0 flex-1 flex-col">
      <Navbar :variant="variant" />

      <main
        v-if="variant === 'project'"
        class="flex min-h-0 flex-1 flex-col overflow-hidden"
      >
        <slot />
      </main>
      <main v-else class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex h-full flex-col overflow-auto px-6 py-6 md:px-8 md:py-8">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
