<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  content: string
  filename?: string
}

const props = withDefaults(defineProps<Props>(), {
  filename: 'prompt.md',
})

const { t } = useI18n()
const copied = ref(false)

async function copy(): Promise<void> {
  await navigator.clipboard.writeText(props.content)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-low">
    <div class="flex items-center justify-between gap-2 border-b border-outline-variant px-3 py-2">
      <span class="flex items-center gap-1.5 font-mono text-xs text-on-surface-variant">
        <BaseIcon name="description" :size="14" />
        {{ filename }}
      </span>
      <BaseButton variant="secondary" size="sm" @click="copy">
        <BaseIcon :name="copied ? 'check' : 'content_copy'" :size="14" />
        {{ copied ? t('common.copied') : t('common.copy') }}
      </BaseButton>
    </div>
    <pre class="m-0 max-h-64 overflow-auto p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap text-on-surface">{{ content }}</pre>
  </div>
</template>
