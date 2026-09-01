<template>
  <router-view v-slot="{ Component }">
    <transition name="page" mode="out-in">
      <component :is="Component" />
    </transition>
  </router-view>
  <ToastStack />
  <IdleWarningModal
    v-model="auth.idleWarning"
    :countdown="120"
    @extend="auth.resetActivity()"
    @logout="handleLogout"
  />
</template>

<script setup>
import { useRouter } from 'vue-router'
import ToastStack from './components/ToastStack.vue'
import IdleWarningModal from './components/IdleWarningModal.vue'
import { useAuthStore } from './stores/auth'
import { useIdleMonitor } from './composables/useIdleMonitor'

useIdleMonitor()

const auth = useAuthStore()
const router = useRouter()

function handleLogout() {
  auth.logout()
  router.push({ name: 'landing' })
}
</script>