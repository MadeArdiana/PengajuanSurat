<template>
  <AppLayout>
    <div class="mx-auto max-w-2xl space-y-5">
      <div>
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Kop Surat</h2>
        <p class="text-sm text-slate-500">Pengaturan identitas instansi pada dokumen persetujuan PDF.</p>
      </div>

      <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
        <!-- Logo -->
        <div class="flex flex-wrap items-center gap-4">
          <div class="flex h-28 w-40 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
            <img
              v-if="logoPreview"
              :src="logoPreview"
              alt="Logo instansi"
              class="max-h-full max-w-full object-contain p-2"
            />
            <span v-else class="text-center text-xs text-slate-400">Belum ada logo</span>
          </div>
          <div class="min-w-0 flex-1">
            <label
              class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 transition hover:border-brand-400 hover:bg-brand-50"
            >
              <AppIcon name="image" :size="18" class="text-slate-400" />
              <span class="truncate text-sm font-medium text-slate-600">
                {{ logoFile ? logoFile.name : 'Upload logo (JPG/PNG, maks 2MB)' }}
              </span>
              <input type="file" accept="image/*" class="sr-only" @change="onLogo" />
            </label>
            <p class="mt-1 text-xs text-slate-400">Logo instansi di atas kop surat.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field v-model="form.instansi" label="Instansi" required />
          <Field v-model="form.alamat" label="Alamat" required />
          <Field v-model="form.telepon" label="Telepon" />
          <Field v-model="form.email" label="Email" type="email" />
          <Field v-model="form.website" label="Website" />
          <Field v-model="form.kota" label="Kota" />
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
          <input v-model="hapusLogo" type="checkbox" class="h-5 w-5 accent-rose-600" />
          Hapus logo saat ini
        </label>

        <p v-if="inlineError" class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" class="mt-0.5 shrink-0" />
          <span>{{ inlineError }}</span>
        </p>

        <div class="flex items-center justify-end gap-2">
          <button
            type="submit"
            class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
          >
            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
            <AppIcon v-else name="check" :size="18" />
            <span>{{ saving ? 'Menyimpan…' : 'Simpan Kop Surat' }}</span>
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import Field from '../../components/Field.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage, fileUrl } from '../../api/http'
import { useToastStore } from '../../stores/toast'

const toast = useToastStore()

const form = reactive({
  instansi: '',
  alamat: '',
  telepon: '',
  email: '',
  website: '',
  kota: '',
})

const logoFile = ref(null)
const logoPreview = ref('')
const hapusLogo = ref(false)
const saving = ref(false)
const inlineError = ref(null)

onMounted(load)

async function load() {
  try {
    const { data } = await http.get('/admin/kop-surat')
    Object.assign(form, data.kop)
    if (data.logo) {
      logoPreview.value = fileUrl(data.logo)
    }
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat kop surat.'))
  }
}

function onLogo(event) {
  const file = event.target.files[0] || null
  logoFile.value = file
  hapusLogo.value = false
  if (file) {
    logoPreview.value = URL.createObjectURL(file)
  }
}

async function submit() {
  saving.value = true
  inlineError.value = null
  try {
    const formData = new FormData()
    Object.entries(form).forEach(([key, value]) => formData.append(key, value || ''))
    if (logoFile.value) formData.append('logo', logoFile.value)
    if (hapusLogo.value) formData.append('hapus_logo', '1')

    const { data } = await http.post('/admin/kop-surat', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    toast.success(data.message)
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal menyimpan kop surat.')
  } finally {
    saving.value = false
  }
}
</script>