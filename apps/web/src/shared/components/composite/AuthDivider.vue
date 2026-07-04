<script setup lang="ts">
interface Props {
  label?: string
}

defineProps<Props>()
</script>

<template>
  <div class="flex items-center gap-4 py-1">
    <div class="h-px flex-1 bg-gradient-to-r from-transparent via-outline-variant to-transparent" />
    <span v-if="label" class="whitespace-nowrap text-[0.8125rem] font-medium text-outline">{{ label }}</span>
    <div class="h-px flex-1 bg-gradient-to-r from-transparent via-outline-variant to-transparent" />
  </div>
</template>
