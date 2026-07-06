<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, useAuthStore } from '@/features/auth'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()

const open = ref(false)
const initial = computed(() => (auth.user?.name ?? '?').charAt(0).toUpperCase())

function toggle(): void {
  open.value = !open.value
}

function close(): void {
  open.value = false
}

function goToSettings(): void {
  close()
  router.push({ name: 'settings' })
}

async function onLogout(): Promise<void> {
  close()
  try {
    await authApi.logout()
  } finally {
    auth.clearSession()
    await router.push({ name: 'login' })
  }
}
</script>

<template>
  <div class="relative">
    <button
      type="button"
      class="flex size-9 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary transition hover:bg-primary/25"
      :aria-label="t('nav.profile')"
      aria-haspopup="menu"
      :aria-expanded="open"
      @click="toggle"
    >
      {{ initial }}
    </button>

    <template v-if="open">
      <div class="fixed inset-0 z-30" @click="close" />
      <div
        class="absolute right-0 z-40 mt-2 w-56 overflow-hidden rounded-xl border border-outline-variant bg-surface-container-high shadow-lg"
        role="menu"
      >
        <div class="border-b border-outline-variant px-4 py-3">
          <p class="m-0 truncate text-sm font-medium text-on-surface">{{ auth.user?.name }}</p>
          <p class="m-0 truncate text-xs text-on-surface-variant">{{ auth.user?.email }}</p>
        </div>
        <button
          type="button"
          class="flex w-full items-center gap-3 px-4 py-2.5 text-sm text-on-surface-variant transition hover:bg-surface-container-highest hover:text-on-surface"
          role="menuitem"
          @click="goToSettings"
        >
          <BaseIcon name="settings" :size="18" />
          {{ t('nav.settings') }}
        </button>
        <button
          type="button"
          class="flex w-full items-center gap-3 border-t border-outline-variant px-4 py-2.5 text-sm text-on-surface-variant transition hover:bg-surface-container-highest hover:text-on-surface"
          role="menuitem"
          @click="onLogout"
        >
          <BaseIcon name="logout" :size="18" />
          {{ t('common.logout') }}
        </button>
      </div>
    </template>
  </div>
</template>
