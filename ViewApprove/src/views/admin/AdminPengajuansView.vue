<template>
  <AppLayout>
    <div class="space-y-4">
      <div>
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Semua Pengajuan</h2>
        <p class="text-sm text-slate-500">Pantau seluruh pengajuan akses aplikasi dari semua user.</p>
      </div>

      <!-- Filters -->
      <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
          <div class="relative min-w-0 flex-1 sm:max-w-xs">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
              <AppIcon name="search" :size="17" />
            </span>
            <input
              v-model.trim="query"
              type="search"
              placeholder="Cari pelapor, aplikasi, atau #ID…"
              class="h-11 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>
          <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-500">
              <span>Dari</span>
              <input v-model="dateFrom" type="date"
                class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none" />
            </label>
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-500">
              <span>Sampai</span>
              <input v-model="dateTo" type="date"
                class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none" />
            </label>
          </div>
          <button
            type="button"
            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white transition hover:bg-slate-800"
            @click="applyFilters"
          >
            <AppIcon name="search" :size="16" />
            Terapkan
          </button>
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5" role="group" aria-label="Filter status">
          <button
            v-for="f in statusFilters"
            :key="f.value"
            type="button"
            class="min-h-11 rounded-xl px-4 text-sm font-semibold transition sm:min-h-10"
            :class="statusFilter === f.value
              ? 'bg-slate-900 text-white'
              : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50'"
            @click="setStatus(f.value)"
          >
            {{ f.label }}
          </button>
        </div>
      </div>

      <!-- List -->
      <div v-if="loading && !pengajuans.length" class="space-y-3" aria-label="Memuat data">
        <div v-for="i in 4" :key="i" class="h-32 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div
        v-else-if="!pengajuans.length"
        class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"
      >
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="inbox" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Tidak ada pengajuan</p>
        <p class="mt-1 text-sm text-slate-400">Ubah kata kunci atau filter untuk melihat data lain.</p>
      </div>

      <div v-else class="space-y-3" :class="loading ? 'opacity-60 pointer-events-none' : ''">
        <article
          v-for="(p, i) in pengajuans"
          :key="p.id"
          class="animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
          :style="{ animationDelay: i * 40 + 'ms' }"
        >
          <button
            type="button"
            class="flex w-full flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 text-left sm:px-5"
            :aria-expanded="expanded === p.id"
            :aria-label="`Detail pengajuan #${p.id}`"
            @click="toggle(p.id)"
          >
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-extrabold text-slate-600">
              #{{ p.id }}
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-bold text-slate-900">{{ p.user?.name || '—' }}</span>
              <span class="block truncate text-xs text-slate-400">
                {{ p.user?.jabatan || '—' }} · {{ p.sub_apps?.map((s) => s.name).join(', ') }}
              </span>
            </span>
            <span class="inline-flex items-center gap-1.5 text-xs text-slate-400">
              <AppIcon name="clock" :size="14" />
              {{ formatDate(p.created_at) }}
            </span>
            <StatusBadge :status="p.status" />
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 text-slate-400 transition"
              :class="expanded === p.id ? 'rotate-180' : ''"
            >
              <AppIcon name="chevronDown" :size="18" />
            </span>
          </button>

          <transition name="slide">
            <div v-if="expanded === p.id" class="border-t border-slate-100 bg-slate-50/60 px-4 py-4 sm:px-5">
              <PengajuanCard :pengajuan="p" :index="i" />
            </div>
          </transition>
        </article>

        <PaginationBar :meta="meta" @change="goPage" />
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import PaginationBar from '../../components/PaginationBar.vue'
import PengajuanCard from '../../components/PengajuanCard.vue'
import StatusBadge from '../../components/StatusBadge.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'
import { STATUS } from '../../utils/status'
import { formatDate } from '../../utils/format'

const toast = useToastStore()
const pengajuans = ref([])
const meta = ref(null)
const loading = ref(true)
const query = ref('')
const statusFilter = ref('all')
const dateFrom = ref('')
const dateTo = ref('')
const page = ref(1)
const expanded = ref(null)

const statusFilters = [
  { value: 'all', label: 'Semua' },
  { value: 'pending', label: STATUS.pending.label },
  { value: 'awaiting_direksi', label: STATUS.awaiting_direksi.label },
  { value: 'approved', label: STATUS.approved.label },
  { value: 'rejected', label: STATUS.rejected.label },
]

onMounted(load)

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (query.value) params.search = query.value
    if (statusFilter.value !== 'all') params.status = statusFilter.value
    if (dateFrom.value) params.date_from = dateFrom.value
    if (dateTo.value) params.date_to = dateTo.value
    const { data } = await http.get('/admin/pengajuans', { params })
    pengajuans.value = data.pengajuans
    meta.value = data.meta
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat pengajuan.'))
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function setStatus(value) {
  statusFilter.value = value
  applyFilters()
}

function goPage(p) {
  page.value = p
  load()
}

function toggle(id) {
  expanded.value = expanded.value === id ? null : id
}
</script>

<style scoped>
.slide-enter-active,
.slide-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.slide-enter-from,
.slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>