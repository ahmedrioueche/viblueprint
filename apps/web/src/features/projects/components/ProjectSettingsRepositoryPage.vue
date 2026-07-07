<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import {
  createGithubAuthorizationUrl,
  fetchGithubConnection,
  fetchGithubRepositories,
  fetchProjectRepository,
  linkProjectRepository,
  syncProjectRepository,
  unlinkProjectRepository,
} from '@/features/github'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import BaseSelect from '@/shared/components/base/BaseSelect.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'
import { formatDate } from '@/shared/utils/format'

const route = useRoute()
const { t } = useI18n()
const queryClient = useQueryClient()

const projectId = computed(() => Number(route.params.id))
const selectedRepo = ref('')
const oauthMessage = ref('')

const connectionQuery = useQuery({
  queryKey: ['github', 'connection'],
  queryFn: fetchGithubConnection,
})

const repositoryQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'repository']),
  queryFn: () => fetchProjectRepository(projectId.value),
  enabled: computed(() => projectId.value > 0),
  refetchInterval: (query) =>
    ['pending', 'syncing'].includes(query.state.data?.syncStatus ?? '') ? 3000 : false,
})

const repositoriesQuery = useQuery({
  queryKey: ['github', 'repositories'],
  queryFn: fetchGithubRepositories,
  enabled: computed(() => connectionQuery.data.value?.connected === true && !repositoryQuery.data.value),
})

watch(
  () => route.query.github,
  (value) => {
    if (value === 'connected') {
      oauthMessage.value = t('github.oauthConnected')
      queryClient.invalidateQueries({ queryKey: ['github'] })
    } else if (value === 'failed') {
      oauthMessage.value = t('github.oauthFailed')
    }
  },
  { immediate: true },
)

const connectMutation = useMutation({
  mutationFn: () => createGithubAuthorizationUrl(projectId.value),
  onSuccess: ({ authorizationUrl }) => {
    window.location.href = authorizationUrl
  },
})

const linkMutation = useMutation({
  mutationFn: (fullName: string) => {
    const [owner, name] = fullName.split('/')
    return linkProjectRepository(projectId.value, { owner, name })
  },
  onSuccess: async () => {
    await queryClient.invalidateQueries({ queryKey: ['projects', projectId.value] })
  },
})

const syncMutation = useMutation({
  mutationFn: () => syncProjectRepository(projectId.value),
  onSuccess: async () => {
    await queryClient.invalidateQueries({ queryKey: ['projects', projectId.value] })
  },
})

const unlinkMutation = useMutation({
  mutationFn: () => unlinkProjectRepository(projectId.value),
  onSuccess: async () => {
    selectedRepo.value = ''
    await queryClient.invalidateQueries({ queryKey: ['projects', projectId.value] })
    await queryClient.invalidateQueries({ queryKey: ['github', 'repositories'] })
  },
})

const repoOptions = computed(() =>
  (repositoriesQuery.data.value ?? []).map((repo) => ({
    value: repo.fullName,
    label: repo.private ? `${repo.fullName} (private)` : repo.fullName,
  })),
)

const linkedRepository = computed(() => repositoryQuery.data.value)
</script>

<template>
  <div class="flex flex-col gap-6">
    <SectionCard :title="t('github.title')">
      <p class="text-body m-0 mb-4">{{ t('github.description') }}</p>

      <p v-if="oauthMessage" class="text-body m-0 mb-4 text-sm text-on-surface-variant">{{ oauthMessage }}</p>

      <BaseSkeleton v-if="connectionQuery.isLoading.value || repositoryQuery.isLoading.value" :lines="4" />
      <ErrorState
        v-else-if="connectionQuery.isError.value || repositoryQuery.isError.value"
        :title="t('common.retry')"
        @retry="connectionQuery.refetch(); repositoryQuery.refetch()"
      />

      <template v-else-if="linkedRepository">
        <div class="flex flex-col gap-4">
          <div class="flex flex-wrap items-center gap-2">
            <BaseIcon name="link" :size="18" class="text-primary" />
            <a
              :href="linkedRepository.htmlUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="font-medium text-primary no-underline hover:underline"
            >
              {{ linkedRepository.fullName }}
            </a>
            <StatusBadge
              :status="linkedRepository.syncStatus"
              :label="t(`github.syncStatus.${linkedRepository.syncStatus}`)"
            />
          </div>

          <p v-if="linkedRepository.lastSyncedAt" class="text-body m-0 text-sm text-on-surface-variant">
            {{ t('github.lastSynced', { date: formatDate(linkedRepository.lastSyncedAt) }) }}
          </p>
          <p v-if="linkedRepository.syncMessage" class="text-body m-0 text-sm text-danger">
            {{ linkedRepository.syncMessage }}
          </p>

          <p class="text-body m-0 text-sm text-on-surface-variant">{{ t('github.overlayHint') }}</p>

          <div class="flex flex-wrap gap-2">
            <BaseButton
              variant="secondary"
              size="sm"
              :loading="syncMutation.isPending.value"
              @click="syncMutation.mutate()"
            >
              <BaseIcon name="sync" :size="16" />
              {{ syncMutation.isPending.value ? t('github.syncing') : t('github.sync') }}
            </BaseButton>
            <BaseButton
              variant="secondary"
              size="sm"
              :loading="unlinkMutation.isPending.value"
              @click="unlinkMutation.mutate()"
            >
              {{ t('github.unlink') }}
            </BaseButton>
          </div>
        </div>
      </template>

      <template v-else>
        <div v-if="!connectionQuery.data.value?.connected" class="flex flex-col gap-3">
          <p class="text-body m-0 text-sm text-on-surface-variant">{{ t('github.connectHint') }}</p>
          <BaseButton variant="primary" :loading="connectMutation.isPending.value" @click="connectMutation.mutate()">
            <BaseIcon name="code" :size="18" />
            {{ t('github.connect') }}
          </BaseButton>
        </div>

        <div v-else class="flex flex-col gap-4">
          <p class="text-body m-0 text-sm text-success">{{ t('github.connected') }}</p>
          <BaseSkeleton v-if="repositoriesQuery.isLoading.value" :lines="3" />
          <ErrorState
            v-else-if="repositoriesQuery.isError.value"
            :title="t('common.retry')"
            @retry="repositoriesQuery.refetch()"
          />
          <template v-else>
            <BaseSelect
              id="github-repo"
              v-model="selectedRepo"
              :label="t('github.selectRepo')"
              :options="repoOptions"
              :placeholder="repoOptions.length ? t('github.selectRepo') : t('github.emptyRepos')"
            />
            <BaseButton
              variant="primary"
              :disabled="!selectedRepo"
              :loading="linkMutation.isPending.value"
              @click="linkMutation.mutate(selectedRepo)"
            >
              {{ linkMutation.isPending.value ? t('github.linking') : t('github.linkRepo') }}
            </BaseButton>
          </template>
        </div>
      </template>
    </SectionCard>
  </div>
</template>
