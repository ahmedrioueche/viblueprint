const apiBaseUrl = import.meta.env.VITE_API_BASE_URL

function resolveApiOrigin(baseUrl: string): string {
  return baseUrl.replace(/\/api\/v\d+\/?$/, '')
}

export const config = {
  apiBaseUrl,
  appName: import.meta.env.VITE_APP_NAME,
  apiOrigin: resolveApiOrigin(apiBaseUrl),
  oauth: {
    google: `${resolveApiOrigin(apiBaseUrl)}/auth/google/redirect`,
    github: `${resolveApiOrigin(apiBaseUrl)}/auth/github/redirect`,
  },
} as const
