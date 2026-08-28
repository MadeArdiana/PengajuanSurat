<template>
  <AppLayout>
    <div class="mx-auto max-w-2xl">
      <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
        <div class="flex items-center gap-3">
          <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
            <AppIcon name="building" :size="22" />
          </span>
          <div>
            <h2 class="text-base font-bold text-slate-900">{{ isEdit ? 'Ubah Aplikasi' : 'Tambah Aplikasi' }}</h2>
            <p class="text-xs text-slate-500">Informasi aplikasi yang dapat diajukan aksesnya oleh pengguna.</p>
          </div>
        </div>

        <div class="space-y-1.5">
          <label for="category_id" class="block text-sm font-semibold text-slate-700">Kategori <span class="text-rose-500">*</span></label>
          <select
            id="category_id"
            v-model="form.category_id"
            required
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
          >
            <option value="" disabled>— Pilih Kategori —</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label for="name" class="block text-sm font-semibold text-slate-700">Nama Aplikasi <span class="text-rose-500">*</span></label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            placeholder="Contoh: Sistem Keuangan"
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
          />
        </div>

        <div class="space-y-1.5">
          <label for="description" class="block text-sm font-semibold text-slate-700">Deskripsi</label>
          <textarea
            id="description"
            v-model="form.description"
            rows="4"
            placeholder="Jelaskan aplikasi ini…"
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base leading-relaxed text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
          />
        </div>

        <p v-if="inlineError" class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" class="mt-0.5 shrink-0" />
          <span>{{ inlineError }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-end gap-2">
          <RouterLink
            :to="{ name: 'admin.apps' }"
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
import { onMounted, reactive, ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const isEdit = computed(() => Boolean(route.params.id))
const form = reactive({ category_id: '', name: '', description: '' })
const categories = ref([])
const saving = ref(false)
const inlineError = ref(null)

onMounted(async () => {
  try {
    const { data } = await http.get('/admin/categories')
    categories.value = data.categories
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat daftar kategori.'))
  }
  if (isEdit.value) loadExisting()
})

async function loadExisting() {
  try {
    const { data } = await http.get('/admin/apps')
    const app = data.apps.find((a) => String(a.id) === String(route.params.id))
    if (app) {
      form.category_id = app.category?.id || ''
      form.name = app.name
      form.description = app.description || ''
    }
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat data aplikasi.'))
  }
}

async function submit() {
  saving.value = true
  inlineError.value = null
  try {
    if (isEdit.value) {
      const { data } = await http.put(`/admin/apps/${route.params.id}`, { ...form })
      toast.success(data.message)
    } else {
      const { data } = await http.post('/admin/apps', { ...form })
      toast.success(data.message)
    }
    router.push({ name: 'admin.apps' })
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal menyimpan aplikasi.')
  } finally {
    saving.value = false
  }
}
</script>