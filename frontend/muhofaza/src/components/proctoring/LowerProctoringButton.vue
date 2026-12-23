<template>
  <div>
    <v-menu>
      <template #activator="{ props: menuProps }">
        <v-btn v-bind="menuProps" size="x-small" variant="tonal" color="warning" rounded="lg" :loading="loading">
          Pasaytirish
        </v-btn>
      </template>
      <v-list density="compact">
        <v-list-item v-for="l in options" :key="l" @click="choose(l)">
          <v-list-item-title>{{ LEVEL_LABELS[l] }}</v-list-item-title>
        </v-list-item>
      </v-list>
    </v-menu>

    <v-dialog v-model="confirmOpen" max-width="440">
      <v-card rounded="xl">
        <v-card-text class="pt-6">
          {{ employeeName }} uchun nazorat «{{ LEVEL_LABELS[chosen] }}» ga pasaytiriladi. Bu hodisalarda qayd etiladi.
        </v-card-text>
        <v-card-actions class="px-4 pb-4">
          <v-spacer />
          <v-btn variant="text" :disabled="loading" @click="confirmOpen = false">Bekor qilish</v-btn>
          <v-btn color="warning" variant="flat" :loading="loading" @click="submit">Pasaytirish</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import api from '../../services/api'
import { notify } from '../../services/notify'
import { LEVEL_LABELS, lowerLevels } from '../../proctoring/levels'

const props = defineProps({
  sessionId: { type: Number, required: true },
  level: { type: String, required: true },
  employeeName: { type: String, default: '' },
})
const emit = defineEmits(['lowered'])

const options = computed(() => lowerLevels(props.level))
const chosen = ref('none')
const confirmOpen = ref(false)
const loading = ref(false)

function choose(level) {
  chosen.value = level
  confirmOpen.value = true
}

async function submit() {
  loading.value = true
  try {
    await api.post(`/exam-sessions/${props.sessionId}/proctoring`, { level: chosen.value }, { silent: true })
    confirmOpen.value = false
    notify('Nazorat pasaytirildi', 'success')
    emit('lowered', chosen.value)
  } catch (e) {
    notify(e.response?.data?.message || "Nazoratni pasaytirib bo'lmadi", 'error')
  } finally {
    loading.value = false
  }
}
</script>
