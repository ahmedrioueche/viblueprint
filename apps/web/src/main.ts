import { createApp } from 'vue'
import { VueQueryPlugin } from '@tanstack/vue-query'
import App from '@/app/App.vue'
import { i18n } from '@/i18n'
import { router } from '@/router'
import { pinia } from '@/shared/stores/pinia'
import '@/assets/main.css'

const app = createApp(App)

app.use(pinia)
app.use(router)
app.use(i18n)
app.use(VueQueryPlugin, {
  queryClientConfig: {
    defaultOptions: {
      queries: {
        retry: 1,
        refetchOnWindowFocus: false,
      },
    },
  },
})

app.mount('#app')
