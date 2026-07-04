<script setup lang="ts">
import { Handle, Position } from '@vue-flow/core'

interface NodeData {
  label: string
  category: string
  progress: string
  color: string
  selected?: boolean
  highlighted?: boolean
}

interface Props {
  data: NodeData
}

defineProps<Props>()
</script>

<template>
  <div
    class="min-w-36 rounded-md border-2 bg-surface-container p-3 shadow-soft"
    :class="{
      'ring-2 ring-primary': data.selected,
      'ring-2 ring-warning': data.highlighted && !data.selected,
    }"
    :style="{ borderColor: data.color }"
  >
    <Handle type="target" :position="Position.Left" />
    <div class="text-[0.6875rem] uppercase text-on-surface-variant">{{ data.category }}</div>
    <div class="mt-1 text-sm font-semibold text-on-surface">{{ data.label }}</div>
    <div class="mt-2 text-xs capitalize text-on-surface-variant">{{ data.progress.replace('_', ' ') }}</div>
    <Handle type="source" :position="Position.Right" />
  </div>
</template>
