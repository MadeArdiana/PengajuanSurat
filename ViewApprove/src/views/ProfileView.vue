<template>
  <AppLayout>
    <div class="mx-auto max-w-2xl">
      <form class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="save">
        <div class="flex items-center gap-3">
          <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
            <AppIcon name="user" :size="22" />
          </span>
          <div>
            <h2 class="text-base font-bold text-slate-900">Profil Saya</h2>
            <p class="text-xs text-slate-500">Lengkapi data diri agar dapat membuat pengajuan.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field v-model="form.name" label="Nama Lengkap" required />
          <Field v-model="form.username" label="Username" required />
          <Field v-model="form.nik" label="NIK" required />
          <Field v-model="form.email" label="Email" type="email" required />
          <Field v-model="form.phone" label="No. HP" />
          <Field v-model="form.nip" label="NIP" />
          <Field v-model="form.jabatan" label="Jabatan" />
          <Field v-model="form.departemen" label="Departemen" />
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
          <p class="mb-3 text-sm font-semibold text-slate-700">Ubah Password <span class="font-normal text-slate-400">(opsional)</span></p>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field v-model="password.current_password" label="Password Saat Ini" type="password" />
            <Field v-model="password.new_password" label="Password Baru (min 8 karakter)" type="password" />
            <Field v-model="password.new_password_confirmation" label="Konfirmasi Password Baru" type="password" />
          </div>
        </div>

        <div v-if="inlineError" class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" />
          <span>{{ inlineError }}</span>
        </div>

        <div class="flex items-center justify-end gap-2">
          <button
            type="submit"
            class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
          >
            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
            <AppIcon v-else name="check" :size="18" />
            <span>Simpan Profil</span>
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import Field from '../components/Field.vue'
import AppLayout from '../layouts/AppLayout.vue'
import http, { extractMessage } from '../api/http'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'

const auth = useAuthStore()
const toast = useToastStore()

const form = reactive({
  name: '',
  username: '',
  nik: '',
  email: '',
  phone: '',
  nip: '',
  jabatan: '',
  departemen: '',
})

const password = reactive({
  current_password: '',
  new_password: '',
  new_password_confirmation: '',
})

const saving = ref(false)
const inlineError = ref(null)

onMounted(async () => {
  if (!auth.user) await auth.loadUser()
  const user = auth.user || {}
  Object.assign(form, {
    name: user.name || '',
    username: user.username || '',
    nik: user.nik || '',
    email: user.email || '',
    phone: user.phone || '',
    nip: user.nip || '',
    jabatan: user.jabatan || '',
    departemen: user.departemen || '',
  })
})

async function save() {
  saving.value = true
  inlineError.value = null
  try {
    const payload = { ...form }
    if (password.new_password) {
      payload.current_password = password.current_password
      payload.password = password.new_password
      payload.password_confirmation = password.new_password_confirmation
    }
    const { data } = await http.put('/profile', payload)
    auth.setUser(data.user)
    toast.success(data.message || 'Profil berhasil diperbarui.')
    password.current_password = ''
    password.new_password = ''
    password.new_password_confirmation = ''
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal menyimpan profil.')
  } finally {
    saving.value = false
  }
}
</script>