<template>
  <AppLayout>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="flex items-center gap-1.5 text-sm text-slate-500">
            <RouterLink :to="{ name: 'user.dashboard' }" class="inline-flex items-center gap-1 font-medium text-brand-600 hover:underline">
              <AppIcon name="arrowLeft" :size="16" />
              Pengajuan Saya
            </RouterLink>
          </p>
          <h2 class="mt-1 text-xl font-extrabold tracking-tight text-slate-900">Detail Pengajuan #{{ pengajuan?.id || route.params.id }}</h2>
        </div>

        <button
          v-if="pengajuan?.status === 'approved'"
          type="button"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-emerald-600 px-5 text-sm font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
          @click="layoutOpen = true"
        >
          <AppIcon name="download" :size="18" />
          <span>Download Dokumen (PDF)</span>
        </button>
      </div>

      <div v-if="loading" class="space-y-4">
        <div class="h-64 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <template v-else-if="pengajuan">
        <!-- Status banner -->
        <div
          class="flex items-start gap-3 rounded-2xl border px-4 py-4 ring-1 ring-inset"
          :class="banner.banner"
        >
          <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white" :class="banner.iconBg">
            <AppIcon :name="banner.icon" :size="20" />
          </span>
          <div class="flex-1">
            <p class="text-sm font-bold" :class="banner.text">{{ banner.heading }}</p>
            <p class="mt-0.5 text-sm" :class="banner.subCls">{{ banner.sub }}</p>
            <p v-if="pengajuan.catatan" class="mt-2 break-words rounded-xl bg-white/70 px-3 py-2 text-sm text-slate-700">
              <span class="font-semibold">Catatan:</span> {{ pengajuan.catatan }}
            </p>
          </div>
        </div>

        <!-- Data pelapor -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <h3 class="mb-3 text-sm font-bold text-slate-900">Data Pelapor</h3>
          <dl class="grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2">
            <template v-for="(label, key) in pelaporFields" :key="key">
              <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ label }}</dt>
              <dd class="text-sm font-semibold text-slate-800">{{ pengajuan.user?.[key] || '—' }}</dd>
            </template>
          </dl>
        </section>

        <!-- Rincian -->
        <PengajuanCard :pengajuan="pengajuan">
          <template #header-right>
            <StatusBadge :status="pengajuan.status" />
          </template>
        </PengajuanCard>

        <!-- Disetujui direktur -->
        <section
          v-if="pengajuan.approved_direksi_at || pengajuan.direktur"
          class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5"
        >
          <h3 class="mb-2 text-sm font-bold text-emerald-900">Keputusan Direksi</h3>
          <p class="text-sm text-emerald-800">
            <span class="font-semibold">{{ pengajuan.direktur?.name || 'Direktur' }}</span>
            menyetujui pada
            <span class="font-semibold">{{ formatDate(pengajuan.approved_direksi_at) }}</span>.
            <span v-if="pengajuan.direktur_barcode" class="block">
              <img
                :src="fileUrl(pengajuan.direktur_barcode)"
                :alt="`Barcode ${pengajuan.direktur?.name}`"
                class="mt-2 h-24 w-24 rounded-lg border border-slate-200 bg-white object-contain p-1"
              />
            </span>
          </p>
        </section>
      </template>
    </div>

    <DownloadLayoutModal
      :open="layoutOpen"
      :pengajuan="pengajuan || {}"
      :downloading="downloading"
      @close="layoutOpen = false"
      @confirm="downloadPdf"
    />
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AppIcon from '../../components/AppIcon.vue'
import DownloadLayoutModal from '../../components/DownloadLayoutModal.vue'
import PengajuanCard from '../../components/PengajuanCard.vue'
import StatusBadge from '../../components/StatusBadge.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage, fileUrl } from '../../api/http'
import { useToastStore } from '../../stores/toast'
import { formatDate } from '../../utils/format'

const route = useRoute()
const toast = useToastStore()

const pengajuan = ref(null)
const loading = ref(true)
const downloading = ref(false)
const layoutOpen = ref(false)

const pelaporFields = {
  username: 'Username',
  email: 'Email',
  nik: 'NIK',
  nip: 'NIP',
  jabatan: 'Jabatan',
  departemen: 'Departemen',
  phone: 'No. HP',
}

const banner = computed(() => {
  const status = pengajuan.value?.status
  const map = {
    pending: {
      heading: 'Menunggu persetujuan atasan',
      sub: 'Pengajuan Anda sedang menunggu keputusan dari atasan yang ditunjuk.',
      icon: 'clock',
      iconBg: 'bg-amber-500',
      banner: 'border-amber-200 bg-amber-50',
      text: 'text-amber-900',
      subCls: 'text-amber-700',
    },
    awaiting_direksi: {
      heading: 'Disetujui semua atasan',
      sub: 'Menunggu persetujuan final dari direktur.',
      icon: 'userCheck',
      iconBg: 'bg-sky-500',
      banner: 'border-sky-200 bg-sky-50',
      text: 'text-sky-900',
      subCls: 'text-sky-700',
    },
    approved: {
      heading: 'Pengajuan disetujui',
      sub: 'Dokumen persetujuan dapat diunduh dalam format PDF.',
      icon: 'checkCircle',
      iconBg: 'bg-emerald-500',
      banner: 'border-emerald-200 bg-emerald-50',
      text: 'text-emerald-900',
      subCls: 'text-emerald-700',
    },
    rejected: {
      heading: 'Pengajuan ditolak',
      sub: 'Pengajuan Anda telah ditolak oleh salah satu pihak.',
      icon: 'alert',
      iconBg: 'bg-rose-500',
      banner: 'border-rose-200 bg-rose-50',
      text: 'text-rose-900',
      subCls: 'text-rose-700',
    },
  }
  return map[status] || map.pending
})

onMounted(load)

async function load() {
  try {
    const { data } = await http.get(`/user/pengajuans/${route.params.id}`)
    pengajuan.value = data.pengajuan
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat detail pengajuan.'))
  } finally {
    loading.value = false
  }
}

async function downloadPdf({ columns, order, positions }) {
  downloading.value = true
  try {
    const params = positions
      ? { positions }
      : { columns, order }
    const res = await http.get(`/user/pengajuans/${route.params.id}/dokumen`, {
      params,
      responseType: 'blob',
      paramsSerializer: (p) => {
        const parts = []
        Object.entries(p).forEach(([key, value]) => {
          if (typeof value === 'object' && value !== null) {
            Object.entries(value).forEach(([k, v]) => {
              if (typeof v === 'object' && v !== null) {
                Object.entries(v).forEach(([kk, vv]) => {
                  parts.push(encodeURIComponent(`${key}[${k}][${kk}]`) + '=' + encodeURIComponent(vv))
                })
              } else {
                parts.push(encodeURIComponent(`${key}[${k}]`) + '=' + encodeURIComponent(v))
              }
            })
          } else if (value !== undefined && value !== null) {
            parts.push(encodeURIComponent(key) + '=' + encodeURIComponent(value))
          }
        })
        return parts.join('&')
      },
    })
    const url = URL.createObjectURL(res.data)
    const a = document.createElement('a')
    a.href = url
    a.download = `Dokumen-Pengajuan-${route.params.id}.pdf`
    document.body.appendChild(a)
    a.click()
    a.remove()
    URL.revokeObjectURL(url)
    layoutOpen.value = false
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal mengunduh dokumen.'))
  } finally {
    downloading.value = false
  }
}
</script>