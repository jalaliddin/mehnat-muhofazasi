<template>
  <div class="d-flex justify-center pa-4" style="min-height: 100vh; background: #f4f6f9">
    <div style="max-width: 480px; width: 100%; padding-top: 32px">
      <TestDisplayControls />
      <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8">
        <div class="text-h5 font-weight-bold mb-6" style="color: #0D1B2A">{{ tx('Imtihonga kirish') }}</div>
        <v-form @submit.prevent="submit">
          <v-text-field
            :model-value="display"
            :label="tx('Imtihon ID si')"
            placeholder="XXXX-XXXX"
            variant="outlined"
            autofocus
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            class="mb-2"
            @update:model-value="onInput"
          />
          <v-alert v-if="error" type="error" variant="tonal" density="compact" rounded="lg" class="mb-4">{{ tx(error) }}</v-alert>
          <v-btn type="submit" color="primary" size="large" block rounded="lg" :loading="loading" :disabled="!isCompleteAccessCode(display)">
            {{ tx('Davom etish') }}
          </v-btn>
        </v-form>
      </v-card>
    </div>
  </div>
</template>

<script setup>
import { ref, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import publicApi from '../../services/publicApi'
import { formatAccessCode, normalizeAccessCode, isCompleteAccessCode } from '../../utils/accessCode'
import TestDisplayControls from '../../components/public/TestDisplayControls.vue'
import { useTestDisplay } from '../../composables/useTestDisplay'

const { tx } = useTestDisplay()

const router = useRouter()
const display = ref('')
const loading = ref(false)
const error = ref('')

async function onInput(value) {
  // Avval yozilganini qabul qilamiz: natija o'zgarmasa ham maydon qayta chiziladi va ortiqcha belgi qolmaydi.
  display.value = value
  await nextTick()
  display.value = formatAccessCode(normalizeAccessCode(value).slice(0, 8))
}

async function submit() {
  if (loading.value || !isCompleteAccessCode(display.value)) return
  loading.value = true
  error.value = ''
  try {
    const res = await publicApi.post('/public/exam-access', { code: normalizeAccessCode(display.value) })
    router.push('/test/' + res.data.token)
  } catch (e) {
    error.value = e.response?.data?.message || "Ulanishda xatolik. Qayta urinib ko'ring"
  } finally {
    loading.value = false
  }
}
</script>
