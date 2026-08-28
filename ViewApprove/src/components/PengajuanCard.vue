<template>
  <article
    class="animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg"
    :style="{ animationDelay: index * 40 + 'ms' }"
  >
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-sm font-bold text-slate-900">Pengajuan #{{ pengajuan.id }}</h3>
          <StatusBadge :status="pengajuan.status" />
        </div>
        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
          <span class="inline-flex items-center gap-1">
            <AppIcon name="user" :size="14" />
            {{ pengajuan.user?.name || '—' }}
          </span>
          <span class="hidden h-1 w-1 rounded-full bg-slate-300 sm:inline-block" />
          <span class="inline-flex items-center gap-1" v-if="pengajuan.user?.email">
            <AppIcon name="send" :size="14" />
            {{ pengajuan.user.email }}
          </span>
          <span class="hidden h-1 w-1 rounded-full bg-slate-300 sm:inline-block" />
          <span class="inline-flex items-center gap-1">
            <AppIcon name="clock" :size="14" />
            {{ formatDate(pengajuan.created_at) }}
          </span>
        </div>
      </div>
      <slot name="header-right" :pengajuan="pengajuan" />
    </div>

    <div class="space-y-4 px-4 py-4 sm:px-5">
      <!-- Pelapor meta -->
      <div class="flex flex-wrap gap-2">
        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">NIP {{ pengajuan.user?.nip || '—' }}</span>
        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ pengajuan.user?.jabatan || '—' }}</span>
        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ pengajuan.user?.departemen || '—' }}</span>
      </div>

      <!-- Sub-apps -->
      <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Aplikasi yang diminta</p>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="sub in pengajuan.sub_apps"
            :key="sub.id"
            class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 ring-1 ring-inset ring-brand-200"
          >
            <span class="font-bold">{{ sub.app?.name }}</span> /
            <span class="text-brand-500">{{ sub.app?.category?.name }}</span> /
            {{ sub.name }}
          </span>
          <span v-if="!pengajuan.sub_apps?.length" class="text-xs italic text-slate-400">Tidak ada aplikasi</span>
        </div>
      </div>

      <!-- Per-atasan badges -->
      <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Persetujuan Atasan</p>
        <div class="flex flex-wrap gap-2">
          <span
            v-for="atasan in pengajuan.atasan"
            :key="atasan.id"
            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset ring-slate-200"
            :class="stateOf(atasan).cls"
          >
            <span class="h-1.5 w-1.5 rounded-full" :class="stateOf(atasan).dot" />
            {{ atasan.name }} — {{ stateOf(atasan).label }}
          </span>
          <span v-if="!pengajuan.atasan?.length" class="text-xs italic text-slate-400">Tidak ada atasan</span>
        </div>
      </div>

      <!-- Catatan -->
      <div v-if="pengajuan.catatan">
        <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Catatan</p>
        <p class="break-words rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-700">{{ pengajuan.catatan }}</p>
      </div>
    </div>

    <div
      v-if="$slots.actions"
      class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:px-5"
    >
      <slot name="actions" :pengajuan="pengajuan" />
    </div>
  </article>
</template>

<script setup>
import AppIcon from './AppIcon.vue'
import StatusBadge from './StatusBadge.vue'
import { atasanState, ATASAN_STATE } from '../utils/status'
import { formatDate } from '../utils/format'

defineProps({
  pengajuan: { type: Object, required: true },
  index: { type: Number, default: 0 },
})

const dotMap = {
  approved: 'bg-emerald-500',
  rejected: 'bg-rose-500',
  waiting: 'bg-slate-400',
}

function stateOf(atasan) {
  const key = atasanState(atasan)
  return {
    ...ATASAN_STATE[key],
    dot: dotMap[key],
  }
}
</script>