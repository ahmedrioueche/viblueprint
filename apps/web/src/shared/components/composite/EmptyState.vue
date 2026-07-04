<script setup lang="ts">
import BaseButton from '@/shared/components/base/BaseButton.vue'

interface Props {
  title: string
  message?: string
  actionLabel?: string
}

defineProps<Props>()

defineEmits<{
  action: []
}>()
</script>

<template>
  <div class="flex flex-col items-center gap-4 p-10 text-center">
    <div class="text-3xl text-on-surface-variant" aria-hidden="true">◇</div>
    <h3 class="m-0 text-lg font-semibold text-on-surface">{{ title }}</h3>
    <p v-if="message" class="m-0 max-w-md text-on-surface-variant">{{ message }}</p>
    <BaseButton v-if="actionLabel" variant="primary" @click="$emit('action')">
      {{ actionLabel }}
    </BaseButton>
  </div>
</template>
