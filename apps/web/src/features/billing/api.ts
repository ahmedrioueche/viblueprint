import { apiRequest } from '@/shared/api/client'
import type { BillingPlan, CheckoutSession } from '@/shared/types/billing'

export function fetchBillingPlan(): Promise<BillingPlan> {
  return apiRequest<BillingPlan>('get', '/billing/plan')
}

export function createCheckoutSession(plan: 'pro' | 'team'): Promise<CheckoutSession> {
  return apiRequest<CheckoutSession>('post', '/billing/checkout', { plan })
}

export function sandboxUpgrade(plan: 'pro' | 'team'): Promise<{ message: string }> {
  return apiRequest<{ message: string }>('post', '/billing/sandbox-upgrade', { plan })
}
