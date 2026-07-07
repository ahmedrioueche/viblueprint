<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useQuery } from '@tanstack/vue-query'
import { fetchTemplates } from '@/features/templates'
import TemplateCard from '@/features/templates/components/TemplateCard.vue'
import BaseSkeleton from '@/shared/components/base/BaseSkeleton.vue'
import ErrorState from '@/shared/components/composite/ErrorState.vue'

interface Props {
  selectedSlug?: string
}

defineProps<Props>()

const emit = defineEmits<{
  select: [slug: string]
}>()

const { t } = useI18n()

const templatesQuery = useQuery({
  queryKey: ['templates'],
  queryFn: fetchTemplates,
  staleTime: 1000 * 60 * 10,
})

const templates = computed(() => templatesQuery.data.value ?? [])
</script>

<template>
  <div>
    <BaseSkeleton v-if="templatesQuery.isLoading.value" :lines="4" />
    <ErrorState
      v-else-if="templatesQuery.isError.value"
      :title="t('common.retry')"
      @retry="templatesQuery.refetch()"
    />
    <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <TemplateCard
        v-for="template in templates"
        :key="template.slug"
        :template="template"
        :selected="selectedSlug === template.slug"
        @select="emit('select', template.slug)"
      />
    </div>
  </div>
</template>
