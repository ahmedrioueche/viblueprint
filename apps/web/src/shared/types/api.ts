export interface ApiResponse<T> {
  data: T
  meta: Record<string, unknown>
  links: Record<string, unknown>
}

export interface ApiErrorBody {
  message: string
  errors: Record<string, string[]>
  code: string
}

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly code: string,
    public readonly status: number,
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

export interface PaginationMeta {
  currentPage: number
  perPage: number
  total: number
  lastPage: number
}
