import { onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'

const IDLE_EVENTS = ['click', 'keydown', 'mousemove', 'scroll', 'touchstart']
const CHECK_INTERVAL = 30000

export function useIdleMonitor() {
  let timer = null

  function onActivity() {
    const auth = useAuthStore()
    if (auth.isAuthenticated) {
      auth.resetActivity()
    }
  }

  function check() {
    const auth = useAuthStore()
    if (auth.isAuthenticated) {
      auth.checkIdle()
    }
  }

  onMounted(() => {
    IDLE_EVENTS.forEach((evt) => document.addEventListener(evt, onActivity, { passive: true }))
    timer = setInterval(check, CHECK_INTERVAL)
  })

  onUnmounted(() => {
    IDLE_EVENTS.forEach((evt) => document.removeEventListener(evt, onActivity))
    if (timer) clearInterval(timer)
  })
}
