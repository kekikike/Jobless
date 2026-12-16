import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/layouts/AppLayout.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0, behavior: 'instant' }
  },
  routes: [
    {
      path: '/',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'inicio',
          component: () => import('@/views/InicioView.vue'),
          meta: { title: 'Dashboard' },
        },
        {
          path: 'ofertas',
          name: 'ofertas',
          component: () => import('@/views/OfertasView.vue'),
          meta: { title: 'Ofertas Laborales' },
        },
        {
          path: 'kanban',
          name: 'kanban',
          component: () => import('@/views/KanbanView.vue'),
          meta: { title: 'Tablero Kanban' },
        },
        {
          path: 'cartas',
          name: 'cartas',
          component: () => import('@/views/CartasView.vue'),
          meta: { title: 'Cartas de Presentación' },
        },
        {
          path: 'fuentes',
          name: 'fuentes',
          component: () => import('@/views/FuentesView.vue'),
          meta: { title: 'Fuentes e Ingesta' },
        },
        {
          path: 'perfil',
          name: 'perfil',
          component: () => import('@/views/PerfilView.vue'),
          meta: { title: 'Mi Perfil Profesional' },
        },
      ],
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true, title: 'Iniciar sesión' },
    },
    {
      path: '/registro',
      name: 'registro',
      component: () => import('@/views/RegistroView.vue'),
      meta: { guestOnly: true, title: 'Crear cuenta' },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
      meta: { title: 'Página no encontrada' },
    },
  ],
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()
  if (!authStore.initialized) {
    await authStore.hidratarSesion()
  }

  if (to.meta.requiresAuth && !authStore.estaAutenticado) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && authStore.estaAutenticado) {
    return { name: 'inicio' }
  }

  return true
})

router.afterEach((to) => {
  const title = to.meta.title as string | undefined
  document.title = title ? `${title} — Jobless` : 'Jobless'
})

export default router
