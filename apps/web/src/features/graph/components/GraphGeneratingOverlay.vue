<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import BlueprintGeneratingView from '@/shared/components/composite/BlueprintGeneratingView.vue'

const { t } = useI18n()

const steps = computed(() => [
  t('graph.generating.steps.analyzing'),
  t('graph.generating.steps.mapping'),
  t('graph.generating.steps.drawing'),
])
</script>

<template>
  <BlueprintGeneratingView
    :title="t('graph.generating.title')"
    :subtitle="t('graph.generating.subtitle')"
    :steps="steps"
  />
</template>
