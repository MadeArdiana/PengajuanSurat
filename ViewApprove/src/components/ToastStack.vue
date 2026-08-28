<template>
  <div class="fixed inset-x-0 top-0 z-[100] flex flex-col items-center gap-2 px-4 pt-4 sm:right-4 sm:left-auto sm:items-end" aria-live="polite">
    <transition-group name="toast">
      <div
        v-for="item in store.items"
        :key="item.id"
        class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-lg"
        :class="toneOf(item.kind).border"
        role="status"
      >
        <span
          class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-white"
          :class="toneOf(item.kind).iconBg"
        >
          <AppIcon :name="toneOf(item.kind).icon" :size="18" />
        </span>
        <p class="flex-1 text-sm font-medium leading-snug text-slate-800" v-text="item.text" />
        <button
          type="button"
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
          aria-label="Tutup notifikasi"
          @click="store.dismiss(item.id)"
        >
          <AppIcon name="close" :size="18" />
        </button>
      </div>
    </transition-group>
  </div>
</template>

<script setup>
import { useToastStore } from '../stores/toast'
import AppIcon from './AppIcon.vue'

const store = useToastStore()

const tones = {
  success: { icon: 'checkCircle', iconBg: 'bg-emerald-500', border: 'border-emerald-200' },
  error: { icon: 'alert', iconBg: 'bg-rose-500', border: 'border-rose-200' },
  warning: { icon: 'alert', iconBg: 'bg-amber-500', border: 'border-amber-200' },
}

function toneOf(kind) {
  return tones[kind] || tones.success
}
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition: all 0.25s ease;
}

.toast-enter-from {
  opacity: 0;
  transform: translateY(-8px);
}

.toast-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>