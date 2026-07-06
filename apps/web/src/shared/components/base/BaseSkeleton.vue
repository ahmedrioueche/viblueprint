<script setup lang="ts">
interface Props {
  variant?: 'lines' | 'page' | 'canvas'
  lines?: number
}

withDefaults(defineProps<Props>(), {
  variant: 'lines',
  lines: 3,
})
</script>

<template>
  <div v-if="variant === 'canvas'" class="absolute inset-0 flex flex-col items-center justify-center gap-4" aria-hidden="true">
    <div class="shimmer-block size-14 rounded-full" />
    <div class="shimmer-block h-4 w-36" />
    <div class="shimmer-block h-3 w-52 opacity-70" />
  </div>

  <div v-else-if="variant === 'page'" class="flex flex-col gap-6" aria-hidden="true">
    <div class="flex flex-col gap-2">
      <div class="shimmer-block h-8 w-48" />
      <div class="shimmer-block h-4 w-72 opacity-80" />
    </div>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-4">
      <div v-for="n in 4" :key="n" class="shimmer-block h-36 rounded-xl" />
    </div>
  </div>

  <div v-else class="flex flex-col gap-3" aria-hidden="true">
    <div
      v-for="line in lines"
      :key="line"
      class="shimmer-block h-4"
      :class="{ 'w-[85%]': line === 2 && lines >= 2, 'w-[70%]': line === 3 && lines >= 3 }"
    />
  </div>
</template>
