import { reactive, nextTick } from 'vue'

// Butun ilova uchun bitta xabar (GlobalSnackbar ko'rsatadi).
export const snackbar = reactive({ show: false, text: '', color: 'error' })

export async function notify(text, color = 'error') {
  if (!text) return
  // Oldingi xabar ochiq bo'lsa ham yangisi qayta ko'rinsin.
  snackbar.show = false
  await nextTick()
  snackbar.text = text
  snackbar.color = color
  snackbar.show = true
}
