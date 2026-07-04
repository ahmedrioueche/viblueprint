import { createI18n } from 'vue-i18n'
import common from '@/i18n/locales/en/common.json'
import auth from '@/i18n/locales/en/auth.json'
import onboarding from '@/i18n/locales/en/onboarding.json'
import projects from '@/i18n/locales/en/projects.json'
import graph from '@/i18n/locales/en/graph.json'
import systems from '@/i18n/locales/en/systems.json'

export const i18n = createI18n({
  legacy: false,
  locale: 'en',
  fallbackLocale: 'en',
  messages: {
    en: {
      common,
      auth,
      onboarding,
      projects,
      graph,
      systems,
    },
  },
})
