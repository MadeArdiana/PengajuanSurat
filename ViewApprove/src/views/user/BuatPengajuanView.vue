<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Buat Pengajuan</h2>
          <p class="text-sm text-slate-500">Pilih atasan penerima persetujuan dan aplikasi yang ingin diakses.</p>
        </div>
        <RouterLink
          :to="{ name: 'user.dashboard' }"
          class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-slate-600 ring-1 ring-inset ring-slate-200 transition hover:bg-slate-50"
        >
          <AppIcon name="arrowLeft" :size="18" />
          Kembali
        </RouterLink>
      </div>

      <div
        v-if="options?.profile_incomplete"
        class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4"
        role="alert"
      >
        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white">
          <AppIcon name="alert" :size="18" />
        </span>
        <div class="flex-1">
          <p class="text-sm font-bold text-amber-800">Profil belum lengkap</p>
          <p class="mt-0.5 text-sm text-amber-700">
            Lengkapi username, NIK, NIP, jabatan, departemen, dan No. HP sebelum membuat pengajuan.
          </p>
          <RouterLink
            :to="{ name: 'profile.edit' }"
            class="mt-2 inline-flex min-h-10 items-center rounded-lg bg-amber-600 px-4 text-sm font-semibold text-white transition hover:bg-amber-700"
          >
            Lengkapi Profil
          </RouterLink>
        </div>
      </div>

      <form class="space-y-6" @submit.prevent="submit">
        <!-- Section 1: atasan -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <header class="mb-4">
            <h3 class="text-base font-bold text-slate-900">1 · Pilih Atasan Pemberi Persetujuan</h3>
            <p class="text-sm text-slate-500">Bisa memilih lebih dari satu atasan. Semua atasan harus menyetujui.</p>
          </header>

          <div v-if="options?.atasan_list?.length" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label
              v-for="atasan in options.atasan_list"
              :key="atasan.id"
              class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 transition"
              :class="selectedAtasan.has(atasan.id)
                ? 'border-brand-500 bg-brand-50 ring-1 ring-inset ring-brand-500'
                : 'border-slate-200 bg-white hover:border-brand-200 hover:bg-slate-50'"
            >
              <input
                type="checkbox"
                :value="atasan.id"
                class="mt-0.5 h-5 w-5 shrink-0 accent-brand-600"
                @change="onAtasanToggle(atasan.id)"
              />
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-400 to-brand-600 text-sm font-bold text-white">
                {{ initials(atasan.name) }}
              </span>
              <span class="min-w-0">
                <span class="block text-sm font-semibold text-slate-900">{{ atasan.name }}</span>
                <span class="block truncate text-xs text-slate-500">{{ atasan.username || atasan.email }}</span>
              </span>
            </label>
          </div>
          <p v-else class="text-sm italic text-slate-400">Tidak ada atasan yang tersedia.</p>
        </section>

        <!-- Section 2: sub-apps -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <header class="mb-4 space-y-3">
            <div>
              <h3 class="text-base font-bold text-slate-900">2 · Pilih Aplikasi yang Diminta</h3>
              <p class="text-sm text-slate-500">Pilih minimal satu sub-aplikasi.</p>
            </div>
            <div class="relative max-w-sm">
              <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                <AppIcon name="search" :size="17" />
              </span>
              <input
                v-model="search"
                type="search"
                placeholder="Cari aplikasi…"
                class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
              />
            </div>
          </header>

          <div v-if="loadingOptions" class="space-y-3">
            <div v-for="i in 2" :key="i" class="h-28 animate-pulse rounded-xl bg-slate-100" />
          </div>

          <div v-else class="space-y-4">
            <div v-for="group in filteredCategories" :key="group.id" class="space-y-3">
              <h3 class="flex items-center gap-2 rounded-xl bg-slate-100 px-4 py-2 text-sm font-bold uppercase tracking-wide text-slate-700">
                <AppIcon name="inbox" :size="16" class="text-brand-600" />
                {{ group.name }}
              </h3>
              <div
                v-for="app in group.apps"
                :key="app.id"
                class="overflow-hidden rounded-xl border border-slate-200"
              >
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 px-4 py-3">
                  <div class="flex items-center gap-2">
                    <AppIcon name="building" :size="17" class="text-brand-600" />
                    <span class="text-sm font-bold text-slate-800">{{ app.name }}</span>
                    <span v-if="app.description" class="hidden text-xs text-slate-500 sm:inline">— {{ app.description }}</span>
                  </div>
                  <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    <input
                      type="checkbox"
                      class="h-5 w-5 accent-brand-600"
                      :checked="allSubSelected(app)"
                      @change="toggleAll(app)"
                    />
                    Pilih semua
                  </label>
                </div>

                <div class="grid grid-cols-1 gap-2.5 p-4 sm:grid-cols-2 lg:grid-cols-3">
                  <label
                    v-for="sub in app.sub_apps"
                    :key="sub.id"
                    class="flex cursor-pointer items-center gap-2.5 rounded-lg border px-3 py-3 transition"
                    :class="selectedSubs.has(sub.id)
                      ? 'border-brand-500 bg-brand-50 ring-1 ring-inset ring-brand-500'
                      : 'border-slate-200 hover:border-brand-200 hover:bg-slate-50'"
                  >
                    <input type="checkbox" :value="sub.id" :checked="selectedSubs.has(sub.id)" class="h-5 w-5 shrink-0 accent-brand-600" @change="onSubToggle(sub.id)" />
                    <span class="text-sm font-medium text-slate-700">{{ sub.name }}</span>
                  </label>
                </div>
              </div>
            </div>

            <p v-if="!filteredCategories.length" class="rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">
              Tidak ada aplikasi yang cocok dengan pencarian.
            </p>
          </div>
        </section>

        <!-- Section 3: tanda tangan pengaju -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <header class="mb-4">
            <h3 class="text-base font-bold text-slate-900">3 · Tanda Tangan Pengaju</h3>
            <p class="text-sm text-slate-500">Wajib dilampirkan. Tanda tangan ditampilkan di kanan bawah dokumen surat.</p>
          </header>

          <div class="flex flex-wrap items-center gap-4">
            <div v-if="signaturePreview" class="rounded-xl border border-slate-200 bg-white p-2">
              <img :src="signaturePreview" alt="Pratinjau tanda tangan" class="h-20 w-44 object-contain sm:w-52" />
              <button
                type="button"
                class="mt-1 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                @click="clearSignature"
              >
                <AppIcon name="trash" :size="14" />
                Hapus
              </button>
            </div>
            <div class="min-w-0 flex-1">
              <label
                for="signature"
                class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-sm font-semibold text-slate-600 transition hover:border-brand-400 hover:bg-brand-50"
              >
                <AppIcon name="paperclip" :size="18" />
                <span class="truncate">{{ signatureFile ? signatureFile.name : 'Pilih file tanda tangan…' }}</span>
              </label>
              <input
                id="signature"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                class="sr-only"
                @change="onSignatureChange"
              />
              <p class="mt-2 text-xs text-slate-400">Format JPG/PNG/WebP, maksimal 2 MB.</p>
            </div>
          </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">
            <span class="font-bold text-brand-700">{{ selectedAtasan.size }}</span> atasan dipilih ·
            <span class="font-bold text-brand-700">{{ selectedSubs.size }}</span> sub-aplikasi dipilih
          </p>
          <button
            type="submit"
            class="flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving || options?.profile_incomplete"
          >
            <span v-if="saving" class="h-5 w-5 animate-spin rounded-full border-2 border-white/40 border-t-white" />
            <AppIcon v-else name="send" :size="18" />
            <span>{{ saving ? 'Mengirim…' : 'Kirim Pengajuan' }}</span>
          </button>
        </div>

        <p v-if="inlineError" class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" class="mt-0.5 shrink-0" />
          <span>{{ inlineError }}</span>
        </p>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'
import { initials } from '../../utils/format'

const router = useRouter()
const toast = useToastStore()

const options = ref(null)
const loadingOptions = ref(true)
const saving = ref(false)
const search = ref('')
const selectedAtasan = reactive(new Set())
const selectedSubs = reactive(new Set())
const inlineError = ref(null)
const signatureFile = ref(null)
const signaturePreview = ref('')

function onSignatureChange(event) {
  const file = event.target.files?.[0]
  signatureFile.value = file || null
  signaturePreview.value = file ? URL.createObjectURL(file) : ''
}

function clearSignature() {
  signatureFile.value = null
  signaturePreview.value = ''
  const input = document.getElementById('signature')
  if (input) input.value = ''
}

onMounted(loadOptions)

async function loadOptions() {
  try {
    const { data } = await http.get('/user/pengajuans/options')
    options.value = data
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat opsi pengajuan.'))
  } finally {
    loadingOptions.value = false
  }
}

const filteredCategories = computed(() => {
  if (!options.value) return []
  const q = search.value.trim().toLowerCase()
  return options.value.categories
    .map((category) => {
      const catMatch = q && category.name.toLowerCase().includes(q)
      const apps = category.apps
        .map((app) => {
          const appMatch = q && app.name.toLowerCase().includes(q)
          if (q && !catMatch && !appMatch) {
            return { ...app, sub_apps: app.sub_apps.filter((s) => s.name.toLowerCase().includes(q)) }
          }
          return { ...app, sub_apps: app.sub_apps }
        })
        .filter((app) => app.sub_apps.length > 0)
      return { ...category, apps }
    })
    .filter((category) => category.apps.length > 0)
})

function onAtasanToggle(id) {
  if (selectedAtasan.has(id)) {
    selectedAtasan.delete(id)
  } else {
    selectedAtasan.add(id)
  }
  // force reactivity for Set
  selectedAtasan.size
}

function onSubToggle(id) {
  if (selectedSubs.has(id)) {
    selectedSubs.delete(id)
  } else {
    selectedSubs.add(id)
  }
  selectedSubs.size
}

function allSubSelected(app) {
  return app.sub_apps.every((s) => selectedSubs.has(s.id))
}

function toggleAll(app) {
  const all = allSubSelected(app)
  app.sub_apps.forEach((s) => {
    if (all) {
      selectedSubs.delete(s.id)
    } else {
      selectedSubs.add(s.id)
    }
  })
  selectedSubs.size
}

async function submit() {
  inlineError.value = null
  if (!selectedAtasan.size) {
    inlineError.value = 'Pilih minimal satu atasan.'
    return
  }
  if (!selectedSubs.size) {
    inlineError.value = 'Pilih minimal satu aplikasi.'
    return
  }
  if (!signatureFile.value) {
    inlineError.value = 'Wajib melampirkan tanda tangan pengaju.'
    return
  }

  saving.value = true
  try {
    const formData = new FormData()
    selectedAtasan.forEach((id) => formData.append('atasan_ids[]', id))
    selectedSubs.forEach((id) => formData.append('sub_app_ids[]', id))
    formData.append('signature', signatureFile.value)
    const { data } = await http.post('/user/pengajuans', formData)
    toast.success(data.message)
    router.push({ name: 'user.dashboard' })
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal mengirim pengajuan.')
  } finally {
    saving.value = false
  }
}
</script>