<template>
  <Teleport to="body">
    <transition name="modal">
      <div v-if="open" class="fixed inset-0 z-[90] flex items-end justify-center p-0 sm:items-center sm:p-6">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" aria-hidden="true" @click="emit('close')" />

        <div class="relative z-10 flex max-h-[92dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
          <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
              <h3 class="text-base font-bold text-slate-900">Atur Tanda Tangan Dokumen</h3>
              <p class="mt-0.5 text-xs text-slate-500">Pengajuan #{{ pengajuan.id }} · pilih susunan sebelum unduh PDF</p>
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
            <!-- Mode Toggle -->
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1.5">
              <button
                type="button"
                class="flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition"
                :class="mode === 'grid'
                  ? 'bg-white text-brand-600 shadow-sm ring-1 ring-inset ring-brand-200'
                  : 'text-slate-500 hover:text-slate-700'"
                @click="mode = 'grid'"
              >
                <AppIcon name="grid" :size="17" />
                Grid
              </button>
              <button
                type="button"
                class="flex min-h-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition"
                :class="mode === 'free'
                  ? 'bg-white text-brand-600 shadow-sm ring-1 ring-inset ring-brand-200'
                  : 'text-slate-500 hover:text-slate-700'"
                @click="mode = 'free'"
              >
                <AppIcon name="move" :size="17" />
                Bebas
              </button>
            </div>

            <!-- Grid Mode -->
            <div v-if="mode === 'grid'" class="space-y-4">
              <!-- Preset -->
              <div>
                <p class="mb-1.5 text-sm font-semibold text-slate-700">Susunan cepat</p>
                <div class="grid grid-cols-3 gap-2">
                  <button
                    v-for="preset in presets"
                    :key="preset.label"
                    type="button"
                    class="min-h-11 rounded-xl px-2 text-xs font-semibold transition ring-1 ring-inset"
                    :class="activePreset === preset.label
                      ? 'bg-brand-50 text-brand-700 ring-brand-300'
                      : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                    @click="applyPreset(preset)"
                  >
                    {{ preset.label }}
                  </button>
                </div>
              </div>

              <!-- Columns -->
              <div>
                <p class="mb-1.5 text-sm font-semibold text-slate-700">Kolom per baris</p>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    v-for="n in [3, 2]"
                    :key="n"
                    type="button"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold transition ring-1 ring-inset"
                    :class="columns === n
                      ? 'bg-brand-600 text-white shadow-sm ring-brand-600'
                      : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50'"
                    @click="setColumns(n)"
                  >
                    {{ n }} kolom
                  </button>
                </div>
              </div>

              <!-- Order list -->
              <div>
                <p class="mb-1.5 text-sm font-semibold text-slate-700">Urutan penanda tangan</p>
                <ul class="space-y-2">
                  <li
                    v-for="(key, index) in order"
                    :key="key"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2"
                  >
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                      {{ index + 1 }}
                    </span>
                    <span class="min-w-0 flex-1">
                      <span class="block truncate text-sm font-semibold text-slate-800">{{ signerName(key) }}</span>
                      <span class="block text-xs text-slate-400">{{ signerRole(key) }}</span>
                    </span>
                    <button
                      type="button"
                      class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"
                      aria-label="Naikkan urutan"
                      :disabled="index === 0"
                      @click="move(index, -1)"
                    >
                      <AppIcon name="arrowUp" :size="18" />
                    </button>
                    <button
                      type="button"
                      class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"
                      aria-label="Turunkan urutan"
                      :disabled="index === order.length - 1"
                      @click="move(index, 1)"
                    >
                      <AppIcon name="arrowDown" :size="18" />
                    </button>
                  </li>
                </ul>
              </div>

              <!-- Preview -->
              <div>
                <p class="mb-1.5 text-sm font-semibold text-slate-700">Pratinjau tata letak</p>
                <div class="grid gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3" :style="{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }">
                  <div
                    v-for="(cell, index) in paddedCells"
                    :key="index"
                    class="flex min-h-16 flex-col items-center justify-center rounded-lg px-1 py-2 text-center"
                    :class="cell ? 'bg-white ring-1 ring-inset ring-brand-200' : 'border border-dashed border-slate-200'"
                  >
                    <template v-if="cell">
                      <AppIcon name="pen" :size="15" class="mb-1 text-brand-500" />
                      <span class="w-full truncate text-[11px] sm:text-sm md:text-base font-semibold text-slate-700">{{ cell.name }}</span>
                    </template>
                    <span v-else class="text-[11px] sm:text-sm md:text-base text-slate-300">kosong</span>
                  </div>
                </div>
                <p class="mt-1 text-xs text-slate-400">Pratinjau posisi slot pada dokumen PDF.</p>
              </div>
            </div>

            <!-- Free (Drag) Mode -->
            <div v-if="mode === 'free'" class="space-y-4">
              <p class="text-sm text-slate-600">
                Geser tiap penanda tangan ke posisi yang diinginkan. Posisi dihitung sebagai persen dari area tanda tangan (lebar/tinggi).
              </p>

              <!-- Canvas -->
              <div class="relative min-h-[280px] rounded-xl border border-slate-200 bg-white overflow-hidden" ref="canvasRef">
                <!-- Grid guide -->
                <div class="absolute inset-0 pointer-events-none" style="background-image:
                  linear-gradient(rgba(148,163,184,0.15) 1px, transparent 1px),
                  linear-gradient(90deg, rgba(148,163,184,0.15) 1px, transparent 1px);
                  background-size: 5% 5%;">
                </div>

                <div
                  v-for="(pos, key) in positions"
                  :key="key"
                  class="absolute select-none touch-none"
                  :style="{
                    left: pos.x + '%',
                    top: pos.y + '%',
                    transform: 'translate(-50%, -50%)',
                    zIndex: draggingKey === key ? 10 : (selectedKey === key ? 5 : 1),
                  }"
                >
                  <div
                    class="cursor-move rounded-xl bg-white ring-2 p-2 shadow-md transition hover:ring-brand-400 hover:shadow-lg"
                    :class="[
                      draggingKey === key ? 'ring-brand-500' : '',
                      selectedKey === key ? 'ring-4 ring-amber-400 bg-amber-50' : 'ring-brand-300',
                    ]"
                    @pointerdown="startDrag(key, $event)"
                    @pointermove="onDrag($event)"
                    @pointerup="endDrag"
                    @pointerleave="endDrag"
                    @pointercancel="endDrag"
                    @click="handleClick(key)"
                  >
                    <AppIcon name="pen" :size="16" class="mb-0.5 text-brand-500" />
                    <div class="w-28 text-center">
                      <span class="block truncate text-xs sm:text-sm md:text-base font-semibold text-slate-800">{{ signerName(key) }}</span>
                      <span class="block text-[10px] sm:text-xs md:text-sm text-slate-400">{{ signerRole(key) }}</span>
                    </div>
                    <div class="mt-1 text-[10px] sm:text-xs md:text-sm text-slate-300 font-mono">{{ pos.x.toFixed(1) }}%, {{ pos.y.toFixed(1) }}%</div>
                  </div>
                </div>
              </div>

              <!-- Controls -->
              <div class="space-y-3">
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold transition ring-1 ring-inset bg-white text-slate-600 ring-slate-200 hover:bg-slate-50"
                    @click="resetToGrid"
                  >
                    <AppIcon name="rotateCcw" :size="17" />
                    Reset ke Grid
                  </button>
                  <button
                    type="button"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold transition ring-1 ring-inset bg-slate-100 text-slate-600 ring-slate-200 hover:bg-slate-200"
                    @click="distributeEvenly"
                  >
                    <AppIcon name="alignJustify" :size="17" />
                    Rata
                  </button>
                </div>

                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800" v-if="hasOverlap">
                  <AppIcon name="alert" :size="15" class="inline-block mr-1 align-middle" />
                  <span>Ada tumpang tindih posisi — periksa sebelum unduh.</span>
                </div>
              </div>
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
              class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="downloading"
              @click="confirmDownload"
            >
              <span v-if="downloading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
              <AppIcon v-else name="download" :size="18" />
              <span>{{ downloading ? 'Menyiapkan…' : 'Unduh PDF' }}</span>
            </button>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { computed, ref, watch, onMounted } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  pengajuan: { type: Object, default: () => ({}) },
  downloading: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'confirm'])

const mode = ref('grid')
const columns = ref(3)
const order = ref([])
const activePreset = ref('Standar')

// Drag state
const positions = ref({})
const draggingKey = ref(null)
const dragStart = ref({ x: 0, y: 0 })
const canvasRef = ref(null)

// Swap state
const selectedKey = ref(null)

const approvedAtasan = computed(() =>
  (props.pengajuan.atasan || []).filter((a) => a.approved_at),
)

const defaultOrder = computed(() => {
  const keys = approvedAtasan.value.map((a) => `atasan:${a.id}`)
  keys.splice(Math.min(2, keys.length), 0, 'pengaju')
  keys.push('direktur')
  return keys
})

const signerKeys = computed(() => {
  const keys = approvedAtasan.value.map((a) => `atasan:${a.id}`)
  keys.push('pengaju')
  keys.push('direktur')
  return keys
})

const presets = [
  { label: 'Standar', columns: 3 },
  { label: 'Kompak', columns: 2 },
  { label: 'Pengaju Tengah', columns: 3 },
]

const paddedCells = computed(() => {
  const total = Math.ceil(order.value.length / columns.value) * columns.value
  const cells = []
  for (let i = 0; i < total; i += 1) {
    const key = order.value[i]
    cells.push(key ? { name: signerName(key) } : null)
  }
  return cells
})

// Overlap detection (simple bbox check on canvas %)
const hasOverlap = computed(() => {
  const items = Object.entries(positions.value)
  for (let i = 0; i < items.length; i++) {
    for (let j = i + 1; j < items.length; j++) {
      const a = items[i][1]
      const b = items[j][1]
      // approximate cell size ~15% width, 12% height
      if (Math.abs(a.x - b.x) < 15 && Math.abs(a.y - b.y) < 12) return true
    }
  }
  return false
})

watch(
  () => props.open,
  (open) => {
    if (open) reset()
  },
)

watch(
  () => mode.value,
  () => {
    selectedKey.value = null
  },
)

function reset() {
  activePreset.value = 'Standar'
  mode.value = 'grid'
  columns.value = 3
  order.value = [...defaultOrder.value]
  initPositions()
}

function initPositions() {
  // Initialize positions from grid layout (even distribution)
  const keys = signerKeys.value
  const cols = 3
  const rows = Math.ceil(keys.length / cols)
  const newPositions = {}
  keys.forEach((key, idx) => {
    const col = idx % cols
    const row = Math.floor(idx / cols)
    // Center of each grid cell
    newPositions[key] = {
      x: (col + 0.5) * (100 / cols),
      y: (row + 0.5) * (100 / rows),
    }
  })
  positions.value = newPositions
}

function applyPreset(preset) {
  activePreset.value = preset.label
  columns.value = preset.columns
  const keys = approvedAtasan.value.map((a) => `atasan:${a.id}`)

  if (preset.label === 'Pengaju Tengah') {
    keys.splice(Math.min(1, keys.length), 0, 'pengaju')
    keys.push('direktur')
  } else {
    keys.splice(Math.min(2, keys.length), 0, 'pengaju')
    keys.push('direktur')
  }
  order.value = keys
  activePreset.value = preset.label
  // Update positions to match new order
  initPositions()
}

function setColumns(n) {
  columns.value = n
  activePreset.value = ''
  initPositions()
}

function move(index, direction) {
  const target = index + direction
  if (target < 0 || target >= order.value.length) return
  const next = [...order.value]
  ;[next[index], next[target]] = [next[target], next[index]]
  order.value = next
  activePreset.value = ''
  initPositions()
}

function signerEntry(key) {
  if (key === 'pengaju') {
    return { name: props.pengajuan.user?.name || 'Pengaju', role: 'Pengaju' }
  }
  if (key === 'direktur') {
    return { name: props.pengajuan.direktur?.name || 'Direktur', role: 'Direktur' }
  }
  const id = Number(key.split(':')[1])
  const atasan = approvedAtasan.value.find((a) => a.id === id)
  if (!atasan) return { name: key, role: 'Atasan' }
  return { name: atasan.name, role: atasan.jabatan || 'Atasan' }
}

function signerName(key) {
  return signerEntry(key).name
}

function signerRole(key) {
  return signerEntry(key).role
}

// Drag handlers
function startDrag(key, event) {
  if (!canvasRef.value) return
  draggingKey.value = key
  const rect = canvasRef.value.getBoundingClientRect()
  dragStart.value = {
    x: event.clientX - rect.left,
    y: event.clientY - rect.top,
  }
  event.target.setPointerCapture(event.pointerId)
}

function onDrag(event) {
  if (!draggingKey.value || !canvasRef.value) return
  const rect = canvasRef.value.getBoundingClientRect()
  const x = ((event.clientX - rect.left) / rect.width) * 100
  const y = ((event.clientY - rect.top) / rect.height) * 100
  // Clamp to 0-100 with small margin so label stays visible
  positions.value = {
    ...positions.value,
    [draggingKey.value]: {
      x: Math.max(5, Math.min(95, x)),
      y: Math.max(5, Math.min(95, y)),
    },
  }
}

function endDrag() {
  draggingKey.value = null
}

// Click-to-swap handler
function handleClick(key) {
  if (draggingKey.value) return // Ignore if just finished dragging

  if (selectedKey.value === null) {
    // First click - select this signer
    selectedKey.value = key
  } else if (selectedKey.value === key) {
    // Click same signer - deselect
    selectedKey.value = null
  } else {
    // Second click on different signer - swap positions
    const pos1 = positions.value[selectedKey.value]
    const pos2 = positions.value[key]
    if (pos1 && pos2) {
      positions.value = {
        ...positions.value,
        [selectedKey.value]: { ...pos2 },
        [key]: { ...pos1 },
      }
    }
    selectedKey.value = null
  }
}

function resetToGrid() {
  mode.value = 'grid'
  selectedKey.value = null
  initPositions()
}

function distributeEvenly() {
  // 1. Get current positions, sorted by Y then X (top-to-bottom, left-to-right)
  const entries = Object.entries(positions.value)
  entries.sort((a, b) => a[1].y - b[1].y || a[1].x - b[1].x)

  // 2. Use Grid mode's column setting (2 or 3)
  const cols = columns.value
  const count = entries.length
  const rows = Math.ceil(count / cols)

  // 3. Reassign evenly preserving sorted order
  const newPositions = {}
  entries.forEach(([key], idx) => {
    const col = idx % cols
    const row = Math.floor(idx / cols)
    newPositions[key] = {
      x: (col + 0.5) * (100 / cols),
      y: (row + 0.5) * (100 / rows),
    }
  })

  positions.value = newPositions
}

function confirmDownload() {
  if (mode.value === 'grid') {
    emit('confirm', {
      columns: columns.value,
      order: [...order.value],
    })
  } else {
    emit('confirm', {
      positions: { ...positions.value },
    })
  }
}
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