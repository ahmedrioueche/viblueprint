<script setup lang="ts">
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  title: string
  message?: string
  icon?: string
  actionLabel?: string
  compact?: boolean
}

withDefaults(defineProps<Props>(), {
  icon: 'inbox',
  compact: false,
})

defineEmits<{
  action: []
}>()
</script>

<template>
  <div
    class="flex flex-col items-center text-center"
    :class="compact ? 'gap-3 p-6' : 'gap-4 p-10'"
  >
    <div
      class="flex items-center justify-center rounded-2xl border border-outline-variant bg-surface-container-high text-on-surface-variant"
      :class="compact ? 'size-12' : 'size-16'"
      aria-hidden="true"
    >
      <BaseIcon :name="icon" :size="compact ? 24 : 32" />
    </div>
    <div class="flex max-w-md flex-col gap-1.5">
      <h3 class="m-0 text-section-title">{{ title }}</h3>
      <p v-if="message" class="m-0 text-body">{{ message }}</p>
    </div>
    <BaseButton v-if="actionLabel" variant="primary" @click="$emit('action')">
      {{ actionLabel }}
    </BaseButton>
  </div>
</template>
