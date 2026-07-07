<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, resolveAuthErrorKey } from '@/features/auth'
import BaseIconInput from '@/shared/components/base/BaseIconInput.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const router = useRouter()
const route = useRoute()
const { t } = useI18n()

const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const token = ref(typeof route.query.token === 'string' ? route.query.token : '')
const password = ref('')
const passwordConfirmation = ref('')
const error = ref('')
const loading = ref(false)

async function onSubmit(): Promise<void> {
  error.value = ''
  loading.value = true

  try {
    await authApi.resetPassword({
      email: email.value,
      token: token.value,
      password: password.value,
      passwordConfirmation: passwordConfirmation.value,
    })
    await router.push({ name: 'login', query: { reset: 'success' } })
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
        {{ t('auth.reset.title') }}
      </h2>
    </header>

    <form class="flex flex-col gap-6" @submit.prevent="onSubmit">
      <BaseIconInput
        id="email"
        v-model="email"
        :aria-label="t('auth.login.email')"
        type="email"
        icon="mail"
        required
      />
      <BaseIconInput
        id="password"
        v-model="password"
        :aria-label="t('auth.reset.password')"
        type="password"
        icon="lock"
        required
      />
      <BaseIconInput
        id="password-confirmation"
        v-model="passwordConfirmation"
        :aria-label="t('auth.reset.passwordConfirmation')"
        type="password"
        icon="lock"
        required
      />

      <p v-if="error" class="m-0 text-sm text-error" role="alert">{{ error }}</p>

      <BaseButton variant="primary" size="auth" type="submit" :loading="loading">
        {{ t('auth.reset.submit') }}
      </BaseButton>
    </form>
  </div>
</template>
