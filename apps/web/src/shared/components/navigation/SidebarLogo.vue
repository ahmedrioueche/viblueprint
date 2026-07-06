<script setup lang="ts">
import { config } from '@/config'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  collapsed?: boolean
}

withDefaults(defineProps<Props>(), {
  collapsed: false,
})
</script>

<template>
  <RouterLink
    to="/dashboard"
    class="flex items-center gap-3 overflow-hidden px-4 py-4 no-underline transition-opacity hover:opacity-90"
    :class="collapsed ? 'justify-center px-2' : ''"
  >
    <span
      class="flex size-9 shrink-0 items-center justify-center rounded-md bg-gradient-to-br from-primary to-primary-container text-on-primary shadow-button transition-transform duration-300"
      :class="collapsed ? 'scale-95' : 'scale-100'"
    >
      <BaseIcon name="bolt" :size="20" />
    </span>
    <span
      class="truncate text-lg font-extrabold tracking-[-0.02em] text-primary transition-all duration-300"
      :class="collapsed ? 'max-w-0 opacity-0' : 'max-w-[12rem] opacity-100'"
    >
      {{ config.appName }}
    </span>
  </RouterLink>
</template>
