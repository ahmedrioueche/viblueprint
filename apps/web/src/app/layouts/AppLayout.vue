<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, useAuthStore } from '@/features/auth'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import { config } from '@/config'

const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()

async function onLogout(): Promise<void> {
  try {
    await authApi.logout()
  } finally {
    auth.clearSession()
    await router.push({ name: 'login' })
  }
}
</script>

<template>
  <div class="relative flex min-h-screen flex-col bg-surface">
    <div class="blueprint-grid pointer-events-none fixed inset-0 opacity-40" aria-hidden="true" />
    <div
      class="pointer-events-none fixed inset-0 bg-[radial-gradient(ellipse_80%_50%_at_50%_0%,rgb(77_142_255/0.08),transparent_70%)]"
      aria-hidden="true"
    />

    <header
      class="sticky top-0 z-20 flex items-center justify-between border-b border-outline-variant bg-surface/80 px-6 py-4 backdrop-blur-md"
    >
      <RouterLink to="/projects" class="flex items-center gap-3 no-underline">
        <span
          class="flex size-9 items-center justify-center rounded-md bg-gradient-to-br from-primary to-primary-container text-on-primary shadow-button"
        >
          <BaseIcon name="bolt" :size="20" />
        </span>
        <span class="text-lg font-extrabold tracking-[-0.02em] text-primary">{{ config.appName }}</span>
      </RouterLink>
      <nav class="flex items-center gap-4">
        <RouterLink
          class="text-sm font-medium text-on-surface-variant no-underline transition hover:text-on-surface [&.router-link-active]:text-on-surface"
          to="/projects"
        >
          {{ t('projects.title') }}
        </RouterLink>
        <BaseButton v-if="auth.isAuthenticated" variant="secondary" size="sm" @click="onLogout">
          {{ t('common.logout') }}
        </BaseButton>
      </nav>
    </header>

    <main class="relative z-10 mx-auto w-full max-w-6xl flex-1 px-6 py-8">
      <slot />
    </main>
  </div>
</template>
