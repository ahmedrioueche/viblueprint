<script setup lang="ts">
import { computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { categoryIcons } from '@/features/graph/constants'
import type { DemoSystemDetail } from '@/features/demo/types'
import BaseBadge from '@/shared/components/base/BaseBadge.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import ContentAccordion from '@/shared/components/composite/ContentAccordion.vue'
import PromptBlock from '@/shared/components/composite/PromptBlock.vue'
import StatusBadge from '@/shared/components/composite/StatusBadge.vue'

interface Props {
  system: DemoSystemDetail
}

const props = defineProps<Props>()

const emit = defineEmits<{
  close: []
  neighbors: [ids: number[]]
  selectSystem: [id: number]
}>()

const { t } = useI18n()

watch(
  () => props.system,
  (system) => {
    emit('neighbors', system.neighborIds)
  },
  { immediate: true },
)

const learningSections = computed(() => [
  { key: 'what', title: t('systems.panel.what'), content: props.system.what },
  { key: 'why', title: t('systems.panel.why'), content: props.system.why },
  { key: 'when', title: t('systems.panel.when'), content: props.system.when },
  { key: 'connections', title: t('systems.panel.connections'), content: props.system.connections },
  { key: 'implementation', title: t('systems.panel.implementation'), content: props.system.implementation },
])

const categoryIcon = computed(() => categoryIcons[props.system.category] ?? 'hub')
</script>

<template>
  <aside
    class="absolute inset-y-0 right-0 z-10 flex h-full w-[min(26rem,100%)] flex-col border-l border-outline-variant bg-surface-container shadow-elevated"
    role="complementary"
    :aria-label="system.name"
  >
    <header class="flex shrink-0 items-start justify-between gap-3 border-b border-outline-variant p-4">
      <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2">
          <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary">
            <BaseIcon :name="categoryIcon" :size="18" />
          </span>
          <h2 class="text-content-heading m-0 truncate">{{ system.name }}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <BaseBadge variant="primary">{{ system.category }}</BaseBadge>
          <StatusBadge :status="system.progress.status" />
        </div>
      </div>
      <button
        type="button"
        class="flex size-8 shrink-0 items-center justify-center rounded-md text-on-surface-variant transition hover:bg-surface-container-high hover:text-on-surface"
        :aria-label="t('common.cancel')"
        @click="emit('close')"
      >
        <BaseIcon name="close" :size="20" />
      </button>
    </header>

    <div class="flex flex-1 flex-col gap-5 overflow-auto p-4">
      <ContentAccordion :sections="learningSections" default-open="what" />

      <section v-if="system.dependencies.length">
        <h3 class="text-section-title mb-2">{{ t('systems.panel.dependencies') }}</h3>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="dep in system.dependencies"
            :key="dep.id"
            type="button"
            class="rounded-full border border-outline-variant bg-surface-container-high px-3 py-1.5 text-sm text-primary transition hover:border-primary"
            @click="emit('selectSystem', dep.id)"
          >
            {{ dep.name }}
          </button>
        </div>
      </section>

      <section v-if="system.samplePrompt" class="flex flex-col gap-3">
        <h3 class="text-section-title m-0">{{ t('demo.panel.samplePrompt') }}</h3>
        <p class="text-body m-0 text-xs text-on-surface-variant">{{ t('demo.panel.samplePromptHint') }}</p>
        <PromptBlock :content="system.samplePrompt" />
      </section>

      <p class="text-body m-0 rounded-lg border border-dashed border-outline-variant bg-surface-container-high px-3 py-2 text-xs text-on-surface-variant">
        {{ t('demo.panel.readOnlyNotice') }}
      </p>
    </div>
  </aside>
</template>
