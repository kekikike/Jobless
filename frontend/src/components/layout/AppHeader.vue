<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import {
  Briefcase,
  FileText,
  Globe,
  KanbanSquare,
  LayoutDashboard,
  LogOut,
  Menu,
  User,
  X,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import AppLogo from '@/components/ui/AppLogo.vue'
import Badge from '@/components/ui/Badge.vue'

interface Props {
  cerrando?: boolean
}

withDefaults(defineProps<Props>(), {
  cerrando: false,
})

const emit = defineEmits<{
  logout: []
}>()

const route = useRoute()
const authStore = useAuthStore()

const menuAbierto = ref(false)

const navItems = [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard, exact: true },
  { to: '/ofertas', label: 'Ofertas', icon: Briefcase, exact: false },
  { to: '/kanban', label: 'Kanban', icon: KanbanSquare, exact: false },
  { to: '/cartas', label: 'Cartas', icon: FileText, exact: false },
  { to: '/fuentes', label: 'Fuentes', icon: Globe, exact: false },
  { to: '/perfil', label: 'Perfil', icon: User, exact: false },
]

const iniciales = computed(() => {
  const usuario = authStore.usuario
  if (!usuario) return 'JB'
  const letras = `${usuario.nombre?.charAt(0) ?? ''}${usuario.apellido?.charAt(0) ?? ''}`
  return letras.toUpperCase() || 'JB'
})

function cerrarMenu(): void {
  menuAbierto.value = false
}

function handleKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    cerrarMenu()
  }
}

watch(
  () => route.fullPath,
  () => cerrarMenu(),
)

watch(menuAbierto, (abierto) => {
  document.body.style.overflow = abierto ? 'hidden' : ''
})

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
  document.body.style.overflow = ''
})
</script>

<template>
  <header
    class="sticky top-0 z-40 border-b border-white/10 bg-navy-950 bg-grid text-white shadow-[0_16px_40px_-28px_rgb(12_16_46/0.9)]"
  >
    <div
      class="relative mx-auto flex h-16 w-full max-w-7xl items-center gap-3 px-4 sm:px-6 lg:gap-4 lg:px-8"
    >
      <AppLogo @click="cerrarMenu" />

      <nav
        class="hidden lg:ml-3 lg:flex lg:items-center lg:gap-1"
        aria-label="Navegación principal"
      >
        <RouterLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          v-slot="{ isActive, isExactActive }"
          class="rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300"
        >
          <span
            :class="[
              'group relative inline-flex h-9 items-center gap-2 rounded-full px-3 text-[13px] font-medium transition-all duration-200 ease-[var(--ease-standard)]',
              (item.exact ? isExactActive : isActive)
                ? 'bg-white/[0.09] text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.06)]'
                : 'text-navy-200/80 hover:bg-white/[0.05] hover:text-white',
            ]"
          >
            <component
              :is="item.icon"
              :class="[
                'h-4 w-4 shrink-0 transition-transform duration-200 group-hover:scale-110',
                (item.exact ? isExactActive : isActive)
                  ? 'text-acid-300'
                  : 'text-navy-300 group-hover:text-white',
              ]"
              aria-hidden="true"
            />
            {{ item.label }}
            <span
              v-if="item.exact ? isExactActive : isActive"
              class="absolute bottom-0 left-1/2 h-[2px] w-4 -translate-x-1/2 rounded-full bg-acid-300"
              aria-hidden="true"
            />
          </span>
        </RouterLink>
      </nav>

      <div class="ml-auto flex items-center gap-2 sm:gap-2.5">
        <div
          class="hidden items-center gap-2.5 rounded-full border border-white/10 bg-white/[0.04] py-1 pl-1 pr-3 sm:flex"
        >
          <span
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-acid-200 to-acid-500 font-display text-[11px] font-extrabold text-navy-950 ring-2 ring-white/10"
            aria-hidden="true"
          >
            {{ iniciales }}
          </span>
          <div class="hidden min-w-0 leading-tight xl:block">
            <p class="max-w-[150px] truncate text-xs font-semibold text-white">
              {{ authStore.nombreCompleto || 'Usuario' }}
            </p>
            <p class="max-w-[150px] truncate text-[10px] text-navy-200/70">
              @{{ authStore.usuario?.nombre_usuario }}
            </p>
          </div>
        </div>

        <span v-if="authStore.usuario?.rol" class="hidden md:inline-flex">
          <Badge variant="acid" class="capitalize">
            {{ authStore.usuario.rol.nombre }}
          </Badge>
        </span>

        <button
          type="button"
          class="group/salir hidden h-9 cursor-pointer items-center gap-1.5 rounded-[var(--radius-md)] border border-white/10 bg-white/5 px-3 text-xs font-semibold text-navy-100 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300 disabled:cursor-not-allowed disabled:opacity-50 sm:inline-flex"
          :disabled="cerrando"
          @click="emit('logout')"
        >
          <LogOut
            class="h-3.5 w-3.5 transition-transform duration-200 group-hover/salir:translate-x-0.5"
            aria-hidden="true"
          />
          {{ cerrando ? 'Saliendo…' : 'Salir' }}
        </button>

        <button
          type="button"
          class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-[var(--radius-md)] border border-white/10 bg-white/5 text-navy-100 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300 lg:hidden"
          aria-label="Abrir menú de navegación"
          aria-controls="menu-movil"
          :aria-expanded="menuAbierto"
          @click="menuAbierto = !menuAbierto"
        >
          <X v-if="menuAbierto" class="h-5 w-5" aria-hidden="true" />
          <Menu v-else class="h-5 w-5" aria-hidden="true" />
        </button>
      </div>
    </div>
  </header>

  <Teleport to="body">
    <Transition name="menu-drop">
      <div
        v-if="menuAbierto"
        id="menu-movil"
        class="fixed inset-x-0 bottom-0 top-16 z-30 lg:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Menú de navegación"
      >
        <div
          class="absolute inset-0 bg-navy-950/60 backdrop-blur-[3px]"
          aria-hidden="true"
          @click="cerrarMenu"
        />
        <div
          class="menu-panel relative max-h-[calc(100vh-4rem)] overflow-y-auto border-b border-white/10 bg-navy-950 bg-grid text-white shadow-[var(--shadow-modal)]"
        >
          <nav class="space-y-1 px-4 py-5 sm:px-6" aria-label="Navegación principal móvil">
            <p class="eyebrow px-3 pb-2 text-navy-300/70">Espacio de trabajo</p>
            <RouterLink
              v-for="item in navItems"
              :key="item.to"
              :to="item.to"
              v-slot="{ isActive, isExactActive }"
              class="relative block rounded-[var(--radius-md)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300"
              @click="cerrarMenu"
            >
              <span
                :class="[
                  'group relative flex items-center gap-3 rounded-[var(--radius-md)] py-3 pl-4 pr-3.5 text-sm font-medium transition-all duration-200 ease-[var(--ease-standard)]',
                  (item.exact ? isExactActive : isActive)
                    ? 'bg-white/[0.08] text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.06)]'
                    : 'text-navy-200/80 hover:bg-white/[0.04] hover:text-white',
                ]"
              >
                <span
                  v-if="item.exact ? isExactActive : isActive"
                  class="absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-acid-300"
                  aria-hidden="true"
                />
                <component
                  :is="item.icon"
                  :class="[
                    'h-[18px] w-[18px] shrink-0 transition-transform duration-200 group-hover:scale-110',
                    (item.exact ? isExactActive : isActive)
                      ? 'text-acid-300'
                      : 'text-navy-300 group-hover:text-white',
                  ]"
                  aria-hidden="true"
                />
                {{ item.label }}
              </span>
            </RouterLink>
          </nav>

          <div class="px-4 pb-5 sm:px-6">
            <div class="rounded-[var(--radius-lg)] border border-white/10 bg-white/[0.04] p-3.5">
              <div class="flex items-center gap-3">
                <span
                  class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-acid-200 to-acid-500 font-display text-sm font-extrabold text-navy-950 ring-2 ring-white/10"
                  aria-hidden="true"
                >
                  {{ iniciales }}
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-semibold leading-tight text-white">
                    {{ authStore.nombreCompleto || 'Usuario' }}
                  </p>
                  <p class="truncate text-[11px] text-navy-200/70">
                    @{{ authStore.usuario?.nombre_usuario }}
                  </p>
                </div>
                <Badge v-if="authStore.usuario?.rol" variant="acid" class="capitalize">
                  {{ authStore.usuario.rol.nombre }}
                </Badge>
              </div>
              <button
                type="button"
                class="group/salir mt-3.5 inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-md)] border border-white/10 bg-white/5 text-xs font-semibold text-navy-100 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-acid-300 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="cerrando"
                @click="emit('logout')"
              >
                <LogOut
                  class="h-3.5 w-3.5 transition-transform duration-200 group-hover/salir:translate-x-0.5"
                  aria-hidden="true"
                />
                {{ cerrando ? 'Saliendo…' : 'Cerrar sesión' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
