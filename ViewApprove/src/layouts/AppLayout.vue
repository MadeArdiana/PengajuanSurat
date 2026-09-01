<template>
  <div class="min-h-[100dvh] lg:flex">
    <!-- Mobile drawer overlay -->
    <transition name="fade">
      <div
        v-if="drawerOpen"
        class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
        aria-hidden="true"
        @click="drawerOpen = false"
      />
    </transition>

    <!-- Sidebar (drawer mobile / static desktop) -->
    <aside
      class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-brand-950 text-slate-300 transition-transform duration-200 lg:sticky lg:top-0 lg:h-[100dvh] lg:translate-x-0"
      :class="drawerOpen ? 'translate-x-0' : '-translate-x-full'"
      aria-label="Navigasi utama"
    >
      <div class="flex items-center justify-between gap-3 px-5 py-5">
        <div class="flex items-center gap-3">
          <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white shadow-lg shadow-brand-500/30">
            <img :src="logoUrl" alt="Logo PT. BPR Bank Daerah Bangli" class="h-9 w-9 object-contain" />
          </span>
          <div class="min-w-0 leading-tight">
            <p class="text-sm font-bold text-white">PT. BPR Bank Daerah Bangli</p>
            <p class="text-xs text-slate-400">Portal Pengajuan Akses</p>
          </div>
        </div>
        <button
          type="button"
          class="flex h-11 w-11 items-center justify-center rounded-lg bg-white/5 text-slate-300 transition hover:bg-white/10 lg:hidden"
          aria-label="Tutup menu"
          @click="drawerOpen = false"
        >
          <AppIcon name="close" :size="20" />
        </button>
      </div>

      <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2">
        <p class="px-3 pb-2 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menu</p>
        <RouterLink
          v-for="item in navItems"
          :key="item.label"
          :to="item.to"
          class="flex min-h-12 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition hover:translate-x-0.5"
          :class="isActive(item)
            ? 'bg-brand-600 text-white shadow-md shadow-brand-900/40'
            : 'text-slate-300 hover:bg-white/10 hover:text-white'"
          @click="drawerOpen = false"
        >
          <AppIcon :name="item.icon" :size="19" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <div class="border-t border-white/10 p-4">
        <div class="flex items-center gap-3">
          <span
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-sm font-bold text-white"
          >
            {{ initials(auth.userName) }}
          </span>
          <div class="min-w-0 flex-1 leading-tight">
            <p class="truncate text-sm font-semibold text-white">{{ auth.userName }}</p>
            <p class="truncate text-xs capitalize text-slate-400">{{ auth.role }}</p>
          </div>
          <button
            type="button"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-300 transition hover:bg-rose-500/20 hover:text-rose-300"
            title="Keluar"
            aria-label="Keluar dari aplikasi"
            @click="logout"
          >
            <AppIcon name="logout" :size="19" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main -->
    <div class="flex min-w-0 flex-1 flex-col">
      <header
        class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:px-6"
      >
        <button
          type="button"
          class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 lg:hidden"
          aria-label="Buka menu"
          @click="drawerOpen = true"
        >
          <AppIcon name="menu" :size="22" />
        </button>
        <div class="min-w-0 flex-1">
          <p class="truncate text-xl font-extrabold text-slate-900">{{ pageTitle }}</p>
          <p class="hidden text-sm text-slate-500 sm:block">PT. BPR Bank Daerah Bangli &middot; portal pengajuan akses aplikasi</p>
        </div>
        <div class="hidden items-center gap-2 sm:flex">
          <span class="flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-500 text-xs font-bold text-white">
              {{ initials(auth.userName) }}
            </span>
            {{ auth.userName }}
          </span>
          <button
            type="button"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-500"
            title="Keluar"
            aria-label="Keluar dari aplikasi"
            @click="logout"
          >
            <AppIcon name="logout" :size="18" />
          </button>
        </div>
      </header>

      <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 lg:py-8">
        <slot />
      </main>

      <footer class="px-4 pb-6 text-center text-xs text-slate-400 sm:px-6">
        PT. BPR Bank Daerah Bangli &copy; 2026 &middot; Portal Pengajuan Akses
      </footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import logoUrl from '../assets/logo.png'
import { useAuthStore } from '../stores/auth'
import { initials } from '../utils/format'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const drawerOpen = ref(false)

const navMap = {
  user: [
    { label: 'Pengajuan Saya', icon: 'inbox', to: { name: 'user.dashboard' } },
    { label: 'Buat Pengajuan', icon: 'plus', to: { name: 'user.pengajuan.create' } },
    { label: 'Profil', icon: 'user', to: { name: 'profile.edit' } },
  ],
  atasan: [
    { label: 'Persetujuan Atasan', icon: 'userCheck', to: { name: 'atasan.queue' } },
    { label: 'Profil', icon: 'user', to: { name: 'profile.edit' } },
  ],
  direktur: [
    { label: 'Persetujuan Direktur', icon: 'shield', to: { name: 'direktur.queue' } },
    { label: 'Profil', icon: 'user', to: { name: 'profile.edit' } },
  ],
  admin: [
    { label: 'Dashboard', icon: 'dashboard', to: { name: 'admin.dashboard' } },
    { label: 'Pengajuan', icon: 'inbox', to: { name: 'admin.pengajuans' } },
    { label: 'Kategori Aplikasi', icon: 'sliders', to: { name: 'admin.categories' } },
    { label: 'Aplikasi', icon: 'building', to: { name: 'admin.apps' } },
    { label: 'Tambah Aplikasi', icon: 'plus', to: { name: 'admin.apps.create' } },
    { label: 'Akun Pengguna', icon: 'users', to: { name: 'admin.users' } },
    { label: 'Kop Surat', icon: 'file', to: { name: 'admin.kopsurat' } },
    { label: 'Audit Trail', icon: 'history', to: { name: 'admin.audit-logs' } },
    { label: 'Profil', icon: 'user', to: { name: 'profile.edit' } },
  ],
}

const navItems = computed(() => navMap[auth.role] || [])

const pageTitle = computed(() => {
  if (route.name === 'login') return 'Masuk'
  const map = {
    'profile.edit': 'Profil Saya',
    'user.dashboard': 'Pengajuan Saya',
    'user.pengajuan.create': 'Buat Pengajuan',
    'user.pengajuan.show': 'Detail Pengajuan',
    'atasan.queue': 'Persetujuan Atasan',
    'direktur.queue': 'Persetujuan Direktur',
    'admin.apps': 'Kelola Aplikasi',
    'admin.dashboard': 'Dashboard Admin',
    'admin.pengajuans': 'Semua Pengajuan',
    'admin.audit-logs': 'Audit Trail',
    'admin.apps.create': 'Tambah Aplikasi',
    'admin.apps.edit': 'Ubah Aplikasi',
    'admin.categories': 'Kelola Kategori',
    'admin.categories.create': 'Tambah Kategori',
    'admin.categories.edit': 'Ubah Kategori',
    'admin.kopsurat': 'Kop Surat',
    'admin.users': 'Kelola Akun',
    'admin.users.create': 'Tambah Akun',
    'admin.users.edit': 'Ubah Akun',
    'app-home': 'Beranda',
  }
  return map[route.name] || 'PT. BPR Bank Daerah Bangli'
})

function isActive(item) {
  return route.name === item.to.name
}

function logout() {
  auth.logout()
  router.push({ name: 'landing' })
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>