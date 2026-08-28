<template>
  <AppLayout>
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Kelola Kategori</h2>
          <p class="text-sm text-slate-500">Kelompokkan aplikasi agar lebih tertata dalam pengajuan akses.</p>
        </div>
        <RouterLink
          :to="{ name: 'admin.categories.create' }"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg"
        >
          <AppIcon name="plus" :size="18" />
          Tambah Kategori
        </RouterLink>
      </div>

      <div v-if="loading" class="space-y-3" aria-label="Memuat data">
        <div v-for="i in 3" :key="i" class="h-16 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div v-else-if="!categories.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="inbox" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Belum ada kategori</p>
        <p class="mt-1 text-sm text-slate-400">Tambahkan kategori pertama Anda.</p>
      </div>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <article
          v-for="(category, i) in categories"
          :key="category.id"
          class="animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg"
          :style="{ animationDelay: i * 40 + 'ms' }"
        >
          <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
            <div class="min-w-0">
              <h3 class="text-base font-bold text-slate-900">{{ category.name }}</h3>
              <p v-if="category.description" class="mt-0.5 text-sm text-slate-500">{{ category.description }}</p>
              <p class="mt-1 text-xs font-semibold text-slate-400">
                {{ category.apps_count }} aplikasi
              </p>
            </div>
            <div class="flex items-center gap-1">
              <RouterLink
                :to="{ name: 'admin.categories.edit', params: { id: category.id } }"
                class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-brand-600"
                title="Ubah"
                aria-label="Ubah kategori"
              >
                <AppIcon name="edit" :size="18" />
              </RouterLink>
              <button
                type="button"
                class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                title="Hapus"
                aria-label="Hapus kategori"
                :disabled="category.apps_count > 0"
                @click="destroyCategory(category)"
              >
                <AppIcon name="trash" :size="18" />
              </button>
            </div>
          </div>
        </article>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'

const toast = useToastStore()
const categories = ref([])
const loading = ref(true)

onMounted(load)

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/admin/categories')
    categories.value = data.categories
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat kategori.'))
  } finally {
    loading.value = false
  }
}

async function destroyCategory(category) {
  if (category.apps_count > 0) {
    toast.error('Kategori masih memiliki aplikasi dan tidak dapat dihapus.')
    return
  }
  if (!window.confirm(`Hapus kategori "${category.name}"?`)) return
  try {
    const { data } = await http.delete(`/admin/categories/${category.id}`)
    toast.success(data.message)
    categories.value = categories.value.filter((c) => c.id !== category.id)
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal menghapus kategori.'))
  }
}
</script>