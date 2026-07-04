<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, useAuthStore } from '@/features/auth'
import BaseIconInput from '@/shared/components/base/BaseIconInput.vue'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseIcon from '@/shared/components/base/BaseIcon.vue'
import AuthDivider from '@/shared/components/composite/AuthDivider.vue'
import SocialAuthButton from '@/shared/components/composite/SocialAuthButton.vue'
import { ApiError } from '@/shared/types/api'

const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const agreedToTerms = ref(false)
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})
const loading = ref(false)
const oauthLoading = ref<'google' | 'github' | null>(null)

async function onSubmit(): Promise<void> {
  if (!agreedToTerms.value) return
  error.value = ''
  fieldErrors.value = {}
  loading.value = true

  try {
    const result = await authApi.register({
      name: name.value,
      email: email.value,
      password: password.value,
      passwordConfirmation: passwordConfirmation.value,
    })
    auth.setSession(result.user, result.token)
    await router.push({ name: 'onboarding' })
  } catch (err) {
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
          {{ t('auth.register.title') }}
        </h2>
        <p class="m-0 text-[0.9375rem] leading-relaxed text-on-surface-variant">
          {{ t('auth.register.subtitle') }}
        </p>
      </header>

      <form class="flex flex-col gap-6" @submit.prevent="onSubmit">
        <div class="flex flex-col gap-[1.125rem]">
          <BaseIconInput
            id="name"
            v-model="name"
            :aria-label="t('auth.register.name')"
            icon="person"
            :placeholder="t('auth.register.namePlaceholder')"
            required
            :error="fieldErrors.name"
          />
          <BaseIconInput
            id="email"
            v-model="email"
            :aria-label="t('auth.register.email')"
            type="email"
            icon="mail"
            :placeholder="t('auth.register.emailPlaceholder')"
            required
            :error="fieldErrors.email"
          />
          <BaseIconInput
            id="password"
            v-model="password"
            :aria-label="t('auth.register.password')"
            type="password"
            icon="lock"
            :placeholder="t('auth.register.passwordPlaceholder')"
            required
            :error="fieldErrors.password"
          />
          <BaseIconInput
            id="passwordConfirmation"
            v-model="passwordConfirmation"
            :aria-label="t('auth.register.passwordConfirmation')"
            type="password"
            icon="lock"
            :placeholder="t('auth.register.passwordConfirmationPlaceholder')"
            required
            :error="fieldErrors.password_confirmation ?? fieldErrors.passwordConfirmation"
          />
        </div>

        <p v-if="error" class="m-0 text-sm text-error" role="alert">{{ error }}</p>

        <label class="flex cursor-pointer items-start gap-3 text-[0.9375rem] text-on-surface-variant">
          <input
            v-model="agreedToTerms"
            type="checkbox"
            class="mt-0.5 size-[1.125rem] shrink-0 cursor-pointer rounded-sm accent-primary"
          />
          <span>
            {{ t('auth.register.termsPrefix') }}
            <a class="font-semibold text-primary no-underline hover:underline" href="#">
              {{ t('auth.register.termsLink') }}
            </a>
          </span>
        </label>

        <BaseButton
          variant="primary"
          size="auth"
          type="submit"
          :loading="loading"
          :disabled="!agreedToTerms"
        >
          {{ loading ? t('auth.register.submitting') : t('auth.register.submit') }}
          <BaseIcon v-if="!loading" name="arrow_forward" :size="18" />
        </BaseButton>

        <AuthDivider :label="t('auth.register.oauthDivider')" />

        <div class="flex flex-col gap-2.5">
          <SocialAuthButton
            provider="google"
            :label="t('auth.register.google')"
            :loading="oauthLoading === 'google'"
            :disabled="oauthLoading !== null"
            @click="onOAuth('google')"
          />
          <SocialAuthButton
            provider="github"
            :label="t('auth.register.github')"
            :loading="oauthLoading === 'github'"
            :disabled="oauthLoading !== null"
            @click="onOAuth('github')"
          />
        </div>
      </form>

      <p class="mt-7 text-center text-[0.9375rem] text-on-surface-variant">
        {{ t('auth.register.hasAccount') }}
        <RouterLink class="ml-1 font-semibold text-primary no-underline hover:underline" to="/login">
          {{ t('auth.register.loginLink') }}
        </RouterLink>
      </p>
    </div>
  </div>
</template>
