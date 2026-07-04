<template>
  <component :is="layout">
    <RouterView />
  </component>
  <AppModalHost />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppModalHost from '@/app/modals/AppModalHost.vue'
import BlankLayout from '@/app/layouts/BlankLayout.vue'
import AuthLayout from '@/app/layouts/AuthLayout.vue'
import AppLayout from '@/app/layouts/AppLayout.vue'
import GraphLayout from '@/app/layouts/GraphLayout.vue'

const route = useRoute()

const layout = computed(() => {
  const name = route.meta.layout as string | undefined
  if (name === 'auth') return AuthLayout
  if (name === 'app') return AppLayout
  if (name === 'graph') return GraphLayout
  return BlankLayout
})
</script>
