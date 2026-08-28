<template>
  <AppLayout>
    <div class="mx-auto max-w-2xl">
      <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
        <div class="flex items-center gap-3">
          <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
            <AppIcon name="users" :size="22" />
          </span>
          <div>
            <h2 class="text-base font-bold text-slate-900">{{ isEdit ? 'Ubah Akun' : 'Tambah Akun' }}</h2>
            <p class="text-xs text-slate-500">Akun dapat dipilih sebagai pelapor, atasan, atau direktur.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="space-y-1.5 sm:col-span-2">
            <label for="role" class="block text-sm font-semibold text-slate-700">Role <span class="text-rose-500">*</span></label>
            <select
              id="role"
              v-model="form.role"
              required
              class="h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base text-slate-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            >
              <option v-for="opt in ROLE_OPTIONS" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <p class="text-xs text-slate-400">Role menentukan halaman dan menu yang dapat diakses akun.</p>
          </div>

          <div class="space-y-1.5 sm:col-span-2">
            <label for="name" class="block text-sm font-semibold text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input
              id="name"
              v-model.trim="form.name"
              type="text"
              required
              placeholder="Contoh: Budi Santoso"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <div class="space-y-1.5">
            <label for="email" class="block text-sm font-semibold text-slate-700">Email <span class="text-rose-500">*</span></label>
            <input
              id="email"
              v-model.trim="form.email"
              type="email"
              required
              :disabled="form.role === 'admin' && isSelf"
              placeholder="nama@domain.com"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400"
            />
          </div>

          <div class="space-y-1.5">
            <label for="username" class="block text-sm font-semibold text-slate-700">Username <span class="text-rose-500">*</span></label>
            <input
              id="username"
              v-model.trim="form.username"
              type="text"
              required
              placeholder="nama_lengkap"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <div v-if="!isSelf" class="space-y-1.5 sm:col-span-2">
            <label for="password" class="block text-sm font-semibold text-slate-700">
              Kata Sandi <span class="text-rose-500">*</span>
              <span v-if="isEdit" class="font-normal text-slate-400">(biarkan kosong jika tidak diubah)</span>
            </label>
            <input
              id="password"
              v-model="form.password"
              type="password"
              autocomplete="new-password"
              :required="!isEdit"
              minlength="8"
              placeholder="Minimal 8 karakter"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
            <p v-if="isEdit" class="text-xs text-slate-400">Kosongkan untuk mempertahankan kata sandi saat ini.</p>
          </div>

          <div class="space-y-1.5">
            <label for="nik" class="block text-sm font-semibold text-slate-700">NIK</label>
            <input
              id="nik"
              v-model.trim="form.nik"
              type="text"
              maxlength="50"
              placeholder="Nomor induk kependudukan"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none sm:py-3"
            />
          </div>

          <div class="space-y-1.5">
            <label for="nip" class="block text-sm font-semibold text-slate-700">NIP</label>
            <input
              id="nip"
              v-model.trim="form.nip"
              type="text"
              maxlength="50"
              placeholder="Nomor induk pegawai"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <div class="space-y-1.5">
            <label for="phone" class="block text-sm font-semibold text-slate-700">Telepon</label>
            <input
              id="phone"
              v-model.trim="form.phone"
              type="tel"
              maxlength="50"
              placeholder="08xxxxxxxxxx"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <div class="space-y-1.5">
            <label for="jabatan" class="block text-sm font-semibold text-slate-700">Jabatan</label>
            <input
              id="jabatan"
              v-model.trim="form.jabatan"
              type="text"
              maxlength="255"
              placeholder="Contoh: Kepala Divisi"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>

          <div class="space-y-1.5 sm:col-span-2">
            <label for="departemen" class="block text-sm font-semibold text-slate-700">Departemen</label>
            <input
              id="departemen"
              v-model.trim="form.departemen"
              type="text"
              maxlength="255"
              placeholder="Contoh: IT, Keuangan, HRD"
              class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
            />
          </div>
        </div>

        <p v-if="inlineError" class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" class="mt-0.5 shrink-0" />
          <span>{{ inlineError }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-end gap-2">
          <RouterLink
            :to="{ name: 'admin.users' }"
            class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
          >
            Batal
          </RouterLink>
          <button
            type="submit"
            class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
          >
            <span v-if="saving" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" />
            <AppIcon v-else name="check" :size="18" />
            <span>{{ saving ? 'Menyimpan…' : 'Simpan' }}</span>
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useAuthStore } from '../../stores/auth'
import { useToastStore } from '../../stores/toast'
import { ROLE_OPTIONS } from '../../utils/role'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToastStore()

const isEdit = computed(() => Boolean(route.params.id))
const isSelf = computed(() => isEdit.value && String(route.params.id) === String(auth.user?.id))

const form = reactive({
  role: 'user',
  name: '',
  username: '',
  email: '',
  phone: '',
  nik: '',
  nip: '',
  jabatan: '',
  departemen: '',
  password: '',
})
const saving = ref(false)
const inlineError = ref(null)

onMounted(() => {
  if (isEdit.value) loadExisting()
})

async function loadExisting() {
  try {
    const { data } = await http.get('/admin/users')
    const user = data.users.find((u) => String(u.id) === String(route.params.id))
    if (user) {
      form.role = user.role
      form.name = user.name
      form.username = user.username
      form.email = user.email || ''
      form.phone = user.phone || ''
      form.nik = user.nik || ''
      form.nip = user.nip || ''
      form.jabatan = user.jabatan || ''
      form.departemen = user.departemen || ''
    }
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat data akun.'))
  }
}

async function submit() {
  saving.value = true
  inlineError.value = null
  const payload = { ...form }
  if (isEdit.value && !payload.password.trim()) delete payload.password
  try {
    if (isEdit.value) {
      const { data } = await http.put(`/admin/users/${route.params.id}`, payload)
      toast.success(data.message)
    } else {
      const { data } = await http.post('/admin/users', payload)
      toast.success(data.message)
    }
    router.push({ name: 'admin.users' })
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal menyimpan akun.')
  } finally {
    saving.value = false
  }
}
</script>