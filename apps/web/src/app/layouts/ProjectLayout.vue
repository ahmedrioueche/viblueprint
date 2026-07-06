<script setup lang="ts">
import { computed, provide } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { activeProjectKey } from '@/features/projects/context'
import Nav from '@/shared/components/navigation/Nav.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const projectId = computed(() => Number(route.params.id))

const projectQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'detail']),
  queryFn: () => projectsApi.fetchProject(projectId.value),
  enabled: computed(() => Number.isFinite(projectId.value) && projectId.value > 0),
})

provide(activeProjectKey, projectQuery.data)
</script>

<template>
  <Nav variant="project">
    <div v-if="projectQuery.isLoading.value" class="p-8">
      <BaseSkeleton variant="page" />
    </div>
    <ErrorState
      v-else-if="projectQuery.isError.value"
      class="m-auto"
      :title="t('project.notFound.title')"
      :message="t('project.notFound.message')"
      @retry="router.push({ name: 'projects' })"
    />
    <slot v-else />
  </Nav>
</template>
