import { defineStore } from 'pinia'
import { ref } from 'vue'

// Telefonda yon menyu ochiq/yopiqligi (header tugmasi va sidebar birga ishlatadi).
export const useUiStore = defineStore('ui', () => {
  const drawerOpen = ref(false)
  return { drawerOpen }
})
