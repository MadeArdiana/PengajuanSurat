<template>
  <div class="space-y-4">
    <div class="mb-8 flex flex-col items-center text-center">
      <span class="mb-4 flex h-20 w-20 items-center justify-center rounded-2xl bg-white shadow-lg ring-1 ring-slate-200">
        <img :src="logoUrl" alt="Logo PT. BPR Bank Daerah Bangli" class="h-16 w-16 object-contain" />
      </span>
      <h1 class="text-xl font-extrabold tracking-tight text-brand-950 sm:text-2xl">PT. BPR Bank Daerah Bangli</h1>
      <p class="mt-2 text-sm text-slate-500">Portal Pengajuan Akses — masuk untuk mengelola dan menyetujui pengajuan akses aplikasi.</p>
    </div>

    <form class="space-y-4" @submit.prevent="onSubmit">
      <div class="space-y-1.5">
        <label for="email" class="block text-sm font-semibold text-slate-700">Email</label>
        <input
          id="email"
          v-model="form.email"
          type="email"
          autocomplete="email"
          required
          placeholder="nama@perusahaan.id"
          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
        />
      </div>

      <div class="space-y-1.5">
        <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          autocomplete="current-password"
          required
          placeholder="••••••••"
          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
        />
      </div>

      <div
        v-if="errorMessage"
        class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm font-medium text-rose-700"
        role="alert"
      >
        <p class="flex items-center gap-2">
          <AppIcon name="alert" :size="17" />
          <span>{{ errorMessage }}</span>
        </p>
        <p v-if="attemptedEmail" class="pl-6 text-xs font-normal text-rose-500">
          Email yang dicoba: <span class="font-mono">{{ attemptedEmail }}</span>
        </p>
      </div>

      <button
        type="submit"
        class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-3 text-base font-bold text-white shadow-lg shadow-brand-600/25 transition hover:-translate-y-0.5 hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
        :disabled="auth.loading"
      >
        <span v-if="auth.loading" class="h-5 w-5 animate-spin rounded-full border-2 border-white/40 border-t-white" />
        <span v-else><AppIcon name="arrowRight" :size="18" /></span>
        <span>{{ auth.loading ? 'Memproses…' : 'Masuk' }}</span>
      </button>
    </form>

    <p class="text-center text-xs text-slate-400">
      Gunakan akun yang telah didaftarkan oleh administrator sistem.
    </p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from './AppIcon.vue'
import logoUrl from '../assets/logo.png'
import { extractMessage } from '../api/http'
import { useAuthStore, homeFor } from '../stores/auth'

const props = defineProps({
  redirect: { type: String, default: '' },
})

const auth = useAuthStore()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const errorMessage = ref(null)
const attemptedEmail = ref('')

async function onSubmit() {
  errorMessage.value = null
  attemptedEmail.value = ''
  try {
    const user = await auth.login({ email: form.email, password: form.password })
    router.push({ name: props.redirect || homeFor(user.role) })
  } catch (error) {
    attemptedEmail.value = form.email
    errorMessage.value = extractMessage(error, 'Tidak dapat terhubung ke server. Pastikan API aktif di http://localhost:8000.')
  }
}
</script>