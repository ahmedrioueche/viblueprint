<script setup lang="ts">
import AuthBrandingPanel from '@/features/auth/components/AuthBrandingPanel.vue'
</script>

<template>
  <div class="flex min-h-screen w-full overflow-hidden">
    <AuthBrandingPanel />
    <main
      class="relative z-[1] flex min-w-0 flex-1 flex-col items-center justify-center bg-surface bg-[radial-gradient(ellipse_80%_60%_at_50%_0%,var(--color-accent-glow),transparent_70%)] p-6 md:px-[clamp(2.5rem,4vw,3.5rem)] md:py-10"
    >
      <slot />
    </main>
  </div>
</template>
