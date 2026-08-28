<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset"
    :class="status.badge"
  >
    <span class="h-1.5 w-1.5 rounded-full" :class="[status.dot, props.status === 'pending' ? 'animate-pulse' : '']" />
    <template>{{ status.label }}</template>
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { statusOf } from '../utils/status'

const props = defineProps({
  status: { type: String, required: true },
})

const status = computed(() => statusOf({ status: props.status }))
</script>