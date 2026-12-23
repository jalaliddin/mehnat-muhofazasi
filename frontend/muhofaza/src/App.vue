<template>
  <v-app :theme="'light'" style="background: #F5F7FA">
    <router-view />
    <GlobalSnackbar />
  </v-app>
</template>

<script setup>
import { onMounted } from 'vue'
import GlobalSnackbar from './components/common/GlobalSnackbar.vue'
import { useAuthStore } from './stores/auth'
import { useNotificationStore } from './stores/notification'

const authStore = useAuthStore()
const notifStore = useNotificationStore()

onMounted(() => {
  if (authStore.isAuthenticated) {
    notifStore.startPolling()
  }
})
</script>
