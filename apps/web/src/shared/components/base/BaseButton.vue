<script setup lang="ts">
import { computed } from 'vue'

interface Props {
  variant?: 'primary' | 'danger' | 'secondary' | 'oauth'
  size?: 'sm' | 'md' | 'lg' | 'auth'
  type?: 'button' | 'submit' | 'reset'
  loading?: boolean
  disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  type: 'button',
  loading: false,
  disabled: false,
})

defineEmits<{
  click: []
}>()

const variantClasses: Record<NonNullable<Props['variant']>, string> = {
  primary:
    'bg-gradient-to-br from-primary via-primary-muted to-primary-container text-on-primary-container shadow-button hover:-translate-y-px hover:shadow-button-hover active:translate-y-0 active:shadow-button',
  danger: 'bg-danger text-on-error hover:brightness-105',
  secondary:
    'bg-surface-container-high text-on-surface border-outline-variant hover:bg-surface-variant hover:border-outline',
  oauth:
    'bg-surface-container text-on-surface border-outline-variant hover:bg-surface-container-high hover:border-outline',
}

const sizeClasses: Record<NonNullable<Props['size']>, string> = {
  sm: 'px-3 py-2 text-[0.8125rem]',
  md: 'px-4 py-2.5 text-sm',
  lg: 'px-5 py-3 text-base',
  auth: 'h-13 w-full text-[0.9375rem] font-bold',
}

const classes = computed(() => [variantClasses[props.variant], sizeClasses[props.size]])
</script>

<template>
  <button
    :type="type"
    class="relative inline-flex items-center justify-center gap-2 rounded-button border border-transparent font-semibold tracking-[-0.01em] transition duration-200 ease-out disabled:cursor-not-allowed disabled:opacity-55 disabled:transform-none disabled:shadow-none"
    :class="classes"
    :disabled="disabled || loading"
    @click="$emit('click')"
  >
    <span
      v-if="loading"
      class="absolute size-[1.125rem] animate-spin rounded-full border-2 border-current/25 border-t-current"
      aria-hidden="true"
    />
    <span class="inline-flex items-center justify-center gap-2" :class="{ invisible: loading }">
      <slot />
    </span>
  </button>
</template>
