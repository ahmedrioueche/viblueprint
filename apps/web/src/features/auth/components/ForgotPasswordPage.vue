<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, resolveAuthErrorKey } from '@/features/auth'
import BaseIconInput from '@/shared/components/base/BaseIconInput.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const router = useRouter()
const { t } = useI18n()

const email = ref('')
const message = ref('')
const error = ref('')
const loading = ref(false)

async function onSubmit(): Promise<void> {
  error.value = ''
  message.value = ''
  loading.value = true

  try {
    const result = await authApi.forgotPassword(email.value)
    message.value = result.message
  } catch (err) {
    error.value = t(resolveAuthErrorKey(err, 'login'))
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex w-full max-w-[26rem] flex-col justify-center">
    <header class="mb-8">
      <h2 class="m-0 text-[1.75rem] font-bold tracking-[-0.03em] text-on-surface">
        {{ t('auth.forgot.title') }}
      </h2>
      <p class="mt-2 text-sm text-on-surface-variant">{{ t('auth.forgot.subtitle') }}</p>
    </header>

    <form class="flex flex-col gap-6" @submit.prevent="onSubmit">
      <BaseIconInput
        id="email"
        v-model="email"
        :aria-label="t('auth.login.email')"
        type="email"
        icon="mail"
        :placeholder="t('auth.login.emailPlaceholder')"
        required
      />

      <p v-if="error" class="m-0 text-sm text-error" role="alert">{{ error }}</p>
      <p v-if="message" class="m-0 text-sm text-success" role="status">{{ message }}</p>

      <BaseButton variant="primary" size="auth" type="submit" :loading="loading">
        {{ t('auth.forgot.submit') }}
      </BaseButton>

      <BaseButton variant="secondary" type="button" @click="router.push({ name: 'login' })">
        {{ t('auth.forgot.backToLogin') }}
      </BaseButton>
    </form>
  </div>
</template>
