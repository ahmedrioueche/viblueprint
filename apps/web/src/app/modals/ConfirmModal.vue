<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import BaseModal from '@/shared/components/composite/BaseModal.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import { useModalStore } from '@/shared/stores/useModalStore'

interface Props {
  title: string
  message: string
  confirmLabel?: string
  cancelLabel?: string
  variant?: 'danger' | 'primary'
  onResolve?: (value: boolean) => void
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
})

const { t } = useI18n()
const modalStore = useModalStore()

function resolve(value: boolean): void {
  props.onResolve?.(value)
  modalStore.close()
}
</script>

<template>
  <BaseModal
    :open="true"
    :title="title"
    @close="resolve(false)"
  >
    <p>{{ message }}</p>
    <template #footer>
      <BaseButton variant="secondary" @click="resolve(false)">
        {{ cancelLabel ?? t('common.cancel') }}
      </BaseButton>
      <BaseButton :variant="variant" @click="resolve(true)">
        {{ confirmLabel ?? t('common.confirm') }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
