<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { createShareLink, fetchShareLinks, revokeShareLink } from '@/features/share/api'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const { t } = useI18n()
const queryClient = useQueryClient()
const projectId = computed(() => Number(route.params.id))

const linksQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'share-links']),
  queryFn: () => fetchShareLinks(projectId.value),
  enabled: computed(() => projectId.value > 0),
})

const createMutation = useMutation({
  mutationFn: () => createShareLink(projectId.value),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['projects', projectId.value, 'share-links'] }),
})

const revokeMutation = useMutation({
  mutationFn: (linkId: number) => revokeShareLink(projectId.value, linkId),
  onSuccess: () => queryClient.invalidateQueries({ queryKey: ['projects', projectId.value, 'share-links'] }),
})

async function copyLink(url: string): Promise<void> {
  await navigator.clipboard.writeText(url)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h2 class="text-section-title m-0">{{ t('share.settings.title') }}</h2>
      <p class="text-body m-0 mt-2 text-on-surface-variant">{{ t('share.settings.subtitle') }}</p>
    </div>

    <BaseButton variant="primary" :loading="createMutation.isPending.value" @click="createMutation.mutate()">
      {{ t('share.settings.create') }}
    </BaseButton>

    <BaseSkeleton v-if="linksQuery.isLoading.value" :lines="3" />
    <ErrorState v-else-if="linksQuery.isError.value" :title="t('common.retry')" @retry="linksQuery.refetch()" />

    <ul v-else class="m-0 flex list-none flex-col gap-3 p-0">
      <li
        v-for="link in linksQuery.data.value ?? []"
        :key="link.id"
        class="rounded-xl border border-outline-variant bg-surface-container p-4"
      >
        <p class="m-0 break-all text-sm text-on-surface">{{ link.url }}</p>
        <p class="m-0 mt-2 text-xs text-on-surface-variant">
          {{ link.isActive ? t('share.settings.active') : t('share.settings.revoked') }}
        </p>
        <div class="mt-3 flex gap-2">
          <BaseButton variant="secondary" size="sm" @click="copyLink(link.url)">
            {{ t('common.copy') }}
          </BaseButton>
          <BaseButton
            v-if="link.isActive"
            variant="secondary"
            size="sm"
            :loading="revokeMutation.isPending.value"
            @click="revokeMutation.mutate(link.id)"
          >
            {{ t('share.settings.revoke') }}
          </BaseButton>
        </div>
      </li>
    </ul>
  </div>
</template>
