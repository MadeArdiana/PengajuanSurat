<template>
  <router-view v-slot="{ Component }">
    <transition name="page" mode="out-in">
      <component :is="Component" />
    </transition>
  </router-view>
  <ToastStack />
</template>

<script setup>
import ToastStack from './components/ToastStack.vue'
</script>