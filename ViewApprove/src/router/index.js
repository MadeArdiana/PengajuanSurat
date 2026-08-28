import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore, homeFor } from '../stores/auth'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('../views/LoginView.vue'),
    meta: { guest: true },
  },
  {
    path: '/',
    name: 'landing',
    component: () => import('../views/LandingView.vue'),
  },
  {
    path: '/app',
    name: 'app-home',
    component: () => import('../views/HomeView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/profil',
    name: 'profile.edit',
    component: () => import('../views/ProfileView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/user',
    name: 'user.dashboard',
    component: () => import('../views/user/UserDashboardView.vue'),
    meta: { requiresAuth: true, roles: ['user'] },
  },
  {
    path: '/user/pengajuan/create',
    name: 'user.pengajuan.create',
    component: () => import('../views/user/BuatPengajuanView.vue'),
    meta: { requiresAuth: true, roles: ['user'] },
  },
  {
    path: '/user/pengajuan/:id',
    name: 'user.pengajuan.show',
    component: () => import('../views/user/PengajuanDetailView.vue'),
    meta: { requiresAuth: true, roles: ['user'] },
  },
  {
    path: '/atasan',
    name: 'atasan.queue',
    component: () => import('../views/atasan/AtasanQueueView.vue'),
    meta: { requiresAuth: true, roles: ['atasan'] },
  },
  {
    path: '/direktur',
    name: 'direktur.queue',
    component: () => import('../views/direktur/DirekturQueueView.vue'),
    meta: { requiresAuth: true, roles: ['direktur'] },
  },
  {
    path: '/admin',
    name: 'admin.dashboard',
    component: () => import('../views/admin/AdminDashboardView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/pengajuans',
    name: 'admin.pengajuans',
    component: () => import('../views/admin/AdminPengajuansView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/audit-logs',
    name: 'admin.audit-logs',
    component: () => import('../views/admin/AuditLogsView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/apps',
    name: 'admin.apps',
    component: () => import('../views/admin/AppsIndexView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/categories',
    name: 'admin.categories',
    component: () => import('../views/admin/CategoriesIndexView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/categories/create',
    name: 'admin.categories.create',
    component: () => import('../views/admin/CategoryFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/categories/:id/edit',
    name: 'admin.categories.edit',
    component: () => import('../views/admin/CategoryFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/apps/create',
    name: 'admin.apps.create',
    component: () => import('../views/admin/AppFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/apps/:id/edit',
    name: 'admin.apps.edit',
    component: () => import('../views/admin/AppFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/kop-surat',
    name: 'admin.kopsurat',
    component: () => import('../views/admin/KopSuratView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/users',
    name: 'admin.users',
    component: () => import('../views/admin/UsersView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/users/create',
    name: 'admin.users.create',
    component: () => import('../views/admin/UserFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  {
    path: '/admin/users/:id/edit',
    name: 'admin.users.edit',
    component: () => import('../views/admin/UserFormView.vue'),
    meta: { requiresAuth: true, roles: ['admin'] },
  },
  { path: '/:pathMatch(.*)*', redirect: { name: 'app-home' } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  const homeName = homeFor(auth.role)

  if (to.meta.guest && auth.isAuthenticated) {
    return { name: homeName }
  }

  if (to.name === 'landing' && auth.isAuthenticated) {
    if (!auth.user) {
      await auth.loadUser()
    }
    return { name: homeFor(auth.role) || 'login' }
  }

  if (to.meta.requiresAuth) {
    if (!auth.isAuthenticated) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }
    if (!auth.user) {
      await auth.loadUser()
    }
    if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
      return { name: homeFor(auth.role) || 'login' }
    }
  }

  if (to.name === 'app-home') {
    return { name: homeName || 'login' }
  }

  return true
})

window.addEventListener('auth:unauthorized', () => {
  const auth = useAuthStore()
  auth.logout()
  router.push({ name: 'landing' })
})

export default router