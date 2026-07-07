<template>
  <component :is="layout">
    <RouterView v-slot="{ Component, route: activeRoute }">
      <Transition name="page" mode="out-in">
        <component :is="Component" :key="activeRoute.path" />
      </Transition>
    </RouterView>
  </component>
  <AppModalHost />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppModalHost from '@/app/modals/AppModalHost.vue'
import BlankLayout from '@/app/layouts/BlankLayout.vue'
import AuthLayout from '@/app/layouts/AuthLayout.vue'
import DemoLayout from '@/app/layouts/DemoLayout.vue'
import WorkspaceLayout from '@/app/layouts/WorkspaceLayout.vue'
import ProjectLayout from '@/app/layouts/ProjectLayout.vue'

const route = useRoute()

const layout = computed(() => {
  const name = route.meta.layout as string | undefined
  if (name === 'auth') return AuthLayout
  if (name === 'demo') return DemoLayout
  if (name === 'workspace') return WorkspaceLayout
  if (name === 'project') return ProjectLayout
  return BlankLayout
})
</script>
