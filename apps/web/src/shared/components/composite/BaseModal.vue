<script setup lang="ts">
import { onMounted, onUnmounted, watch } from 'vue'

interface Props {
  open: boolean
  title: string
  ariaLabel?: string
}

const props = defineProps<Props>()

const emit = defineEmits<{
  close: []
}>()

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.open) {
    emit('close')
  }
}

watch(
  () => props.open,
  (isOpen) => {
    document.body.style.overflow = isOpen ? 'hidden' : ''
  },
)

onMounted(() => document.addEventListener('keydown', onKeydown))
onUnmounted(() => {
  document.removeEventListener('keydown', onKeydown)
  document.body.style.overflow = ''
})
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[1000] flex items-center justify-center p-4" role="presentation">
      <button
        type="button"
        class="absolute inset-0 cursor-pointer border-none bg-black/60"
        aria-label="Close dialog"
        @click="emit('close')"
      />
      <div
        class="relative z-[1] w-full max-w-md rounded-lg border border-outline-variant bg-surface-container shadow-elevated"
        role="dialog"
        :aria-label="ariaLabel ?? title"
        aria-modal="true"
      >
        <header class="px-6 pt-5">
          <h2 class="m-0 text-lg font-semibold text-on-surface">{{ title }}</h2>
        </header>
        <div class="px-6 py-4 text-on-surface-variant">
          <slot />
        </div>
        <footer v-if="$slots.footer" class="flex justify-end gap-3 px-6 pb-6 pt-4">
          <slot name="footer" />
        </footer>
      </div>
    </div>
  </Teleport>
</template>
