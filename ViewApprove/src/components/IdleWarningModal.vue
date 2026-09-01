<template>
  <teleport to="body">
    <transition name="fade">
      <div
        v-if="visible"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
        @click.self="extend"
      >
        <div class="mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl animate-rise">
          <div class="mb-4 flex items-center gap-3">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600">
              <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
              </svg>
            </span>
            <div>
              <h3 class="text-lg font-bold text-slate-900">Sesi Akan Berakhir</h3>
              <p class="text-sm text-slate-500">Akun Anda akan logout otomatis</p>
            </div>
          </div>

          <div class="mb-5 flex items-center justify-center gap-2">
            <span class="text-4xl font-extrabold tabular-nums text-slate-900">{{ displayMinutes }}</span>
            <span class="text-lg font-semibold text-slate-400">:</span>
            <span class="text-4xl font-extrabold tabular-nums text-slate-900">{{ displaySeconds }}</span>
          </div>

          <p class="mb-5 text-center text-sm text-slate-500">
            Klik "Perpanjang" atau berinteraksi dengan halaman untuk memperpanjang sesi.
          </p>

          <div class="flex gap-3">
            <button
              type="button"
              class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
              @click="logout"
            >
              Keluar
            </button>
            <button
              type="button"
              class="flex-1 rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-brand-700"
              @click="extend"
            >
              Perpanjang
            </button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  countdown: { type: Number, default: 120 },
})

const emit = defineEmits(['update:modelValue', 'extend', 'logout'])

const remaining = ref(props.countdown)
let timer = null

const visible = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val),
})

const displayMinutes = computed(() => String(Math.floor(remaining.value / 60)).padStart(2, '0'))
const displaySeconds = computed(() => String(remaining.value % 60).padStart(2, '0'))

watch(visible, (show) => {
  if (show) {
    remaining.value = props.countdown
    startTimer()
  } else {
    stopTimer()
  }
})

function startTimer() {
  stopTimer()
  timer = setInterval(() => {
    if (remaining.value > 0) {
      remaining.value--
    } else {
      stopTimer()
      emit('logout')
    }
  }, 1000)
}

function stopTimer() {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

function extend() {
  emit('extend')
}

function logout() {
  stopTimer()
  emit('logout')
}

onUnmounted(stopTimer)
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
