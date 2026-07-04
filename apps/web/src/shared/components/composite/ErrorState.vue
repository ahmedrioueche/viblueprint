<script setup lang="ts">
import BaseButton from '@/shared/components/base/BaseButton.vue'

interface Props {
  title: string
  message?: string
}

defineProps<Props>()

defineEmits<{
  retry: []
}>()
</script>

<template>
  <div class="flex flex-col items-center gap-4 p-8 text-center" role="alert">
    <h3 class="m-0 text-danger">{{ title }}</h3>
    <p v-if="message" class="m-0 text-on-surface-variant">{{ message }}</p>
    <BaseButton variant="secondary" @click="$emit('retry')">
      {{ $t('common.retry') }}
    </BaseButton>
  </div>
</template>
