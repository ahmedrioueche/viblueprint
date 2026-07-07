<script setup lang="ts">
import { computed } from 'vue'
import { Handle, Position } from '@vue-flow/core'
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import { progressStyles, repoStatusStyles } from '@/features/graph/constants'

interface NodeData {
  label: string
  category: string
  progress: string
  repoStatus?: string | null
  color: string
  icon: string
  selected?: boolean
  highlighted?: boolean
}

interface Props {
  data: NodeData
}

const props = defineProps<Props>()
const { t } = useI18n()

const progressClass = computed(() => progressStyles[props.data.progress] ?? progressStyles.not_started)
const repoStatusClass = computed(() =>
  props.data.repoStatus ? repoStatusStyles[props.data.repoStatus]?.badge : null,
)
</script>

<template>
  <div
    class="graph-node min-w-[10.5rem] max-w-[13rem] rounded-xl border bg-surface-container p-3.5 shadow-soft transition-shadow duration-200"
    :class="{
      'graph-node--selected border-primary shadow-[0_0_0_1px_var(--color-primary),0_8px_24px_color-mix(in_srgb,var(--color-primary)_20%,transparent)]':
        data.selected,
      'graph-node--highlighted border-warning shadow-[0_0_0_1px_var(--color-warning),0_4px_16px_rgb(251_191_36/0.15)]':
        data.highlighted && !data.selected,
    }"
    :style="!data.selected && !data.highlighted ? { borderColor: data.color } : undefined"
  >
    <Handle type="target" :position="Position.Left" class="graph-handle" />
    <Handle type="source" :position="Position.Right" class="graph-handle" />

    <div class="mb-2.5 flex items-center justify-between gap-2">
      <div class="flex min-w-0 items-center gap-1.5">
        <span
          class="flex size-6 shrink-0 items-center justify-center rounded-md"
          :style="{ backgroundColor: `color-mix(in srgb, ${data.color} 18%, transparent)`, color: data.color }"
        >
          <BaseIcon :name="data.icon" :size="14" />
        </span>
        <span class="truncate text-[0.6875rem] font-medium capitalize text-on-surface-variant">
          {{ data.category }}
        </span>
      </div>
      <span
        class="size-2 shrink-0 rounded-full ring-2 ring-surface-container"
        :class="progressClass.dot"
        :title="t(`graph.progress.${data.progress}`)"
      />
    </div>

    <div class="truncate text-sm font-semibold text-on-surface">{{ data.label }}</div>
    <div class="mt-1.5 flex flex-wrap items-center gap-2">
      <span class="text-xs font-medium capitalize" :class="progressClass.label">
        {{ t(`graph.progress.${data.progress}`) }}
      </span>
      <span
        v-if="data.repoStatus"
        class="rounded-full px-2 py-0.5 text-[0.625rem] font-semibold"
        :class="repoStatusClass"
      >
        {{ t(`github.repoStatus.${data.repoStatus}`) }}
      </span>
    </div>
  </div>
</template>

<style scoped>
.graph-handle {
  width: 7px;
  height: 7px;
  background: var(--color-outline);
  border: 2px solid var(--color-surface-container);
}
</style>
