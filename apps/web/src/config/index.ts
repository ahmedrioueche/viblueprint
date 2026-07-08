const DEFAULT_DEV_API_BASE_URL = 'http://localhost:8000/api/v1'
const DEFAULT_PROD_API_BASE_URL = '/api/v1'
const DEFAULT_APP_NAME = 'ViBlueprint'

function resolveApiBaseUrl(): string {
  const configured = import.meta.env.VITE_API_BASE_URL?.trim()
  if (configured) {
    return configured
  }

  return import.meta.env.DEV ? DEFAULT_DEV_API_BASE_URL : DEFAULT_PROD_API_BASE_URL
}

function resolveApiOrigin(baseUrl: string): string {
  if (baseUrl.startsWith('/')) {
    return typeof window !== 'undefined' ? window.location.origin : ''
  }

  return baseUrl.replace(/\/api\/v\d+\/?$/, '')
}

const apiBaseUrl = resolveApiBaseUrl()

if (import.meta.env.PROD && !import.meta.env.VITE_API_BASE_URL?.trim()) {
  console.warn(
    '[ViBlueprint] VITE_API_BASE_URL is not set. Using /api/v1 on this host. Set VITE_API_BASE_URL in your host (e.g. Vercel) to your backend URL.',
  )
}

export const config = {
  apiBaseUrl,
  appName: import.meta.env.VITE_APP_NAME?.trim() || DEFAULT_APP_NAME,
  get apiOrigin(): string {
    return resolveApiOrigin(apiBaseUrl)
  },
  get oauth() {
    const origin = resolveApiOrigin(apiBaseUrl)
    return {
      google: `${origin}/auth/google/redirect`,
      github: `${origin}/auth/github/redirect`,
    }
  },
} as const
