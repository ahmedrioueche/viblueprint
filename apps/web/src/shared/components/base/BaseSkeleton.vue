<script setup lang="ts">
interface Props {
  lines?: number
}

withDefaults(defineProps<Props>(), {
  lines: 3,
})
</script>

<template>
  <div class="flex flex-col gap-3" aria-hidden="true">
    <div
      v-for="line in lines"
      :key="line"
      class="h-4 animate-shimmer rounded-sm bg-[length:200%_100%] bg-gradient-to-r from-surface-container-high via-surface-container to-surface-container-high"
      :class="{ 'w-[85%]': line === 2, 'w-[70%]': line === 3 }"
    />
  </div>
</template>
