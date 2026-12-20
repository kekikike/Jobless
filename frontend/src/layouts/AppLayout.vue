<script setup lang="ts">
import { ref } from 'vue'
import { RouterView, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { usePerfilStore } from '@/stores/perfil'
import { useToast } from '@/composables/useToast'
import AppHeader from '@/components/layout/AppHeader.vue'
import ChatbotWidget from '@/components/chatbot/ChatbotWidget.vue'

const router = useRouter()
const authStore = useAuthStore()
const perfilStore = usePerfilStore()
const { showSuccess, showError } = useToast()

const cerrandoSesion = ref(false)

async function handleLogout(): Promise<void> {
  cerrandoSesion.value = true
  try {
    await authStore.logout()
    perfilStore.limpiar()
    showSuccess('Sesión cerrada correctamente.')
    await router.push({ name: 'login' })
  } catch {
    authStore.limpiarSesion()
    perfilStore.limpiar()
    showError('No se pudo confirmar el cierre en el servidor, pero tu sesión local fue cerrada.')
    await router.push({ name: 'login' })
  } finally {
    cerrandoSesion.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen flex-col bg-canvas">
    <AppHeader :cerrando="cerrandoSesion" @logout="handleLogout" />

    <main
      class="mx-auto min-h-[calc(100vh-4rem)] w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
    >
      <RouterView v-slot="{ Component, route }">
        <Transition name="page-fade" mode="out-in">
          <component :is="Component" :key="route.name" />
        </Transition>
      </RouterView>
    </main>

    <ChatbotWidget />
  </div>
</template>
