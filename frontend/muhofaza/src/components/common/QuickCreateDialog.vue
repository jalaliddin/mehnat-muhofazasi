<template>
  <v-dialog v-model="dialog" max-width="420">
    <v-card rounded="xl">
      <v-card-title class="pa-6">{{ title }}</v-card-title>
      <v-card-text class="px-6 pb-0">
        <v-form @submit.prevent="submit">
          <v-text-field
            v-model="name"
            label="Nomi *"
            variant="outlined"
            rounded="lg"
            autofocus
            :error-messages="error ? [error] : []"
          />
        </v-form>
      </v-card-text>
      <v-card-actions class="pa-4">
        <v-spacer />
        <v-btn variant="text" @click="dialog = false">Bekor qilish</v-btn>
        <v-btn color="primary" variant="flat" rounded="lg" :loading="saving" @click="submit">Qo'shish</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup>
import { ref } from 'vue'
import api from '../../services/api'

const props = defineProps({
  title: { type: String, required: true },
  endpoint: { type: String, required: true },
  organizationId: { type: Number, default: null },
})
const emit = defineEmits(['created'])

const dialog = ref(false)
const name = ref('')
const error = ref('')
const saving = ref(false)

function open() {
  name.value = ''
  error.value = ''
  dialog.value = true
}

async function submit() {
  if (saving.value) return
  const value = name.value.trim()
  if (!value) {
    error.value = 'Majburiy maydon'
    return
  }
  saving.value = true
  error.value = ''
  try {
    const payload = { name: value }
    if (props.organizationId != null) payload.organization_id = props.organizationId
    const res = await api.post(props.endpoint, payload, { silent: true })
    emit('created', res.data.data || res.data)
    dialog.value = false
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value = errors
      ? Object.values(errors).flat()[0]
      : (e.response?.data?.message || "Saqlab bo'lmadi. Qayta urinib ko'ring.")
  }
  saving.value = false
}

defineExpose({ open })
</script>
