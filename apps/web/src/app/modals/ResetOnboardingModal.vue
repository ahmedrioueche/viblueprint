<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import BaseModal from '@/shared/components/composite/BaseModal.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import { useModalStore } from '@/shared/stores/useModalStore'

interface Props {
  onConfirm: () => void | Promise<void>
}

const props = defineProps<Props>()
const { t } = useI18n()
const modalStore = useModalStore()
const loading = ref(false)

async function confirm(): Promise<void> {
  loading.value = true
  try {
    await props.onConfirm()
    modalStore.close()
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <BaseModal
    :open="true"
    :title="t('onboarding.reset.title')"
    @close="modalStore.close()"
  >
    <p>{{ t('onboarding.reset.message') }}</p>
    <template #footer>
      <BaseButton variant="secondary" @click="modalStore.close()">
        {{ t('common.cancel') }}
      </BaseButton>
      <BaseButton variant="danger" :loading="loading" @click="confirm">
        {{ t('onboarding.reset.confirm') }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
