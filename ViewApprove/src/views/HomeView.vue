<template>
  <div />
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore, homeFor } from '../stores/auth'

const router = useRouter()
const auth = useAuthStore()

onMounted(() => {
  if (!auth.isAuthenticated) {
    router.replace({ name: 'login' })
  } else {
    router.replace({ name: homeFor(auth.role) })
  }
})
</script>