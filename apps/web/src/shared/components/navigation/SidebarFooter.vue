<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'

interface Props {
  collapsed?: boolean
  pinned?: boolean
}

withDefaults(defineProps<Props>(), {
  collapsed: false,
  pinned: false,
})

defineEmits<{
  togglePin: []
}>()

const { t } = useI18n()
</script>

<template>
  <div
    class="flex items-center border-t border-outline-variant px-2 py-2"
    :class="collapsed ? 'justify-center' : 'justify-between'"
  >
    <button
      type="button"
      class="flex items-center justify-center rounded-lg text-on-surface-variant transition hover:bg-surface-container-high hover:text-on-surface"
      :class="collapsed ? 'size-10' : 'size-9'"
      :aria-label="pinned ? t('nav.unpinSidebar') : t('nav.pinSidebar')"
      :title="pinned ? t('nav.unpinSidebar') : t('nav.pinSidebar')"
      @click="$emit('togglePin')"
    >
      <BaseIcon :name="pinned ? 'push_pin' : 'push_pin'" :size="18" :filled="pinned" />
    </button>
    <span v-if="!collapsed" class="truncate pe-2 text-xs text-on-surface-variant">
      {{ pinned ? t('nav.pinned') : t('nav.expandOnHover') }}
    </span>
  </div>
</template>
