<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { projectsApi } from '@/features/projects'
import PageHeader from '@/shared/components/composite/PageHeader.vue'
import SectionCard from '@/shared/components/composite/SectionCard.vue'
import StatCard from '@/shared/components/composite/StatCard.vue'
import StackChip from '@/shared/components/composite/StackChip.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()

const projectId = computed(() => Number(route.params.id))
const fromBlueprintId = computed(() => Number(route.query.from))
const toBlueprintId = computed(() => Number(route.query.to))

const compareQuery = useQuery({
  queryKey: computed(() => ['projects', projectId.value, 'blueprints', 'compare', fromBlueprintId.value, toBlueprintId.value]),
  queryFn: () => projectsApi.fetchBlueprintCompare(projectId.value, fromBlueprintId.value, toBlueprintId.value),
  enabled: computed(
    () => projectId.value > 0 && fromBlueprintId.value > 0 && toBlueprintId.value > 0,
  ),
})

const comparison = computed(() => compareQuery.data.value)

function fieldLabel(field: string): string {
  return t(`project.blueprints.diff.fields.${field}`, field)
}
</script>

<template>
  <div class="flex h-full flex-col overflow-auto px-8 py-8">
    <PageHeader
      :title="t('project.blueprints.diff.title')"
      :subtitle="
        comparison
          ? t('project.blueprints.diff.subtitle', {
              from: comparison.from.version,
              to: comparison.to.version,
            })
          : t('project.blueprints.subtitle')
      "
    >
      <template #actions>
        <BaseButton
          variant="secondary"
          @click="router.push({ name: 'project-blueprints', params: { id: projectId } })"
        >
          {{ t('project.blueprints.diff.back') }}
        </BaseButton>
      </template>
    </PageHeader>

    <BaseSkeleton v-if="compareQuery.isLoading.value" variant="page" />
    <ErrorState
      v-else-if="compareQuery.isError.value"
      :title="t('common.retry')"
      @retry="compareQuery.refetch()"
    />

    <template v-else-if="comparison">
      <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        <StatCard icon="add_circle" :label="t('project.blueprints.diff.added')" :value="comparison.summary.addedCount" />
        <StatCard icon="remove_circle" :label="t('project.blueprints.diff.removed')" :value="comparison.summary.removedCount" />
        <StatCard icon="edit" :label="t('project.blueprints.diff.changed')" :value="comparison.summary.changedCount" />
        <StatCard icon="check_circle" :label="t('project.blueprints.diff.unchanged')" :value="comparison.summary.unchangedCount" />
      </div>

      <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <SectionCard :title="t('project.blueprints.diff.added')">
          <ul v-if="comparison.added.length" class="m-0 flex list-none flex-col gap-3 p-0">
            <li
              v-for="system in comparison.added"
              :key="system.slug"
              class="rounded-lg border border-success/30 bg-success/5 px-3 py-2"
            >
              <p class="m-0 text-sm font-semibold text-on-surface">{{ system.name }}</p>
              <StackChip icon="category" :label="system.category" class="mt-2" />
            </li>
          </ul>
          <p v-else class="text-body m-0">{{ t('project.blueprints.diff.none') }}</p>
        </SectionCard>

        <SectionCard :title="t('project.blueprints.diff.removed')">
          <ul v-if="comparison.removed.length" class="m-0 flex list-none flex-col gap-3 p-0">
            <li
              v-for="system in comparison.removed"
              :key="system.slug"
              class="rounded-lg border border-danger/30 bg-danger/5 px-3 py-2"
            >
              <p class="m-0 text-sm font-semibold text-on-surface">{{ system.name }}</p>
              <StackChip icon="category" :label="system.category" class="mt-2" />
            </li>
          </ul>
          <p v-else class="text-body m-0">{{ t('project.blueprints.diff.none') }}</p>
        </SectionCard>

        <SectionCard :title="t('project.blueprints.diff.changed')">
          <ul v-if="comparison.changed.length" class="m-0 flex list-none flex-col gap-3 p-0">
            <li
              v-for="system in comparison.changed"
              :key="system.slug"
              class="rounded-lg border border-warning/30 bg-warning/5 px-3 py-2"
            >
              <p class="m-0 text-sm font-semibold text-on-surface">{{ system.name }}</p>
              <div class="mt-2 flex flex-wrap gap-1.5">
                <StackChip
                  v-for="field in system.changedFields"
                  :key="field"
                  icon="edit"
                  :label="fieldLabel(field)"
                />
              </div>
            </li>
          </ul>
          <p v-else class="text-body m-0">{{ t('project.blueprints.diff.none') }}</p>
        </SectionCard>
      </div>

      <SectionCard v-if="comparison.unchanged.length" class="mt-6" :title="t('project.blueprints.diff.unchanged')">
        <div class="flex flex-wrap gap-2">
          <StackChip
            v-for="system in comparison.unchanged"
            :key="system.slug"
            icon="check_circle"
            :label="system.name"
          />
        </div>
      </SectionCard>
    </template>
  </div>
</template>
