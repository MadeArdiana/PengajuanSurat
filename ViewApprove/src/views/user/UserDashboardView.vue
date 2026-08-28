<template>
  <AppLayout>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Pengajuan Saya</h2>
          <p class="text-sm text-slate-500">Pantau status setiap pengajuan akses aplikasi Anda.</p>
        </div>
        <RouterLink
          :to="{ name: 'user.pengajuan.create' }"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg"
        >
          <AppIcon name="plus" :size="18" />
          Buat Pengajuan
        </RouterLink>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-0 flex-1 sm:max-w-xs">
          <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
            <AppIcon name="search" :size="17" />
          </span>
          <input
            v-model.trim="query"
            type="search"
            placeholder="Cari aplikasi atau #ID…"
            class="h-11 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            @keyup.enter="applyFilters"
          />
        </div>
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status">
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

      <div
        v-if="loading && !pengajuans.length"
        class="grid grid-cols-1 gap-4 lg:grid-cols-2"
        aria-label="Memuat data"
      >
        <div v-for="i in 4" :key="i" class="h-52 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div v-else-if="!pengajuans.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="inbox" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Belum ada pengajuan</p>
        <p class="mt-1 text-sm text-slate-400">
          {{ query || statusFilter !== 'all' ? 'Ubah kata kunci atau filter untuk hasil lain.' : 'Mulai buat pengajuan akses aplikasi pertama Anda.' }}
        </p>
      </div>

      <div v-else class="space-y-4" :class="loading ? 'opacity-60 pointer-events-none' : ''">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
          <RouterLink
            v-for="(pengajuan, i) in pengajuans"
            :key="pengajuan.id"
            :to="{ name: 'user.pengajuan.show', params: { id: pengajuan.id } }"
            class="group"
          >
            <PengajuanCard :pengajuan="pengajuan" :index="i">
              <template #header-right="{ pengajuan: p }">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400 transition group-hover:bg-brand-50 group-hover:text-brand-600">
                  <AppIcon name="arrowLeft" :size="18" class="rotate-180" />
                </span>
                <span class="hidden px-2 text-xs font-medium text-slate-400">{{ p.sub_apps?.length }} aplikasi</span>
              </template>
            </PengajuanCard>
          </RouterLink>
        </div>

        <PaginationBar v-if="pengajuans.length" :meta="meta" @change="goPage" />
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import PaginationBar from '../../components/PaginationBar.vue'
import PengajuanCard from '../../components/PengajuanCard.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'
import { STATUS } from '../../utils/status'

const toast = useToastStore()
const pengajuans = ref([])
const meta = ref(null)
const loading = ref(true)
const query = ref('')
const statusFilter = ref('all')
const page = ref(1)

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
    const { data } = await http.get('/user/pengajuans', { params })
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
</script>