<template>
  <div class="min-h-[100dvh] bg-gradient-to-br from-brand-950 via-brand-900 to-brand-950 px-4 py-12 sm:flex sm:items-center sm:py-16">
    <div class="mx-auto w-full max-w-md">
      <div class="rounded-2xl bg-white p-6 shadow-2xl sm:p-8">
        <LoginCard :redirect="route.query.redirect" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import LoginCard from '../components/LoginCard.vue'

const route = useRoute()
</script>