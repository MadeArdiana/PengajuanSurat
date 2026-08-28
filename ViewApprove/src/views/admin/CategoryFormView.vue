<template>
  <AppLayout>
    <div class="mx-auto max-w-2xl">
      <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
        <div class="flex items-center gap-3">
          <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
            <AppIcon name="inbox" :size="22" />
          </span>
          <div>
            <h2 class="text-base font-bold text-slate-900">{{ isEdit ? 'Ubah Kategori' : 'Tambah Kategori' }}</h2>
            <p class="text-xs text-slate-500">Kelompokkan aplikasi berdasarkan fungsi atau divisi.</p>
          </div>
        </div>

        <div class="space-y-1.5">
          <label for="name" class="block text-sm font-semibold text-slate-700">Nama Kategori <span class="text-rose-500">*</span></label>
          <input
            id="name"
            v-model="form.name"
            type="text"
            required
            placeholder="Contoh: Keuangan"
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
          />
        </div>

        <div class="space-y-1.5">
          <label for="description" class="block text-sm font-semibold text-slate-700">Deskripsi</label>
          <textarea
            id="description"
            v-model="form.description"
            rows="4"
            placeholder="jelaskan bagian ini"
            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base leading-relaxed text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
          />
        </div>

        <p v-if="inlineError" class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
          <AppIcon name="alert" :size="17" class="mt-0.5 shrink-0" />
          <span>{{ inlineError }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-end gap-2">
          <RouterLink
            :to="{ name: 'admin.categories' }"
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
            <span>{{ saving ? 'Menyimpanâ€¦' : 'Simpan' }}</span>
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
const form = reactive({ name: '', description: '' })
const saving = ref(false)
const inlineError = ref(null)

onMounted(() => {
  if (isEdit.value) loadExisting()
})

async function loadExisting() {
  try {
    const { data } = await http.get('/admin/categories')
    const category = data.categories.find((c) => String(c.id) === String(route.params.id))
    if (category) {
      form.name = category.name
      form.description = category.description || ''
    }
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat data kategori.'))
  }
}

async function submit() {
  saving.value = true
  inlineError.value = null
  try {
    if (isEdit.value) {
      const { data } = await http.put(`/admin/categories/${route.params.id}`, { ...form })
      toast.success(data.message)
    } else {
      const { data } = await http.post('/admin/categories', { ...form })
      toast.success(data.message)
    }
    router.push({ name: 'admin.categories' })
  } catch (error) {
    inlineError.value = extractMessage(error, 'Gagal menyimpan kategori.')
  } finally {
    saving.value = false
  }
}
</script>