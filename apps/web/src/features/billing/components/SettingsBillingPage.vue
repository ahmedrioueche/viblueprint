<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useMutation, useQuery } from '@tanstack/vue-query'
import { createCheckoutSession, fetchBillingPlan, sandboxUpgrade } from '@/features/billing/api'
import BaseButton from '@/shared/components/base/BaseButton.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

const { t } = useI18n()
const isDev = import.meta.env.DEV

const planQuery = useQuery({
  queryKey: ['billing', 'plan'],
  queryFn: fetchBillingPlan,
})

const checkoutMutation = useMutation({
  mutationFn: (plan: 'pro' | 'team') => createCheckoutSession(plan),
  onSuccess: (session) => {
    if (session.checkoutUrl) {
      window.location.assign(session.checkoutUrl)
    }
  },
})

const sandboxMutation = useMutation({
  mutationFn: (plan: 'pro' | 'team') => sandboxUpgrade(plan),
  onSuccess: () => planQuery.refetch(),
})

const plan = computed(() => planQuery.data.value)
</script>

<template>
  <div class="flex flex-col gap-6">
    <div>
      <h2 class="text-section-title m-0">{{ t('billing.title') }}</h2>
      <p class="text-body m-0 mt-2 text-on-surface-variant">{{ t('billing.subtitle') }}</p>
    </div>

    <BaseSkeleton v-if="planQuery.isLoading.value" :lines="4" />
    <ErrorState v-else-if="planQuery.isError.value" :title="t('common.retry')" @retry="planQuery.refetch()" />

    <div v-else-if="plan" class="rounded-xl border border-outline-variant bg-surface-container p-5">
      <p class="text-section-title m-0">{{ plan.label }}</p>
      <p class="text-body m-0 mt-2">
        {{ t('billing.projectsUsed', { used: plan.usage.projects, limit: plan.usage.projectsLimit ?? '∞' }) }}
      </p>
      <p class="text-body m-0 mt-2 text-sm text-on-surface-variant">
        {{ t('billing.exportFormats', { formats: plan.features.exportFormats.join(', ') }) }}
      </p>

      <div v-if="plan.plan === 'free'" class="mt-4 flex flex-wrap gap-2">
        <BaseButton variant="primary" :loading="checkoutMutation.isPending.value" @click="checkoutMutation.mutate('pro')">
          {{ t('billing.upgradePro') }}
        </BaseButton>
        <BaseButton
          v-if="isDev"
          variant="secondary"
          :loading="sandboxMutation.isPending.value"
          @click="sandboxMutation.mutate('pro')"
        >
          {{ t('billing.sandboxPro') }}
        </BaseButton>
      </div>
    </div>
  </div>
</template>
