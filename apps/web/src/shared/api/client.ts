import axios, { type AxiosInstance, type AxiosRequestConfig } from 'axios'
import { config } from '@/config'
import { ApiError, type ApiResponse } from '@/shared/types/api'
import { useAuthStore } from '@/features/auth/store'

let client: AxiosInstance | null = null

function getClient(): AxiosInstance {
  if (client) {
    return client
  }

  client = axios.create({
    baseURL: config.apiBaseUrl,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })

  client.interceptors.request.use((request) => {
    const auth = useAuthStore()
    if (auth.token) {
      request.headers.Authorization = `Bearer ${auth.token}`
    }
    return request
  })

  client.interceptors.response.use(
    (response) => response,
    (error) => {
      const hasResponse = !!error.response
      const status = error.response?.status ?? 0
      const body = error.response?.data as Partial<{
        message: string
        code: string
        errors: Record<string, string[]>
      }> | undefined

      if (status === 401) {
        const auth = useAuthStore()
        auth.clearSession()
      }

      throw new ApiError(
        body?.message ?? 'Request failed',
        body?.code ?? (hasResponse ? 'UNKNOWN_ERROR' : 'NETWORK_ERROR'),
        status,
        body?.errors ?? {},
      )
    },
  )

  return client
}

export async function apiRequest<T>(
  method: 'get' | 'post' | 'put' | 'patch' | 'delete',
  url: string,
  data?: unknown,
  axiosConfig?: AxiosRequestConfig,
): Promise<T> {
  const response = await getClient().request<ApiResponse<T>>({
    method,
    url,
    data,
    ...axiosConfig,
  })

  return response.data.data
}

export async function apiRequestWithEnvelope<T>(
  method: 'get' | 'post' | 'put' | 'patch' | 'delete',
  url: string,
  axiosConfig?: AxiosRequestConfig,
): Promise<ApiResponse<T>> {
  const response = await getClient().request<ApiResponse<T>>({
    method,
    url,
    ...axiosConfig,
  })

  return response.data
}
