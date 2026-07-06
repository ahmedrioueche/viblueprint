<script setup lang="ts">
import type { RouteLocationRaw } from 'vue-router'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  to: RouteLocationRaw
  icon: string
  label: string
  exact?: boolean
  collapsed?: boolean
}

withDefaults(defineProps<Props>(), {
  exact: false,
  collapsed: false,
})

defineEmits<{
  click: []
}>()
</script>

<template>
  <RouterLink
    :to="to"
    class="group flex items-center rounded-lg text-sm font-medium text-on-surface-variant no-underline transition hover:bg-surface-container-high hover:text-on-surface"
    :class="
      [
        collapsed ? 'justify-center px-2 py-2.5' : 'gap-3 px-3 py-2',
        exact
          ? '[&.router-link-exact-active]:bg-primary/15 [&.router-link-exact-active]:font-semibold [&.router-link-exact-active]:text-primary'
          : '[&.router-link-active]:bg-primary/15 [&.router-link-active]:font-semibold [&.router-link-active]:text-primary',
      ]
    "
    :title="collapsed ? label : undefined"
    :aria-label="label"
    @click="$emit('click')"
  >
    <BaseIcon :name="icon" :size="20" class="shrink-0" />
    <span
      class="truncate transition-all duration-200"
      :class="collapsed ? 'sr-only' : 'opacity-100'"
    >
      {{ label }}
    </span>
  </RouterLink>
</template>
