<template>
  <AppLayout>
    <div class="space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Dashboard Admin</h2>
          <p class="text-sm text-slate-500">Ringkasan pengajuan akses aplikasi dan kinerja sistem.</p>
        </div>
        <button
          type="button"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-slate-700 ring-1 ring-inset ring-slate-200 transition hover:bg-slate-50"
          :disabled="loading"
          @click="load"
        >
          <AppIcon name="refresh" :size="17" :class="loading ? 'animate-spin' : ''" />
          Muat Ulang
        </button>
      </div>

      <!-- Stat cards per status -->
      <div v-if="loading" class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Memuat data">
        <div v-for="i in 4" :key="i" class="h-32 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div v-else class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div
          v-for="(status, key) in statusCards"
          :key="key"
          class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
        >
          <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ status.label }}</p>
            <span class="h-2.5 w-2.5 rounded-full" :class="status.dot" />
          </div>
          <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ stats.by_status[key] }}</p>
          <p class="mt-1 text-xs text-slate-400">
            {{ pct(stats.by_status[key]).toFixed(1) }}% dari total
          </p>
        </div>
      </div>

      <div v-if="!loading" class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <!-- Monthly chart -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-sm font-bold text-slate-900">Tren Pengajuan (6 bulan)</h3>
              <p class="text-xs text-slate-400">Distribusi pengajuan baru per bulan berdasarkan status.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-[11px] font-medium text-slate-500">
              <span v-for="(st, key) in legend" :key="key" class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-sm" :class="st.bar" />
                {{ st.label }}
              </span>
            </div>
          </div>

          <div class="mt-6 flex h-48 items-end gap-3 sm:gap-5">
            <div v-for="m in stats.monthly" :key="m.key" class="flex h-full flex-1 flex-col justify-end">
              <p class="mb-1.5 text-center text-[11px] font-bold text-slate-600">{{ m.total || '' }}</p>
              <div class="flex flex-col-reverse justify-end overflow-hidden rounded-t-lg bg-slate-100"
                :style="{ height: barHeight(m) }"
              >
                <div
                  v-for="(st, key) in statusCards"
                  :key="key"
                  :style="{ height: `${(m.by_status[key] / (m.total || 1)) * 100}%` }"
                  :class="[st.bar, m.by_status[key] === 0 ? 'opacity-0' : '']"
                  :title="`${st.label}: ${m.by_status[key]}`"
                />
              </div>
              <p class="mt-2 truncate text-center text-[11px] font-medium text-slate-500">{{ m.label }}</p>
            </div>
          </div>
        </div>

        <!-- Top pelapor -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h3 class="text-sm font-bold text-slate-900">Pelapor Teraktif</h3>
          <p class="text-xs text-slate-400">User dengan pengajuan terbanyak.</p>

          <ul class="mt-4 space-y-3">
            <li
              v-for="(u, i) in stats.top_pelapor"
              :key="u.id"
              class="animate-rise flex items-center gap-3"
              :style="{ animationDelay: i * 40 + 'ms' }"
            >
              <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-sm font-bold text-white">
                {{ initials(u.name) }}
              </span>
              <div class="min-w-0 flex-1 leading-tight">
                <p class="truncate text-sm font-bold text-slate-900">{{ u.name }}</p>
                <p class="truncate text-xs text-slate-400">{{ u.jabatan || '—' }} · {{ u.nip || '—' }}</p>
              </div>
              <div class="text-right">
                <p class="text-sm font-extrabold text-slate-900">{{ u.total }}</p>
                <p class="text-[11px] font-medium text-emerald-600">{{ u.approved }} disetujui</p>
              </div>
            </li>
            <li v-if="!stats.top_pelapor?.length" class="py-6 text-center text-sm text-slate-400">
              Belum ada pengajuan.
            </li>
          </ul>
        </div>
      </div>

      <!-- Counts strip -->
      <div v-if="!loading" class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div v-for="c in countCards" :key="c.label" class="rounded-2xl border border-slate-200 bg-white/70 px-4 py-3">
          <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ c.label }}</p>
          <p class="mt-1 text-xl font-extrabold text-slate-900">{{ c.value }}</p>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'
import { STATUS } from '../../utils/status'
import { initials } from '../../utils/format'

const toast = useToastStore()
const stats = ref({ by_status: {}, total: 0, monthly: [], top_pelapor: [], counts: {} })
const loading = ref(true)

const statusCards = {
  pending: { ...STATUS.pending, bar: 'bg-amber-400' },
  awaiting_direksi: { ...STATUS.awaiting_direksi, bar: 'bg-sky-400' },
  approved: { ...STATUS.approved, bar: 'bg-emerald-400' },
  rejected: { ...STATUS.rejected, bar: 'bg-rose-400' },
}

const legend = {
  pending: { ...statusCards.pending },
  awaiting_direksi: { ...statusCards.awaiting_direksi },
  approved: { ...statusCards.approved },
  rejected: { ...statusCards.rejected },
}

const countCards = computed(() => {
  const c = stats.value.counts || {}
  return [
    { label: 'Pengajuan', value: c.pengajuans ?? 0 },
    { label: 'Akun', value: c.users ?? 0 },
    { label: 'Kategori', value: c.categories ?? 0 },
    { label: 'Aplikasi', value: c.apps ?? 0 },
    { label: 'Sub-Aplikasi', value: c.sub_apps ?? 0 },
  ]
})

function pct(n) {
  const total = stats.value.total || 1
  return (n / total) * 100
}

function barHeight(m) {
  const max = Math.max(1, ...stats.value.monthly.map((x) => x.total))
  return `${Math.max((m.total / max) * 100, 4)}%`
}

onMounted(load)

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/admin/stats')
    stats.value = data.stats
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat statistik.'))
  } finally {
    loading.value = false
  }
}
</script>