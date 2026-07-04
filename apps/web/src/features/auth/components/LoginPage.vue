<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, useAuthStore } from '@/features/auth'
import BaseIconInput from '@/shared/components/base/BaseIconInput.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import AuthDivider from '@/shared/components/composite/AuthDivider.vue'
import SocialAuthButton from '@/shared/components/composite/SocialAuthButton.vue'
import { ApiError } from '@/shared/types/api'

const router = useRouter()
const route = useRoute()
const { t } = useI18n()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})
const loading = ref(false)
const oauthLoading = ref<'google' | 'github' | null>(null)

async function onSubmit(): Promise<void> {
  error.value = ''
  fieldErrors.value = {}
  loading.value = true
  auth.setAuthenticating()

  try {
    const result = await authApi.login({ email: email.value, password: password.value })
    auth.setSession(result.user, result.token)

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null
    if (redirect) {
      await router.push(redirect)
      return
    }

    if (result.user.onboardingStatus !== 'completed') {
      await router.push({ name: 'onboarding' })
      return
    }

    await router.push({ name: 'projects' })
  } catch (err) {
    auth.clearSession()
    if (err instanceof ApiError) {
      error.value = err.message
      fieldErrors.value = Object.fromEntries(
        Object.entries(err.errors).map(([key, messages]) => [key, messages[0] ?? '']),
      )
    } else {
      error.value = t('common.retry')
    }
  } finally {
    loading.value = false
  }
}

function onOAuth(provider: 'google' | 'github'): void {
  oauthLoading.value = provider
  authApi.redirectToOAuth(provider)
}
</script>

<template>
  <div class="flex w-full max-w-[26rem] flex-col justify-center">
    <div class="mb-10 text-center min-[900px]:hidden">
      <h1 class="m-0 text-[1.75rem] font-extrabold tracking-[-0.03em] text-primary">
        {{ t('auth.branding.title') }}
      </h1>
      <p class="mt-2 whitespace-pre-line text-[0.9375rem] leading-relaxed text-on-surface-variant">
        {{ t('auth.branding.taglineShort') }}
      </p>
    </div>

    <div class="w-full">
      <header class="mb-8">
        <h2 class="mb-2 text-[1.75rem] font-bold tracking-[-0.03em] text-on-surface">
          {{ t('auth.login.title') }}
        </h2>
        <p class="m-0 text-[0.9375rem] leading-relaxed text-on-surface-variant">
          {{ t('auth.login.subtitle') }}
        </p>
      </header>

      <form class="flex flex-col gap-6" @submit.prevent="onSubmit">
        <div class="flex flex-col gap-[1.125rem]">
          <BaseIconInput
            id="email"
            v-model="email"
            :aria-label="t('auth.login.email')"
            type="email"
            icon="mail"
            :placeholder="t('auth.login.emailPlaceholder')"
            required
            :error="fieldErrors.email"
          />
          <div class="flex flex-col gap-2">
            <BaseIconInput
              id="password"
              v-model="password"
              :aria-label="t('auth.login.password')"
              type="password"
              icon="lock"
              :placeholder="t('auth.login.passwordPlaceholder')"
              required
              :error="fieldErrors.password"
            />
            <a
              class="self-end text-[0.8125rem] font-medium text-primary no-underline transition hover:underline hover:opacity-85"
              href="#"
            >
              {{ t('auth.login.forgot') }}
            </a>
          </div>
        </div>

        <p v-if="error" class="m-0 text-sm text-error" role="alert">{{ error }}</p>

        <BaseButton variant="primary" size="auth" type="submit" :loading="loading">
          {{ loading ? t('auth.login.submitting') : t('auth.login.submit') }}
          <BaseIcon v-if="!loading" name="arrow_forward" :size="18" />
        </BaseButton>

        <AuthDivider :label="t('auth.login.oauthDivider')" />

        <div class="flex flex-col gap-2.5">
          <SocialAuthButton
            provider="google"
            :label="t('auth.login.google')"
            :loading="oauthLoading === 'google'"
            :disabled="oauthLoading !== null"
            @click="onOAuth('google')"
          />
          <SocialAuthButton
            provider="github"
            :label="t('auth.login.github')"
            :loading="oauthLoading === 'github'"
            :disabled="oauthLoading !== null"
            @click="onOAuth('github')"
          />
        </div>
      </form>

      <p class="mt-7 text-center text-[0.9375rem] text-on-surface-variant">
        {{ t('auth.login.noAccount') }}
        <RouterLink class="ml-1 font-semibold text-primary no-underline hover:underline" to="/register">
          {{ t('auth.login.registerLink') }}
        </RouterLink>
      </p>
    </div>
  </div>
</template>
