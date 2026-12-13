import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { registerUnauthorizedHandler } from './services/api'
import { useAuthStore } from './stores/auth'
import { usePerfilStore } from './stores/perfil'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

registerUnauthorizedHandler(() => {
  const authStore = useAuthStore()
  const perfilStore = usePerfilStore()
  authStore.limpiarSesion()
  perfilStore.limpiar()
  if (router.currentRoute.value.name !== 'login') {
    void router.push({
      name: 'login',
      query: { redirect: router.currentRoute.value.fullPath },
    })
  }
})

app.mount('#app')
