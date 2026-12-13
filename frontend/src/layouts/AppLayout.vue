<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { Briefcase, Home, LogOut, Menu, User, X } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { usePerfilStore } from '@/stores/perfil'
import { useToast } from '@/composables/useToast'
import Button from '@/components/ui/Button.vue'
import Badge from '@/components/ui/Badge.vue'

const router = useRouter()
const authStore = useAuthStore()
const perfilStore = usePerfilStore()
const { showSuccess, showError } = useToast()

const menuMovilAbierto = ref(false)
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
    menuMovilAbierto.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-canvas flex flex-col">
    <header class="bg-navy-900 text-white border-b border-navy-800 sticky top-0 z-40">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-8">
          <RouterLink
            to="/"
            class="flex items-center gap-2.5 text-white hover:opacity-90 transition-opacity"
          >
            <span
              class="inline-flex items-center justify-center w-8 h-8 rounded-[var(--radius-sm)] bg-navy-800 border border-navy-700"
            >
              <Briefcase class="w-4 h-4" aria-hidden="true" />
            </span>
            <span class="font-semibold text-base tracking-[-0.01em]">Jobless</span>
          </RouterLink>

          <nav class="hidden md:flex items-center gap-1" aria-label="Navegación principal">
            <RouterLink
              to="/"
              v-slot="{ isExactActive }"
              class="rounded-[var(--radius-md)]"
            >
              <span
                :class="[
                  'inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-[var(--radius-md)] transition-colors duration-[var(--duration-fast)]',
                  isExactActive
                    ? 'bg-navy-800 text-white'
                    : 'text-navy-100/80 hover:text-white hover:bg-navy-800/60',
                ]"
              >
                <Home class="w-4 h-4" aria-hidden="true" />
                Inicio
              </span>
            </RouterLink>
            <RouterLink
              to="/perfil"
              v-slot="{ isActive }"
              class="rounded-[var(--radius-md)]"
            >
              <span
                :class="[
                  'inline-flex items-center gap-2 px-3 py-1.5 text-sm font-medium rounded-[var(--radius-md)] transition-colors duration-[var(--duration-fast)]',
                  isActive
                    ? 'bg-navy-800 text-white'
                    : 'text-navy-100/80 hover:text-white hover:bg-navy-800/60',
                ]"
              >
                <User class="w-4 h-4" aria-hidden="true" />
                Mi Perfil
              </span>
            </RouterLink>
          </nav>
        </div>

        <div class="hidden md:flex items-center gap-3">
          <div class="text-right">
            <p class="text-sm font-medium text-white leading-tight">
              {{ authStore.nombreCompleto }}
            </p>
            <p class="text-xs text-navy-100/75 leading-tight">
              @{{ authStore.usuario?.nombre_usuario }}
            </p>
          </div>
          <Badge v-if="authStore.usuario?.rol" variant="navy" class="capitalize">
            {{ authStore.usuario.rol.nombre }}
          </Badge>
          <Button
            variant="secondary"
            size="sm"
            :loading="cerrandoSesion"
            @click="handleLogout"
          >
            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
            Salir
          </Button>
        </div>

        <button
          type="button"
          class="md:hidden p-2 rounded-[var(--radius-md)] text-navy-100 hover:bg-navy-800 transition-colors cursor-pointer"
          :aria-expanded="menuMovilAbierto"
          aria-label="Abrir menú de navegación"
          @click="menuMovilAbierto = !menuMovilAbierto"
        >
          <X v-if="menuMovilAbierto" class="w-5 h-5" aria-hidden="true" />
          <Menu v-else class="w-5 h-5" aria-hidden="true" />
        </button>
      </div>

      <div
        v-if="menuMovilAbierto"
        class="md:hidden border-t border-navy-800 bg-navy-900 px-4 py-3 space-y-2"
      >
        <div class="pb-2 border-b border-navy-800">
          <p class="text-sm font-medium text-white">{{ authStore.nombreCompleto }}</p>
          <p class="text-xs text-navy-100/75">@{{ authStore.usuario?.nombre_usuario }}</p>
        </div>
        <RouterLink
          to="/"
          class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-navy-100 hover:bg-navy-800 rounded-[var(--radius-md)]"
          @click="menuMovilAbierto = false"
        >
          <Home class="w-4 h-4" aria-hidden="true" />
          Inicio
        </RouterLink>
        <RouterLink
          to="/perfil"
          class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-navy-100 hover:bg-navy-800 rounded-[var(--radius-md)]"
          @click="menuMovilAbierto = false"
        >
          <User class="w-4 h-4" aria-hidden="true" />
          Mi Perfil
        </RouterLink>
        <div class="pt-1">
          <Button
            variant="secondary"
            size="sm"
            block
            :loading="cerrandoSesion"
            @click="handleLogout"
          >
            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
            Cerrar sesión
          </Button>
        </div>
      </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <slot />
    </main>
  </div>
</template>
