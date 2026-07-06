<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  title: string
  subtitle: string
  steps: string[]
  icon?: string
  overlay?: boolean
}

withDefaults(defineProps<Props>(), {
  icon: 'account_tree',
  overlay: true,
})
</script>

<template>
  <div
    class="flex flex-col items-center justify-center gap-8 text-center"
    :class="overlay ? 'absolute inset-0 bg-surface/80 backdrop-blur-sm' : 'py-12'"
  >
    <div class="relative flex size-20 items-center justify-center" aria-hidden="true">
      <span class="absolute inset-0 animate-spin-slow rounded-full border border-primary/20" />
      <span class="absolute inset-2 animate-spin-slow-reverse rounded-full border border-dashed border-primary/40" />
      <span class="flex size-10 items-center justify-center rounded-xl bg-primary/15 text-primary">
        <BaseIcon :name="icon" :size="28" />
      </span>
    </div>

    <div class="flex max-w-sm flex-col items-center gap-2">
      <h2 class="text-content-heading m-0">{{ title }}</h2>
      <p class="text-body m-0">{{ subtitle }}</p>
    </div>

    <ol class="m-0 flex list-none flex-col gap-3 p-0 text-left">
      <li
        v-for="(step, index) in steps"
        :key="step"
        class="flex items-center gap-3 text-sm text-on-surface-variant"
      >
        <span
          class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
          :class="index === 0 ? 'bg-primary/20 text-primary' : 'bg-surface-container-high'"
        >
          {{ index + 1 }}
        </span>
        {{ step }}
      </li>
    </ol>
  </div>
</template>
