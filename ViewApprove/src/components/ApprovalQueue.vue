<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ title }}</h2>
        <p class="text-sm text-slate-500">{{ subtitle }}</p>
      </div>
      <span
        class="inline-flex min-h-10 items-center gap-2 rounded-full bg-white px-4 text-sm font-bold text-slate-700 ring-1 ring-inset ring-slate-200"
      >
        <span class="h-2 w-2 animate-pulse rounded-full" :class="totalCount ? 'bg-emerald-500' : 'bg-slate-300'" />
        {{ totalCount }} menunggu
      </span>
    </div>

    <div class="relative max-w-xs">
      <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
        <AppIcon name="search" :size="17" />
      </span>
      <input
        v-model.trim="query"
        type="search"
        placeholder="Cari pelapor atau #ID…"
        class="h-11 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
        @keyup.enter="applyFilters"
      />
    </div>

    <div v-if="loading && !pengajuans.length" class="space-y-4" aria-label="Memuat data">
      <div v-for="i in 3" :key="i" class="h-56 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
    </div>

    <div v-else-if="!pengajuans.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
      <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-500">
        <AppIcon name="checkCircle" :size="26" />
      </div>
      <p class="text-sm font-semibold text-slate-700">Tidak ada pengajuan yang menunggu</p>
      <p class="mt-1 text-sm text-slate-400">{{ query ? 'Ubah kata kunci pencarian.' : emptyText }}</p>
    </div>

    <div v-else class="space-y-4" :class="loading ? 'opacity-60 pointer-events-none' : ''">
      <div class="space-y-4">
        <PengajuanCard
          v-for="(pengajuan, i) in pengajuans"
          :key="pengajuan.id"
          :pengajuan="pengajuan"
          :index="i"
        >
          <template #actions="{ pengajuan: p }">
            <button
              type="button"
              class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg"
              @click="openModal(p)"
            >
              <AppIcon name="checkCircle" :size="17" />
              Tindakan
            </button>
          </template>
        </PengajuanCard>
      </div>

      <PaginationBar v-if="meta" :meta="meta" @change="goPage" />
    </div>

    <ApproveModal
      :open="modalOpen"
      :pengajuan="active || {}"
      :title="modalTitle"
      :agree-label="agreeLabel"
      :loading="submitting"
      @close="modalOpen = false"
      @submit="submitAction"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import ApproveModal from '../components/ApproveModal.vue'
import PaginationBar from '../components/PaginationBar.vue'
import PengajuanCard from '../components/PengajuanCard.vue'
import http, { extractMessage } from '../api/http'
import { useToastStore } from '../stores/toast'

const props = defineProps({
  role: { type: String, required: true }, // 'atasan' | 'direktur'
})

const toast = useToastStore()

const mode = props.role === 'direktur'
  ? {
      title: 'Persetujuan Direktur',
      subtitle: 'Pengajuan yang telah disetujui seluruh atasan dan menunggu keputusan final Anda.',
      emptyText: 'Belum ada pengajuan yang menunggu keputusan direktur.',
      listPath: '/direktur/pengajuans',
      approveBase: '/direktur/pengajuans',
      agreeLabel: 'Setujui (Final)',
      modalTitle: 'Keputusan Direktur',
    }
  : {
      title: 'Persetujuan Atasan',
      subtitle: 'Pengajuan baru yang menunggu persetujuan dari Anda.',
      emptyText: 'Belum ada pengajuan yang menunggu keputusan Anda.',
      listPath: '/atasan/pengajuans',
      approveBase: '/atasan/pengajuans',
      agreeLabel: 'Setujui',
      modalTitle: 'Persetujuan Atasan',
    }

const pengajuans = ref([])
const meta = ref(null)
const query = ref('')
const page = ref(1)
const loading = ref(true)
const modalOpen = ref(false)
const active = ref(null)
const submitting = ref(false)

const totalCount = computed(() => meta.value?.total ?? pengajuans.value.length)

onMounted(load)

async function load() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (query.value) params.search = query.value
    const { data } = await http.get(mode.listPath, { params })
    pengajuans.value = data.pengajuans
    meta.value = data.meta
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat antrean pengajuan.'))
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

function openModal(pengajuan) {
  active.value = pengajuan
  modalOpen.value = true
}

async function submitAction(payload) {
  submitting.value = true
  try {
    const formData = new FormData()
    formData.append('action', payload.action)
    formData.append('catatan', payload.catatan || '')
    if (payload.action === 'approve' && payload.barcode) {
      formData.append('barcode', payload.barcode)
    }

    const { data } = await http.post(`${mode.approveBase}/${active.value.id}/approve`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    toast.success(data.message)
    modalOpen.value = false

    const actedId = active.value.id
    active.value = null

    if (meta.value) {
      meta.value.total = Math.max((meta.value.total || 0) - 1, 0)
    }

    pengajuans.value = pengajuans.value.filter((p) => p.id !== actedId)

    if (!pengajuans.value.length && page.value > 1) {
      page.value -= 1
      load()
    }
  } catch (error) {
    if (error.response?.status === 403) {
      toast.error(extractMessage(error, 'Anda tidak dapat melakukan tindakan ini.'))
      modalOpen.value = false
      load()
    } else {
      toast.error(extractMessage(error, 'Gagal memproses pengajuan.'))
    }
  } finally {
    submitting.value = false
  }
}
</script>