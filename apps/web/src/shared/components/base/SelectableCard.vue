<script setup lang="ts">
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  title: string
  description?: string
  icon?: string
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
    class="group relative flex w-full items-start gap-3 rounded-lg border p-4 text-left transition duration-150"
    :class="
      active
        ? 'border-primary bg-primary/10 shadow-[0_0_0_1px_var(--color-primary)]'
        : 'border-outline-variant bg-surface-container hover:-translate-y-px hover:border-outline hover:bg-surface-container-high'
    "
    :aria-pressed="active"
    @click="$emit('click')"
  >
    <span
      v-if="icon"
      class="flex size-10 shrink-0 items-center justify-center rounded-md border transition"
      :class="
        active
          ? 'border-primary/40 bg-primary/15 text-primary'
          : 'border-outline-variant bg-surface-container-high text-on-surface-variant'
      "
    >
      <BaseIcon :name="icon" :size="20" />
    </span>

    <span class="min-w-0 flex-1">
      <span class="block font-semibold text-on-surface">{{ title }}</span>
      <span v-if="description" class="mt-0.5 block text-[0.8125rem] leading-snug text-on-surface-variant">
        {{ description }}
      </span>
    </span>

    <span
      class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border transition"
      :class="active ? 'border-primary bg-primary text-on-primary' : 'border-outline-variant text-transparent'"
    >
      <BaseIcon v-if="active" name="check" :size="14" />
    </span>
  </button>
</template>
