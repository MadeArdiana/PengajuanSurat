<template>
  <AppLayout>
    <div class="space-y-4">
      <div>
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Audit Trail</h2>
        <p class="text-sm text-slate-500">Jejak aktivitas login, pengajuan, persetujuan, dan perubahan data oleh admin.</p>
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
              placeholder="Cari user atau aksi…"
              class="h-11 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <select
            v-model="actionFilter"
            class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:outline-none"
            aria-label="Filter aksi"
          >
            <option value="">Semua aksi</option>
            <option v-for="a in actions" :key="a" :value="a">{{ auditAction(a).label }}</option>
          </select>

          <div class="grid grid-cols-2 gap-2 sm:flex">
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
            <AppIcon name="filter" :size="16" />
            Terapkan
          </button>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loading && !logs.length" class="space-y-3" aria-label="Memuat data">
        <div v-for="i in 6" :key="i" class="h-16 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <!-- Empty -->
      <div v-else-if="!logs.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="history" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Belum ada aktivitas tercatat</p>
        <p class="mt-1 text-sm text-slate-400">Jejak akan muncul saat ada login atau perubahan data.</p>
      </div>

      <!-- Table -->
      <div v-else class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" :class="loading ? 'opacity-60 pointer-events-none' : ''">
        <div class="overflow-x-auto">
          <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
              <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                <th class="px-5 py-3">Waktu</th>
                <th class="px-5 py-3">User</th>
                <th class="px-5 py-3">Aksi</th>
                <th class="px-5 py-3">Detail</th>
                <th class="px-5 py-3">IP</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="log in logs" :key="log.id" class="animate-rise hover:bg-slate-50/60">
                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                  {{ formatDate(log.created_at) }}
                </td>
                <td class="px-5 py-3.5">
                  <p class="font-semibold text-slate-800">{{ log.user?.name || 'Sistem' }}</p>
                  <p class="text-xs capitalize text-slate-400">{{ log.user?.role || '—' }}</p>
                </td>
                <td class="px-5 py-3.5">
                  <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
                    :class="auditAction(log.action).cls"
                  >
                    {{ auditAction(log.action).label }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-xs text-slate-500">{{ auditSummary(log) }}</td>
                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-400">{{ log.ip || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3">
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
import { useToastStore } from '../../stores/toast'
import { auditAction, auditSummary } from '../../utils/audit'
import { formatDate } from '../../utils/format'

const toast = useToastStore()
const logs = ref([])
const actions = ref([])
const meta = ref(null)
const loading = ref(true)
const query = ref('')
const actionFilter = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const page = ref(1)

onMounted(load)

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (query.value) params.search = query.value
    if (actionFilter.value) params.action = actionFilter.value
    if (dateFrom.value) params.date_from = dateFrom.value
    if (dateTo.value) params.date_to = dateTo.value
    const { data } = await http.get('/admin/audit-logs', { params })
    logs.value = data.logs
    meta.value = data.meta
    actions.value = data.actions || []
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat audit trail.'))
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  load()
}

function goPage(p) {
  page.value = p
  load()
}
</script>