<script setup lang="ts">
import { useRouter } from 'vue-router'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const router = useRouter()
</script>

<template>
  <div class="flex flex-col items-center gap-4 text-center">
    <h1 class="m-0 text-6xl font-extrabold text-primary">404</h1>
    <p class="m-0 text-on-surface-variant">Page not found</p>
    <BaseButton variant="primary" @click="router.push('/')">Go home</BaseButton>
  </div>
</template>
