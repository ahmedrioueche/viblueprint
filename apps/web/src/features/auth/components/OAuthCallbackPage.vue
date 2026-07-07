<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { authApi, useAuthStore } from '@/features/auth'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()

const error = ref('')

onMounted(async () => {
  const token = route.query.token

  if (typeof token !== 'string' || token === '') {
    error.value = t('auth.errors.generic')
    await router.replace({ name: 'login', query: { oauth: 'failed' } })
    return
  }

  auth.setAuthenticating()
  auth.token = token

  try {
    const user = await authApi.fetchMe()
    auth.setSession(user, token)

    if (user.onboardingStatus !== 'completed') {
      await router.replace({ name: 'onboarding' })
      return
    }

    await router.replace({ name: 'dashboard' })
  } catch {
    auth.clearSession()
    error.value = t('auth.errors.generic')
    await router.replace({ name: 'login', query: { oauth: 'failed' } })
  }
})
</script>

<template>
  <div class="flex w-full max-w-[26rem] flex-col items-center justify-center gap-4 py-8">
    <BaseSkeleton variant="page" />
    <p class="m-0 text-sm text-on-surface-variant">{{ t('auth.oauth.completing') }}</p>
    <p v-if="error" class="m-0 text-sm text-error" role="alert">{{ error }}</p>
  </div>
</template>
