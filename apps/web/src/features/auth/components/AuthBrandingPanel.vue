<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

const { t } = useI18n()

function onMouseMove(event: MouseEvent): void {
  const x = event.clientX / window.innerWidth
  const y = event.clientY / window.innerHeight
  document.body.style.backgroundPosition = `${x * 10}px ${y * 10}px`
}

onMounted(() => document.addEventListener('mousemove', onMouseMove))
onUnmounted(() => {
  document.removeEventListener('mousemove', onMouseMove)
  document.body.style.backgroundPosition = ''
})
</script>

<template>
  <aside
    class="relative hidden flex-col items-center justify-center overflow-hidden border-r border-outline-variant bg-surface-container-lowest min-[900px]:flex min-[900px]:basis-3/5"
    aria-hidden="true"
  >
    <div class="absolute inset-0 opacity-40">
      <div
        class="absolute left-1/4 top-1/4 size-96 rotate-45 animate-spin-slow border border-primary/20"
      />
      <div
        class="absolute bottom-1/4 right-1/4 h-[500px] w-[500px] -rotate-12 animate-spin-slow-reverse border border-secondary/10"
      />
      <svg class="absolute inset-0 text-primary opacity-20" height="100%" width="100%">
        <defs>
          <pattern id="auth-dots" height="100" patternUnits="userSpaceOnUse" width="100" x="0" y="0">
            <circle cx="2" cy="2" fill="currentColor" r="1.5" />
            <line stroke="currentColor" stroke-dasharray="4" stroke-width="0.5" x1="2" x2="100" y1="2" y2="100" />
          </pattern>
        </defs>
        <rect fill="url(#auth-dots)" height="100%" width="100%" />
      </svg>
    </div>

    <div class="relative z-[1] max-w-[34rem] px-10 text-center">
      <h1 class="mb-4 text-[3.5rem] font-extrabold leading-none tracking-[-0.04em] text-primary">
        {{ t('auth.branding.title') }}
      </h1>
      <p class="mx-auto mb-6 max-w-[32rem] whitespace-pre-line text-lg text-on-surface-variant">
        {{ t('auth.branding.tagline') }}
      </p>

      <div
        class="relative rounded-lg border border-outline-variant bg-surface-container p-6 text-left font-mono text-xs shadow-elevated"
      >
        <div class="mb-4 flex items-center gap-1 border-b border-outline-variant pb-2">
          <span class="size-3 rounded-full bg-error" />
          <span class="size-3 rounded-full bg-tertiary" />
          <span class="size-3 rounded-full bg-primary" />
          <span class="ml-2 text-on-surface-variant opacity-60">{{ t('auth.branding.filename') }}</span>
        </div>
        <div class="flex flex-col gap-2 text-on-surface">
          <div class="flex gap-4">
            <span class="text-primary">{{ t('auth.branding.code.define') }}</span>
            <span>{{ t('auth.branding.code.clusterOpen') + ' {' }}</span>
          </div>
          <div class="flex flex-col gap-2 border-l border-outline-variant/30 pl-6">
            <div class="flex gap-4">
              <span class="text-secondary">{{ t('auth.branding.code.nodeType') }}</span>
              <span>{{ t('auth.branding.code.nodeApiGateway') }}</span>
            </div>
            <div class="flex gap-4">
              <span class="text-secondary">{{ t('auth.branding.code.nodeType') }}</span>
              <span>{{ t('auth.branding.code.nodeAuthService') }}</span>
            </div>
            <div class="italic text-on-surface-variant">{{ t('auth.branding.code.comment') }}</div>
          </div>
          <div>{{ '}' }}</div>
        </div>
        <div class="absolute -right-4 top-1/2 flex -translate-y-1/2 flex-col items-center gap-2">
          <div class="flex size-8 animate-node-pulse items-center justify-center rounded-md bg-primary text-on-primary">
            <BaseIcon name="bolt" :size="16" />
          </div>
          <div class="h-16 w-px bg-gradient-to-b from-primary to-transparent" />
        </div>
      </div>
    </div>

    <footer class="absolute bottom-4 left-4 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant opacity-50">
      <span>{{ t('auth.branding.copyright') }}</span>
      <span class="size-1 rounded-full bg-outline" />
      <span>{{ t('auth.branding.version') }}</span>
    </footer>
  </aside>
</template>
