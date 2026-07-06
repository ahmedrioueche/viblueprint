import { computed, onMounted, onUnmounted, ref, type ComputedRef, type InjectionKey } from 'vue'
import { useI18n } from 'vue-i18n'
import type { RouteLocationRaw } from 'vue-router'

const PIN_STORAGE_KEY = 'viblueprint.sidebar.pinned'

export interface SidebarLink {
  to: RouteLocationRaw
  icon: string
  label: string
  exact?: boolean
}

export function useSidebarNav() {
  const isMobile = ref(false)
  const sidebarOpen = ref(false)
  const sidebarExpanded = ref(false)
  const isPinned = ref(false)

  const isCollapsed = computed(() => !isMobile.value && !sidebarExpanded.value && !isPinned.value)

  function readPinnedFromStorage(): void {
    try {
      isPinned.value = localStorage.getItem(PIN_STORAGE_KEY) === 'true'
      if (isPinned.value) sidebarExpanded.value = true
    } catch {
      isPinned.value = false
    }
  }

  function updateMobile(mobile: boolean): void {
    isMobile.value = mobile
    if (!mobile) sidebarOpen.value = false
  }

  let mediaQuery: MediaQueryList | null = null

  onMounted(() => {
    readPinnedFromStorage()
    mediaQuery = window.matchMedia('(max-width: 767px)')
    updateMobile(mediaQuery.matches)
    mediaQuery.addEventListener('change', onMediaChange)
  })

  onUnmounted(() => {
    mediaQuery?.removeEventListener('change', onMediaChange)
  })

  function onMediaChange(event: MediaQueryListEvent): void {
    updateMobile(event.matches)
  }

  function togglePin(): void {
    isPinned.value = !isPinned.value
    sidebarExpanded.value = isPinned.value
    try {
      localStorage.setItem(PIN_STORAGE_KEY, String(isPinned.value))
    } catch {
      // ignore storage errors
    }
  }

  function toggleMobileSidebar(): void {
    sidebarOpen.value = !sidebarOpen.value
  }

  function closeMobileSidebar(): void {
    sidebarOpen.value = false
  }

  function onSidebarMouseEnter(): void {
    if (!isMobile.value && !isPinned.value) sidebarExpanded.value = true
  }

  function onSidebarMouseLeave(): void {
    if (!isMobile.value && !isPinned.value) sidebarExpanded.value = false
  }

  return {
    isMobile,
    sidebarOpen,
    sidebarExpanded,
    isPinned,
    isCollapsed,
    togglePin,
    toggleMobileSidebar,
    closeMobileSidebar,
    onSidebarMouseEnter,
    onSidebarMouseLeave,
  }
}

export function useSidebarLinks(variant: 'workspace' | 'project', projectId: ComputedRef<number>) {
  const { t } = useI18n()

  return computed((): SidebarLink[] => {
    if (variant === 'project') {
      const id = projectId.value
      return [
        { to: { name: 'project-overview', params: { id } }, icon: 'dashboard', label: t('nav.overview'), exact: true },
        { to: { name: 'project-graph', params: { id } }, icon: 'account_tree', label: t('nav.architecture') },
        { to: { name: 'project-systems', params: { id } }, icon: 'list', label: t('nav.systems') },
        { to: { name: 'project-blueprints', params: { id } }, icon: 'layers', label: t('nav.blueprints') },
        { to: { name: 'project-settings', params: { id } }, icon: 'settings', label: t('nav.projectSettings') },
      ]
    }

    return [
      { to: { name: 'dashboard' }, icon: 'dashboard', label: t('nav.overview'), exact: true },
      { to: { name: 'projects' }, icon: 'folder', label: t('nav.projects') },
      { to: { name: 'settings' }, icon: 'settings', label: t('nav.settings') },
    ]
  })
}

export type SidebarNavContext = ReturnType<typeof useSidebarNav>

export const sidebarNavKey: InjectionKey<SidebarNavContext> = Symbol('sidebarNav')
