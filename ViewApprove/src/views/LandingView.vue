<template>
  <div class="flex min-h-[100dvh] flex-col bg-slate-50">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/85 backdrop-blur">
      <div class="flex w-full items-center justify-between px-4 py-4 sm:px-6">
        <RouterLink to="/" class="flex min-h-14 items-center gap-3">
          <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white shadow-md ring-1 ring-slate-200">
            <img :src="logoUrl" alt="Logo PT. BPR Bank Daerah Bangli" class="h-12 w-12 object-contain" />
          </span>
          <span class="flex flex-col leading-tight">
            <span class="text-lg font-extrabold tracking-tight text-brand-950">PT. BPR Bank Daerah Bangli</span>
            <span class="text-sm text-slate-500">Portal Pengajuan Akses</span>
          </span>
        </RouterLink>

        <button
          type="button"
          class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-600 px-5 text-sm font-bold text-white shadow-lg shadow-brand-600/25 transition hover:-translate-y-0.5 hover:bg-brand-700"
          @click="loginOpen = true"
        >
          Masuk
          <AppIcon name="arrowRight" :size="16" />
        </button>
      </div>
    </header>

    <main class="flex-1">
      <section class="bg-gradient-to-br from-brand-950 via-brand-900 to-brand-950">
        <div class="mx-auto w-full max-w-none px-4 py-16 text-center sm:px-6 sm:py-24">
          <p
            class="animate-rise mx-auto mb-6 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-1.5 text-xs font-semibold tracking-wide text-brand-100"
          >
            <AppIcon name="checkCircle" :size="15" />
            Portal Pengajuan Akses Aplikasi
          </p>

          <h1 class="animate-rise mx-auto max-w-3xl text-3xl font-extrabold tracking-tight text-white sm:text-5xl" style="animation-delay: 80ms">
            Satu alur terpadu untuk persetujuan pembukaan akses aplikasi
          </h1>

          <p class="animate-rise mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg" style="animation-delay: 160ms">
            Ajukan, tinjau, dan setujui pengajuan akses aplikasi secara berjenjang — dari atasan hingga direktur — dalam satu portal yang aman dan transparan.
          </p>

          <div class="animate-rise mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row" style="animation-delay: 240ms">
            <button
              type="button"
              class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-8 text-base font-bold text-white shadow-xl shadow-brand-900/40 transition hover:-translate-y-0.5 hover:bg-brand-400 sm:w-auto"
              @click="loginOpen = true"
            >
              Masuk ke Portal
              <AppIcon name="arrowRight" :size="18" />
            </button>
            <a
              href="#alur"
              class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-white/25 px-8 text-base font-bold text-white transition hover:border-white/50 hover:bg-white/10 sm:w-auto"
            >
              Lihat Alur Persetujuan
            </a>
          </div>
        </div>
      </section>

      <section id="fitur" class="mx-auto w-full max-w-none px-4 py-16 sm:px-6 sm:py-20">
        <div class="mb-10 text-center">
          <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Kelola akses aplikasi lebih mudah</h2>
          <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-500 sm:text-base">
            Struktur yang jelas, alur yang tertib, dan status yang selalu terpantau untuk setiap pengajuan.
          </p>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-3 md:gap-6">
          <article class="animate-rise rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
            <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
              <AppIcon name="building" :size="24" />
            </span>
            <h3 class="text-base font-bold text-slate-900">Kelola Aplikasi</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Aplikasi dan sub-aplikasi dikelompokkan per kategori sehingga mudah dicari dan dikelola oleh administrator.
            </p>
          </article>

          <article class="animate-rise rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg" style="animation-delay: 80ms">
            <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
              <AppIcon name="userCheck" :size="24" />
            </span>
            <h3 class="text-base font-bold text-slate-900">Persetujuan Berjenjang</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Setiap pengajuan mengalir dari atasan ke direktur untuk memastikan keputusan yang tepat dan dapat dipertanggungjawabkan.
            </p>
          </article>

          <article class="animate-rise rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg" style="animation-delay: 160ms">
            <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
              <AppIcon name="inbox" :size="24" />
            </span>
            <h3 class="text-base font-bold text-slate-900">Status Real-time</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
              Pantau perkembangan pengajuan dari awal hingga dokumen resmi terbit, lengkap dengan riwayat status.
            </p>
          </article>
        </div>
      </section>

      <section id="alur" class="border-y border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-none px-4 py-16 sm:px-6 sm:py-20">
          <div class="mb-10 text-center">
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Bagaimana alurnya?</h2>
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-500 sm:text-base">
              Tiga langkah sederhana dari pengajuan hingga persetujuan akhir.
            </p>
          </div>

          <div class="grid grid-cols-1 gap-8 sm:grid-cols-3 sm:gap-6">
            <div class="animate-rise relative text-center sm:pr-6">
              <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-950 text-lg font-extrabold text-white shadow-lg shadow-brand-900/30">
                1
              </span>
              <h3 class="text-base font-bold text-slate-900">Ajukan Pengajuan</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-500">
                User mengajukan akses aplikasi atau sub-aplikasi yang dibutuhkan dan memilih atasan peninjau.
              </p>
            </div>

            <div class="animate-rise relative text-center sm:px-6" style="animation-delay: 80ms">
              <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 text-lg font-extrabold text-white shadow-lg shadow-brand-600/30">
                2
              </span>
              <h3 class="text-base font-bold text-slate-900">Tinjau &amp; Setujui</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Atasan meninjau kelengkapan dan menyetujui pengajuan beserta barcode yang diperlukan.
              </p>
            </div>

            <div class="animate-rise relative text-center sm:pl-6" style="animation-delay: 160ms">
              <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-950 text-lg font-extrabold text-white shadow-lg shadow-brand-900/30">
                3
              </span>
              <h3 class="text-base font-bold text-slate-900">Final Direktur</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Direktur memberikan persetujuan final hingga dokumen resmi pembukaan akses diterbitkan.
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="mx-auto w-full max-w-none px-4 py-16 sm:px-6 sm:py-20">
        <div class="animate-rise rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-950 px-6 py-12 text-center shadow-2xl shadow-brand-900/30 sm:px-12">
          <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">Siap memulai?</h2>
          <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-base">
            Masuk ke portal untuk mengajukan, meninjau, atau mengelola pengajuan akses aplikasi.
          </p>
          <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <button
              type="button"
              class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-8 text-base font-bold text-white shadow-xl shadow-brand-900/40 transition hover:-translate-y-0.5 hover:bg-brand-400 sm:w-auto"
              @click="loginOpen = true"
            >
              Masuk ke Portal
              <AppIcon name="arrowRight" :size="18" />
            </button>
          </div>
        </div>
      </section>
    </main>

    <footer class="border-t border-slate-800 bg-brand-950">
      <div class="mx-auto w-full max-w-none px-4 py-10 sm:px-6">
        <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
          <div class="flex flex-col items-center gap-3 text-center md:items-start md:text-left">
            <div class="flex items-center gap-2">
              <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white">
                <img :src="logoUrl" alt="Logo PT. BPR Bank Daerah Bangli" class="h-8 w-8 object-contain" />
              </span>
              <span class="text-sm font-bold text-white">PT. BPR Bank Daerah Bangli</span>
            </div>
            <p class="text-xs leading-relaxed text-slate-400">
              Portal Pengajuan Akses Aplikasi — sistem persetujuan akses aplikasi berjenjang yang aman dan transparan.
            </p>
          </div>

          <div class="text-center">
            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Kantor</h3>
            <p class="text-sm leading-relaxed text-slate-300">
              PT. BPR Bank Daerah Bangli (Perseroda)<br />
              Jl. Merdeka No.27, Kawan, Kecamatan Bangli,<br />
              Kabupaten Bangli, Bali 80614
            </p>
          </div>

          <div class="text-center md:text-right">
            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Hubungi Kami</h3>
            <ul class="space-y-3 text-sm text-slate-300">
              <li class="flex items-start justify-center gap-2 md:justify-end">
                <AppIcon name="phone" :size="15" class="mt-0.5 shrink-0 text-brand-300" />
                <span>
                  (0366) 91054<br />
                  <span class="text-xs text-slate-400">Pengaduan 24 jam : 0811 385 6802</span>
                </span>
              </li>
              <li class="flex items-center justify-center gap-2 md:justify-end">
                <AppIcon name="phone" :size="15" class="shrink-0 text-brand-300" />
                <span>(0366) 91154</span>
              </li>
              <li class="flex items-center justify-center gap-2 md:justify-end">
                <AppIcon name="mail" :size="15" class="shrink-0 text-brand-300" />
                <span>info@bankdaerahbangli.co.id</span>
              </li>
            </ul>
          </div>
        </div>

        <div class="mt-8 border-t border-white/10 pt-4 text-center text-xs text-slate-500">
          PT. BPR Bank Daerah Bangli &copy; 2026 &middot; Portal Pengajuan Akses
        </div>
      </div>
    </footer>

    <LoginModal v-model:open="loginOpen" />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import LoginModal from '../components/LoginModal.vue'
import logoUrl from '../assets/logo.png'

const loginOpen = ref(false)
</script>
