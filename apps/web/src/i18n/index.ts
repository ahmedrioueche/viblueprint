import { createI18n } from 'vue-i18n'
import common from '@/i18n/locales/en/common.json'
import nav from '@/i18n/locales/en/nav.json'
import auth from '@/i18n/locales/en/auth.json'
import onboarding from '@/i18n/locales/en/onboarding.json'
import dashboard from '@/i18n/locales/en/dashboard.json'
import settings from '@/i18n/locales/en/settings.json'
import projects from '@/i18n/locales/en/projects.json'
import project from '@/i18n/locales/en/project.json'
import graph from '@/i18n/locales/en/graph.json'
import demo from '@/i18n/locales/en/demo.json'
import templates from '@/i18n/locales/en/templates.json'
import health from '@/i18n/locales/en/health.json'
import github from '@/i18n/locales/en/github.json'
import share from '@/i18n/locales/en/share.json'
import billing from '@/i18n/locales/en/billing.json'
import systems from '@/i18n/locales/en/systems.json'

export const i18n = createI18n({
  legacy: false,
  locale: 'en',
  fallbackLocale: 'en',
  messages: {
    en: {
      common,
      nav,
      auth,
      onboarding,
      dashboard,
      settings,
      projects,
      project,
      graph,
      demo,
      templates,
      health,
      github,
      systems,
      share,
      billing,
    },
  },
})
