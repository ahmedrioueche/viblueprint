<script setup lang="ts">
import { storeToRefs } from 'pinia'
import { useModalStore } from '@/shared/stores/useModalStore'

const modalStore = useModalStore()
const { active } = storeToRefs(modalStore)
</script>

<template>
  <component
    :is="active.component"
    v-if="active"
    v-bind="active.props"
    @close="modalStore.close()"
  />
</template>
