<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  variant?: 'neutral' | 'success' | 'warning' | 'danger' | 'primary'
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'neutral',
})

const variantClasses: Record<NonNullable<Props['variant']>, string> = {
  neutral: 'bg-surface-container-high text-on-surface-variant',
  primary: 'bg-primary/20 text-primary',
  success: 'bg-success/20 text-success',
  warning: 'bg-warning/20 text-warning',
  danger: 'bg-danger/20 text-danger',
}

const classes = computed(() => variantClasses[props.variant])
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold capitalize"
    :class="classes"
  >
    <slot />
  </span>
</template>
