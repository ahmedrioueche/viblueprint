<script setup lang="ts">
import { ref } from 'vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

export interface AccordionSection {
  key: string
  title: string
  content: string
}

interface Props {
  sections: AccordionSection[]
  defaultOpen?: string
}

const props = withDefaults(defineProps<Props>(), {
  defaultOpen: undefined,
})

const openKey = ref(props.defaultOpen ?? props.sections[0]?.key ?? '')

function toggle(key: string): void {
  openKey.value = openKey.value === key ? '' : key
}
</script>

<template>
  <div class="flex flex-col gap-2">
    <div
      v-for="section in sections"
      :key="section.key"
      class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-low"
    >
      <button
        type="button"
        class="flex w-full items-center justify-between gap-3 px-3.5 py-3 text-left transition hover:bg-surface-container-high"
        :aria-expanded="openKey === section.key"
        @click="toggle(section.key)"
      >
        <span class="text-section-title">{{ section.title }}</span>
        <BaseIcon
          name="expand_more"
          :size="20"
          class="shrink-0 text-on-surface-variant transition-transform duration-200"
          :class="{ 'rotate-180': openKey === section.key }"
        />
      </button>
      <div
        v-show="openKey === section.key"
        class="border-t border-outline-variant px-3.5 py-3"
      >
        <p class="text-body m-0">{{ section.content }}</p>
      </div>
    </div>
  </div>
</template>
