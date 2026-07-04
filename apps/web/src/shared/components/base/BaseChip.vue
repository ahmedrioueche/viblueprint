<script setup lang="ts">
interface Props {
  active?: boolean
}

withDefaults(defineProps<Props>(), {
  active: false,
})

defineEmits<{
  click: []
}>()
</script>

<template>
  <button
    type="button"
    class="cursor-pointer rounded-full border px-3 py-2 text-sm transition"
    :class="
      active
        ? 'border-primary bg-primary/15 text-primary'
        : 'border-outline-variant bg-surface-container-high text-on-surface hover:border-outline'
    "
    @click="$emit('click')"
  >
    <slot />
  </button>
</template>
