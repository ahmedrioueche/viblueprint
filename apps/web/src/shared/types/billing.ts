export type BillingPlan = {
  plan: string
  label: string
  status: string
  usage: {
    projects: number
    projectsLimit: number | null
  }
  features: {
    exportFormats: string[]
    githubSync: boolean
    shareLinks: boolean
    architectureReview: boolean
  }
  pricing: {
    monthlyCents: number
  }
}

export type CheckoutSession = {
  checkoutUrl: string | null
  plan: string
  mode: 'stripe' | 'manual'
}
