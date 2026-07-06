<script setup lang="ts">
interface Props {
  title?: string
  subtitle?: string
}

defineProps<Props>()
</script>

<template>
  <section class="rounded-xl border border-outline-variant bg-surface-container p-5">
    <div v-if="title || $slots.actions" class="mb-4 flex items-start justify-between gap-4">
      <div v-if="title" class="min-w-0">
        <h2 class="text-section-title m-0">{{ title }}</h2>
        <p v-if="subtitle" class="text-body mt-1">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex shrink-0 items-center gap-2">
        <slot name="actions" />
      </div>
    </div>
    <slot />
  </section>
</template>
