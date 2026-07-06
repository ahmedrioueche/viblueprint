<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQueryClient } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import { useProjectSettingsForm } from '@/features/projects/useProjectSettingsForm'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import { useModalStore } from '@/shared/stores/useModalStore'

const router = useRouter()
const { t } = useI18n()
const queryClient = useQueryClient()
const modalStore = useModalStore()
const { project, projectId } = useProjectSettingsForm()

const projectName = computed(() => project?.value?.name ?? '')

function handleDelete(): void {
  modalStore.open('deleteProject', {
    projectName: projectName.value,
    onConfirm: async () => {
      await projectsApi.deleteProject(projectId.value)
      await queryClient.invalidateQueries({ queryKey: ['projects'] })
      await router.push({ name: 'projects' })
    },
  })
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <header>
      <h2 class="text-content-heading m-0">{{ t('project.settings.dangerZone') }}</h2>
      <p class="text-body mt-1">{{ t('project.settings.dangerDescription') }}</p>
    </header>

    <SectionCard :title="t('project.settings.deleteProject')">
      <div class="flex flex-col gap-4 rounded-lg border border-danger/30 bg-danger/5 p-4">
        <div class="flex items-start gap-3">
          <BaseIcon name="warning" :size="22" class="mt-0.5 shrink-0 text-danger" />
          <div>
            <p class="m-0 text-sm font-medium text-on-surface">{{ t('project.settings.dangerText') }}</p>
            <p class="m-0 mt-1 text-sm text-on-surface-variant">{{ t('project.settings.dangerHint') }}</p>
          </div>
        </div>
        <div>
          <BaseButton variant="danger" @click="handleDelete">{{ t('project.settings.delete') }}</BaseButton>
        </div>
      </div>
    </SectionCard>
  </div>
</template>
