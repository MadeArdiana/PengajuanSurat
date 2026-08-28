<template>
  <AppLayout>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Kelola Akun</h2>
          <p class="text-sm text-slate-500">Buat, ubah, dan hapus akun untuk semua role.</p>
        </div>
        <RouterLink
          :to="{ name: 'admin.users.create' }"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg"
        >
          <AppIcon name="plus" :size="18" />
          Tambah Akun
        </RouterLink>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-0 flex-1 sm:max-w-xs">
          <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
            <AppIcon name="search" :size="17" />
          </span>
          <input
            v-model.trim="query"
            type="search"
            placeholder="Cari nama atau email…"
            class="h-11 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            @keyup.enter="applyFilters"
          />
        </div>
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter role">
          <button
            v-for="f in roleFilters"
            :key="f.value"
            type="button"
            class="min-h-11 rounded-xl px-4 text-sm font-semibold transition sm:min-h-10"
            :class="filter === f.value
              ? 'bg-slate-900 text-white'
              : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50'"
            @click="setFilter(f.value)"
          >
            {{ f.label }}
          </button>
        </div>
      </div>

      <div v-if="loading && !users.length" class="space-y-3" aria-label="Memuat data">
        <div v-for="i in 4" :key="i" class="h-20 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div v-else-if="!users.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="users" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Tidak ada akun</p>
        <p class="mt-1 text-sm text-slate-400">Ubah kata kunci atau tambahkan akun baru.</p>
      </div>

      <div v-else class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" :class="loading ? 'opacity-60 pointer-events-none' : ''">
        <ul class="divide-y divide-slate-100">
          <li
            v-for="(user, i) in users"
            :key="user.id"
            class="animate-rise flex flex-wrap items-center gap-3 px-5 py-4"
            :style="{ animationDelay: i * 40 + 'ms' }"
          >
            <span
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-sm font-bold text-white"
            >
              {{ initials(user.name) }}
            </span>
            <div class="min-w-0 flex-1 leading-tight">
              <p class="truncate text-sm font-bold text-slate-900">
                {{ user.name }}
                <span v-if="user.id === auth.user?.id" class="ml-1 text-xs font-semibold text-slate-400">(Anda)</span>
              </p>
              <p class="truncate text-xs text-slate-500">
                {{ user.email || '—' }} · {{ user.username || '—' }}
              </p>
              <p v-if="user.nip || user.jabatan" class="truncate text-xs text-slate-400">
                {{ [user.nip, user.jabatan].filter(Boolean).join(' · ') }}
              </p>
            </div>
            <span
              class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset"
              :class="ROLE_BADGE[user.role] || ROLE_BADGE.user"
            >
              {{ roleLabel(user.role) }}
            </span>
            <div class="flex items-center gap-1">
              <RouterLink
                :to="{ name: 'admin.users.edit', params: { id: user.id } }"
                class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-brand-600"
                title="Ubah"
                :aria-label="`Ubah akun ${user.name}`"
              >
                <AppIcon name="edit" :size="18" />
              </RouterLink>
              <button
                v-if="user.id !== auth.user?.id"
                type="button"
                class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                title="Hapus"
                :aria-label="`Hapus akun ${user.name}`"
                @click="destroyUser(user)"
              >
                <AppIcon name="trash" :size="18" />
              </button>
            </div>
          </li>
        </ul>
        <div v-if="users.length" class="border-t border-slate-100 px-5 py-4">
          <PaginationBar :meta="meta" @change="goPage" />
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import PaginationBar from '../../components/PaginationBar.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useAuthStore } from '../../stores/auth'
import { useToastStore } from '../../stores/toast'
import { initials } from '../../utils/format'
import { ROLE_BADGE, roleLabel } from '../../utils/role'

const auth = useAuthStore()
const toast = useToastStore()
const users = ref([])
const meta = ref(null)
const loading = ref(true)
const query = ref('')
const filter = ref('all')
const page = ref(1)

const roleFilters = [
  { value: 'all', label: 'Semua' },
  { value: 'user', label: 'User' },
  { value: 'atasan', label: 'Atasan' },
  { value: 'direktur', label: 'Direktur' },
  { value: 'admin', label: 'Admin' },
]

onMounted(load)

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (query.value) params.search = query.value
    if (filter.value !== 'all') params.role = filter.value
    const { data } = await http.get('/admin/users', { params })
    users.value = data.users
    meta.value = data.meta
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat akun.'))
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function setFilter(value) {
  filter.value = value
  applyFilters()
}

function goPage(p) {
  page.value = p
  load()
}

async function destroyUser(user) {
  const nama = user.id === auth.user?.id ? 'akun sendiri' : `akun "${user.name}"`
  if (!window.confirm(`Hapus ${nama}?`)) return
  try {
    const { data } = await http.delete(`/admin/users/${user.id}`)
    toast.success(data.message)
    users.value = users.value.filter((u) => u.id !== user.id)
    if (users.value.length === 0 && meta.value?.current_page > 1) {
      page.value = meta.value.current_page - 1
    }
    load()
  } catch (error) {
    toast.error(extractMessage(error))
  }
}
</script>