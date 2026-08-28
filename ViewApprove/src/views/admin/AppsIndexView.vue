<template>
  <AppLayout>
    <div class="mx-auto max-w-4xl space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Kelola Aplikasi</h2>
          <p class="text-sm text-slate-500">Atur daftar aplikasi dan sub-aplikasi yang dapat diajukan aksesnya.</p>
        </div>
        <RouterLink
          :to="{ name: 'admin.apps.create' }"
          class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-md shadow-brand-600/20 transition hover:-translate-y-0.5 hover:bg-brand-700 hover:shadow-lg"
        >
          <AppIcon name="plus" :size="18" />
          Tambah Aplikasi
        </RouterLink>
      </div>

      <div v-if="loading" class="grid grid-cols-1 gap-4 lg:grid-cols-2" aria-label="Memuat data">
        <div v-for="i in 2" :key="i" class="h-48 animate-pulse rounded-2xl border border-slate-200 bg-white/70" />
      </div>

      <div v-else-if="!apps.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
          <AppIcon name="building" :size="26" />
        </div>
        <p class="text-sm font-semibold text-slate-700">Belum ada aplikasi</p>
        <p class="mt-1 text-sm text-slate-400">Tambahkan aplikasi pertama Anda.</p>
      </div>

      <div v-for="group in groups" :key="group.category?.id || 'none'" class="space-y-3">
        <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-brand-600">
          <AppIcon name="inbox" :size="15" />
          {{ group.category?.name || 'Tanpa Kategori' }}
        </h3>
        <div class="grid grid-cols-1 gap-5">
          <article
            v-for="(app, i) in group.apps"
            :key="app.id"
            class="animate-rise overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-lg"
            :style="{ animationDelay: i * 40 + 'ms' }"
          >
            <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
              <div class="min-w-0">
                <h4 class="text-base font-bold text-slate-900">{{ app.name }}</h4>
                <p v-if="app.description" class="mt-0.5 text-sm text-slate-500">{{ app.description }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-400">{{ app.sub_apps?.length }} sub-aplikasi</p>
              </div>
              <div class="flex items-center gap-1">
                <RouterLink
                  :to="{ name: 'admin.apps.edit', params: { id: app.id } }"
                  class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-brand-600"
                  title="Ubah"
                  aria-label="Ubah aplikasi"
                >
                  <AppIcon name="edit" :size="18" />
                </RouterLink>
                <button
                  type="button"
                  class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600"
                  title="Hapus"
                  aria-label="Hapus aplikasi"
                  @click="destroyApp(app)"
                >
                  <AppIcon name="trash" :size="18" />
                </button>
              </div>
            </div>

            <div class="space-y-3 border-t border-slate-100 px-5 py-4">
              <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Sub-aplikasi</p>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="sub in app.sub_apps"
                    :key="sub.id"
                    class="group inline-flex items-center gap-1.5 rounded-full bg-slate-100 py-1 pl-3 pr-1 text-xs font-medium text-slate-700"
                  >
                    {{ sub.name }}
                    <button
                      type="button"
                      class="flex h-7 w-7 items-center justify-center rounded-full text-slate-400 transition hover:bg-rose-100 hover:text-rose-600"
                      :aria-label="`Hapus ${sub.name}`"
                      title="Hapus sub-aplikasi"
                      @click="destroySubApp(sub)"
                    >
                      <AppIcon name="close" :size="14" />
                    </button>
                  </span>
                  <span v-if="!app.sub_apps?.length" class="text-xs italic text-slate-400">Belum ada sub-aplikasi.</span>
                </div>
              </div>

              <form class="flex gap-2" @submit.prevent="addSubApp(app)">
                <input
                  v-model="subName[app.id]"
                  type="text"
                  required
                  placeholder="Nama sub-aplikasi…"
                  class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 focus:outline-none"
                />
                <button
                  type="submit"
                  class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl bg-slate-900 px-4 text-sm font-bold text-white transition hover:bg-slate-700"
                >
                  <AppIcon name="plus" :size="16" />
                  Tambah
                </button>
              </form>
            </div>
          </article>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AppIcon from '../../components/AppIcon.vue'
import AppLayout from '../../layouts/AppLayout.vue'
import http, { extractMessage } from '../../api/http'
import { useToastStore } from '../../stores/toast'

const toast = useToastStore()
const apps = ref([])
const loading = ref(true)
const subName = reactive({})

const groups = computed(() => {
  const map = new Map()
  for (const app of apps.value) {
    const key = app.category?.id ?? 'none'
    if (!map.has(key)) map.set(key, { category: app.category ?? null, apps: [] })
    map.get(key).apps.push(app)
  }
  return [...map.values()]
})

onMounted(load)

async function load() {
  loading.value = true
  try {
    const { data } = await http.get('/admin/apps')
    apps.value = data.apps
  } catch (error) {
    toast.error(extractMessage(error, 'Gagal memuat aplikasi.'))
  } finally {
    loading.value = false
  }
}

async function addSubApp(app) {
  const name = (subName[app.id] || '').trim()
  if (!name) return
  try {
    const { data } = await http.post(`/admin/apps/${app.id}/sub-apps`, { name })
    toast.success(data.message)
    subName[app.id] = ''
    app.sub_apps = [...app.sub_apps, { id: data.sub_app.id, name: data.sub_app.name }]
  } catch (error) {
    toast.error(extractMessage(error))
  }
}

async function destroySubApp(sub) {
  if (!window.confirm(`Hapus sub-aplikasi "${sub.name}"?`)) return
  try {
    const { data } = await http.delete(`/admin/sub-apps/${sub.id}`)
    toast.success(data.message)
    const app = apps.value.find((a) => a.sub_apps.some((s) => s.id === sub.id))
    if (app) app.sub_apps = app.sub_apps.filter((s) => s.id !== sub.id)
  } catch (error) {
    toast.error(extractMessage(error))
  }
}

async function destroyApp(app) {
  if (!window.confirm(`Hapus aplikasi "${app.name}" beserta sub-aplikasinya?`)) return
  try {
    const { data } = await http.delete(`/admin/apps/${app.id}`)
    toast.success(data.message)
    apps.value = apps.value.filter((a) => a.id !== app.id)
  } catch (error) {
    toast.error(extractMessage(error))
  }
}
</script>