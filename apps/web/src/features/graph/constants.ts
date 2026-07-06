export const categoryColors: Record<string, string> = {
  frontend: 'var(--color-category-frontend)',
  backend: 'var(--color-category-backend)',
  database: 'var(--color-category-database)',
  infrastructure: 'var(--color-category-infrastructure)',
}

export const categoryIcons: Record<string, string> = {
  frontend: 'web',
  backend: 'dns',
  database: 'database',
  infrastructure: 'cloud',
}

export const legendCategories = [
  { value: 'frontend', labelKey: 'graph.legend.frontend' },
  { value: 'backend', labelKey: 'graph.legend.backend' },
  { value: 'database', labelKey: 'graph.legend.database' },
  { value: 'infrastructure', labelKey: 'graph.legend.infrastructure' },
] as const

export const progressStyles: Record<string, { dot: string; label: string }> = {
  not_started: { dot: 'bg-outline-variant', label: 'text-on-surface-variant' },
  in_progress: { dot: 'bg-warning', label: 'text-warning' },
  completed: { dot: 'bg-success', label: 'text-success' },
}
