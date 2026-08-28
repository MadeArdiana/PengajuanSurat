<template>
  <nav
    v-if="meta && meta.last_page > 1"
    class="flex flex-wrap items-center justify-between gap-3"
    aria-label="Paginasi"
  >
    <p class="text-sm text-slate-500">
      Menampilkan
      <span class="font-semibold text-slate-700">{{ meta.from || 0 }}</span>
      –<span class="font-semibold text-slate-700">{{ meta.to || 0 }}</span>
      dari <span class="font-semibold text-slate-700">{{ meta.total }}</span>
    </p>

    <div class="flex flex-wrap items-center gap-1.5">
      <button
        type="button"
        class="flex min-h-11 items-center gap-1 rounded-xl bg-white px-3 text-sm font-semibold text-slate-600 ring-1 ring-inset ring-slate-200 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 sm:min-h-10"
        :disabled="meta.current_page <= 1"
        aria-label="Halaman sebelumnya"
        @click="go(meta.current_page - 1)"
      >
        <AppIcon name="arrowLeft" :size="16" />
        <span class="hidden sm:inline">Sebelumnya</span>
      </button>

      <button
        v-for="page in pages"
        :key="page.label"
        type="button"
        class="flex min-h-11 min-w-11 items-center justify-center rounded-xl px-3 text-sm font-bold ring-1 ring-inset transition sm:min-h-10 sm:min-w-10"
        :class="page.disabled
          ? 'cursor-default bg-transparent text-slate-400 ring-transparent'
          : page.active
            ? 'bg-slate-900 text-white ring-slate-900'
            : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
        :disabled="page.disabled"
        :aria-current="page.active ? 'page' : undefined"
        :aria-label="page.disabled ? '…' : `Halaman ${page.value}`"
        @click="page.disabled ? null : go(page.value)"
      >
        {{ page.label }}
      </button>

      <button
        type="button"
        class="flex min-h-11 items-center gap-1 rounded-xl bg-white px-3 text-sm font-semibold text-slate-600 ring-1 ring-inset ring-slate-200 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 sm:min-h-10"
        :disabled="meta.current_page >= meta.last_page"
        aria-label="Halaman berikutnya"
        @click="go(meta.current_page + 1)"
      >
        <span class="hidden sm:inline">Berikutnya</span>
        <AppIcon name="arrowRight" :size="16" />
      </button>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  meta: { type: Object, default: null },
})

const emit = defineEmits(['change'])

function go(page) {
  if (!page || page < 1 || page > props.meta.last_page || page === props.meta.current_page) return
  emit('change', page)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const pages = computed(() => {
  const last = props.meta?.last_page || 1
  const current = props.meta?.current_page || 1
  const result = []
  const add = (value, label = String(value), disabled = false, active = false) => {
    result.push({ value, label, disabled, active })
  }

  add(1, '1', false, current === 1)
  if (current > 3) add(-1, '…', true)

  for (let p = Math.max(2, current - 1); p <= Math.min(last - 1, current + 1); p++) {
    add(p, String(p), false, current === p)
  }

  if (current < last - 2) add(-2, '…', true)
  if (last > 1) add(last, String(last), false, current === last)

  return result
})
</script>
