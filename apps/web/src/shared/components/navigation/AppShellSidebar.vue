<script setup lang="ts">
import { computed, inject, nextTick, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SidebarLogo from '@/shared/components/navigation/SidebarLogo.vue'
import SidebarFooter from '@/shared/components/navigation/SidebarFooter.vue'
import SidebarNavItem from '@/shared/components/navigation/SidebarNavItem.vue'
import {
  sidebarNavKey,
  type SidebarLink,
} from '@/shared/components/navigation/useSidebarNav'

interface Props {
  links: SidebarLink[]
}

defineProps<Props>()

const route = useRoute()
const router = useRouter()
const sidebarContext = inject(sidebarNavKey)
if (!sidebarContext) throw new Error('AppShellSidebar requires sidebarNavKey provider')
const sidebar = sidebarContext

const activeItemRef = ref<HTMLElement | null>(null)

const isCollapsed = computed(() => sidebar.isCollapsed.value)
const isMobile = computed(() => sidebar.isMobile.value)
const sidebarOpen = computed(() => sidebar.sidebarOpen.value)
const isPinned = computed(() => sidebar.isPinned.value)

const sidebarClasses = computed(() => {
  if (isMobile.value) {
    return [
      'fixed inset-y-0 start-0 z-40 w-64 shadow-elevated',
      sidebarOpen.value ? 'translate-x-0' : '-translate-x-full',
    ]
  }

  return [
    'relative shrink-0 shadow-[2px_0_8px_rgb(0_0_0/0.15)]',
    isCollapsed.value ? 'w-20' : 'w-56',
  ]
})

function isLinkActive(link: SidebarLink): boolean {
  const resolved = router.resolve(link.to)
  const name = resolved.name?.toString()

  if (name && link.exact) return route.name === name
  if (name === 'settings') return String(route.name).startsWith('settings')
  if (name === 'projects') return route.name === 'projects' || route.name === 'projects-create'
  if (name) return route.name === name
  return route.path === resolved.path
}

function linkKey(link: SidebarLink): string {
  if (typeof link.to === 'string') return link.to
  const target = link.to as { name?: string | symbol; path?: string }
  return String(target.name ?? target.path ?? '')
}

function setActiveRef(link: SidebarLink, el: unknown): void {
  if (isLinkActive(link) && el instanceof HTMLElement) {
    activeItemRef.value = el
  }
}

watch(
  () => route.fullPath,
  async () => {
    await nextTick()
    activeItemRef.value?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  },
)

function onNavClick(): void {
  sidebar.closeMobileSidebar()
}
</script>

<template>
  <aside
    class="flex h-screen flex-col border-r border-outline-variant bg-surface-container-low/95 backdrop-blur-lg transition-[width,transform] duration-300 ease-out"
    :class="sidebarClasses"
    @mouseenter="sidebar.onSidebarMouseEnter()"
    @mouseleave="sidebar.onSidebarMouseLeave()"
  >
    <div class="flex shrink-0 items-center justify-between">
      <SidebarLogo :collapsed="isCollapsed && !isMobile" />
      <button
        v-if="isMobile"
        type="button"
        class="me-3 flex size-9 items-center justify-center rounded-lg text-on-surface-variant transition hover:bg-surface-container-high hover:text-on-surface"
        :aria-label="$t('common.cancel')"
        @click="sidebar.closeMobileSidebar()"
      >
        <span class="material-symbols-outlined text-xl" aria-hidden="true">close</span>
      </button>
    </div>

    <nav
      class="flex flex-1 flex-col gap-1 overflow-y-auto px-2 py-3"
      :aria-label="$t('nav.mainNavigation')"
    >
      <div
        v-for="link in links"
        :key="linkKey(link)"
        :ref="(el) => setActiveRef(link, el)"
        class="scroll-my-2"
      >
        <SidebarNavItem
          :to="link.to"
          :icon="link.icon"
          :label="link.label"
          :exact="link.exact"
          :collapsed="isCollapsed && !isMobile"
          @click="onNavClick"
        />
      </div>
    </nav>

    <SidebarFooter
      v-if="!isMobile"
      :collapsed="isCollapsed"
      :pinned="isPinned"
      @toggle-pin="sidebar.togglePin()"
    />
  </aside>
</template>
