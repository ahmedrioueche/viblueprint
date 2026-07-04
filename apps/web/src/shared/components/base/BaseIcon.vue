<script setup lang="ts">
interface Props {
  name: string
  size?: number
  filled?: boolean
}

withDefaults(defineProps<Props>(), {
  size: 20,
  filled: false,
})
</script>

<template>
  <span
    class="material-symbols-outlined inline-flex select-none items-center justify-center leading-none"
    :style="{ fontSize: `${size}px`, fontVariationSettings: filled ? `'FILL' 1` : undefined }"
    aria-hidden="true"
  >
    {{ name }}
  </span>
</template>
