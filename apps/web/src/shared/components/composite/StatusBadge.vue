<script setup lang="ts">
import { computed } from 'vue'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'

interface Props {
  status: string
  label?: string
}

const props = defineProps<Props>()

const variant = computed<'neutral' | 'success' | 'warning' | 'danger' | 'primary'>(() => {
  switch (props.status) {
    case 'completed':
    case 'active':
    case 'success':
      return 'success'
    case 'failed':
      return 'danger'
    case 'pending':
    case 'processing':
    case 'generating':
    case 'in_progress':
      return 'warning'
    case 'deferred':
      return 'neutral'
    default:
      return 'neutral'
  }
})
</script>

<template>
  <BaseBadge :variant="variant">{{ label ?? status }}</BaseBadge>
</template>
