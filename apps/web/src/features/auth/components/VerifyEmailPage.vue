<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { apiRequest } from '@/shared/api/client'
import { authApi, useAuthStore } from '@/features/auth'
import BaseButton from '@/shared/components/base/BaseButton.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()

const message = ref('')
const loading = ref(false)

onMounted(async () => {
  loading.value = true
  try {
    const id = route.query.id
    const hash = route.query.hash
    const expires = route.query.expires
    const signature = route.query.signature

    if (!id || !hash || !expires || !signature) {
      message.value = t('auth.verify.invalid')
      return
    }

    await apiRequest('get', `/auth/email/verify/${id}/${hash}`, undefined, {
      params: {
        expires: String(expires),
        signature: String(signature),
      },
    })

    if (auth.isAuthenticated && auth.token) {
      const user = await authApi.fetchMe()
      auth.setUser(user)
    }

    message.value = t('auth.verify.success')
    setTimeout(() => router.push({ name: 'dashboard' }), 1500)
  } catch {
    message.value = t('auth.verify.invalid')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="flex w-full max-w-[26rem] flex-col justify-center gap-4">
    <h2 class="m-0 text-[1.75rem] font-bold text-on-surface">{{ t('auth.verify.title') }}</h2>
    <p v-if="loading" class="text-sm text-on-surface-variant">{{ t('common.loading') }}</p>
    <p v-else class="text-sm text-on-surface">{{ message }}</p>
    <BaseButton v-if="!loading && message" variant="secondary" @click="router.push({ name: 'login' })">
      {{ t('auth.verify.backToLogin') }}
    </BaseButton>
  </div>
</template>
