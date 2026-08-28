<template>
  <Teleport to="body">
    <transition name="modal">
      <div v-if="open" class="fixed inset-0 z-[90] flex items-end justify-center p-0 sm:items-center sm:p-6">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" aria-hidden="true" @click="emit('close')" />

        <div class="relative z-10 flex max-h-[92dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
          <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">{{ title }}</h3>
              <p class="mt-0.5 text-xs text-slate-500">Pengajuan #{{ pengajuan.id }} · dari {{ pengajuan.user?.name }}</p>
            </div>
            <button
              type="button"
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
              aria-label="Tutup"
              @click="emit('close')"
            >
              <AppIcon name="close" :size="20" />
            </button>
          </div>

          <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
            <!-- Action selector -->
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1.5">
              <button
                type="button"
                class="flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition"
                :class="action === 'approve'
                  ? 'bg-white text-emerald-600 shadow-sm ring-1 ring-inset ring-slate-200'
                  : 'text-slate-500 hover:text-slate-700'"
                @click="action = 'approve'"
              >
                <AppIcon name="checkCircle" :size="17" />
                Setujui
              </button>
              <button
                type="button"
                class="flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition"
                :class="action === 'reject'
                  ? 'bg-white text-rose-600 shadow-sm ring-1 ring-inset ring-slate-200'
                  : 'text-slate-500 hover:text-slate-700'"
                @click="action = 'reject'"
              >
                <AppIcon name="alert" :size="17" />
                Tolak
              </button>
            </div>

            <!-- Barcode upload (approve only) -->
            <div v-if="action === 'approve'">
              <label class="mb-1.5 block text-sm font-semibold text-slate-700">
                Upload Barcode <span class="text-rose-500">*</span>
              </label>
              <label
                class="flex min-h-14 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-4 transition"
                :class="selectedFile ? 'border-emerald-300 bg-emerald-50' : 'border-slate-300 bg-slate-50 hover:border-brand-400 hover:bg-brand-50'"
              >
                <AppIcon name="image" :size="20" class="text-slate-400" />
                <span class="truncate text-sm font-medium text-slate-700">
                  {{ selectedFile ? selectedFile.name : 'Pilih file barcode (JPG/PNG, maks 2MB)' }}
                </span>
                <input ref="fileInput" type="file" accept="image/*" class="sr-only" @change="onFile" />
              </label>
              <p v-if="error === 'barcode'" class="mt-1 text-xs font-medium text-rose-600">Barcode wajib diunggah saat menyetujui.</p>
              <p class="mt-1 text-xs text-slate-400">Wajib diunggah saat menyetujui pengajuan.</p>
            </div>

            <!-- Catatan -->
            <div>
              <label class="mb-1.5 block text-sm font-semibold text-slate-700">
                Catatan
                <span v-if="action === 'reject'" class="text-rose-500">*</span>
                <span v-else class="text-slate-400">(opsional)</span>
              </label>
              <textarea
                v-model="catatan"
                rows="3"
                placeholder="Tulis catatan untuk pemohon…"
                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base leading-relaxed text-slate-800 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
              />
              <p v-if="error === 'catatan'" class="mt-1 text-xs font-medium text-rose-600">Catatan wajib diisi saat menolak.</p>
            </div>

            <div
              v-if="action === 'approve'"
              class="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5 text-xs leading-relaxed text-emerald-800"
            >
              Barcode Anda akan disimpan sebagai tanda tangan digital pada dokumen persetujuan.
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-4">
            <button
              type="button"
              class="flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-200"
              @click="emit('close')"
            >
              Batal
            </button>
            <button
              type="button"
              class="flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-sm transition disabled:cursor-not-allowed disabled:opacity-60"
              :class="action === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
              :disabled="loading"
              @click="submit"
            >
              <AppIcon v-if="!loading" :name="action === 'approve' ? 'check' : 'alert'" :size="18" />
              <span v-if="loading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
              <span>{{ action === 'approve' ? agreeLabel : 'Tolak Pengajuan' }}</span>
            </button>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { reactive, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  pengajuan: { type: Object, default: () => ({}) },
  title: { type: String, default: 'Tindakan Pengajuan' },
  agreeLabel: { type: String, default: 'Setujui' },
  loading: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'submit'])

const action = ref('approve')
const catatan = ref('')
const selectedFile = ref(null)
const fileInput = ref(null)
const error = ref(null)

watch(
  () => props.open,
  (open) => {
    if (open) {
      action.value = 'approve'
      catatan.value = ''
      selectedFile.value = null
      error.value = null
    }
  },
)

function onFile(event) {
  selectedFile.value = event.target.files[0] || null
  if (selectedFile.value) error.value = null
}

function submit() {
  if (action.value === 'approve' && !selectedFile.value) {
    error.value = 'barcode'
    return
  }
  if (action.value === 'reject' && !catatan.value.trim()) {
    error.value = 'catatan'
    return
  }
  emit('submit', {
    action: action.value,
    catatan: catatan.value.trim(),
    barcode: selectedFile.value,
  })
}

defineExpose({ openPicker: () => fileInput.value?.click() })
</script>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
  transition: transform 0.2s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
  transform: translateY(16px);
}
</style>