<template>
  <div>
    <div class="text-subtitle-1 font-weight-bold mb-3" style="color: #0D1B2A">{{ tx('Nazorat tekshiruvi') }}</div>

    <v-alert v-if="!browserOk" type="error" variant="tonal" density="compact" rounded="lg">
      {{ tx('Bu imtihonni Chrome yoki Edge brauzerida oching') }}
    </v-alert>

    <template v-else>
      <v-checkbox v-model="consent" hide-details density="compact" color="primary" class="mb-2">
        <template #label>
          {{ tx(`Test davomida kamera va ekraningiz suratga olinadi. Suratlar ${retentionDays} kun saqlanadi. Roziman.`) }}
        </template>
      </v-checkbox>

      <!-- Kamera -->
      <div v-if="cameraNeeded" class="step">
        <div class="d-flex align-center">
          <v-icon :icon="cameraOk ? 'mdi-check-circle' : 'mdi-close-circle'" :color="cameraOk ? 'success' : 'error'" class="mr-2" />
          <div class="flex-grow-1">{{ tx(cameraOk ? 'Kamera — selfi olindi' : 'Kamera') }}</div>
          <v-btn v-if="!cameraStream" size="small" variant="tonal" :disabled="!consent" :loading="openingCamera" @click="startCamera">
            {{ tx('Kamerani yoqish') }}
          </v-btn>
          <v-btn v-else size="small" variant="tonal" :disabled="!consent" :loading="uploading" @click="takeSelfie">
            {{ tx(selfieDone ? 'Qayta olish' : 'Suratga tushish') }}
          </v-btn>
        </div>
        <video v-show="cameraStream" ref="cameraVideo" autoplay muted playsinline class="preview" />
        <div v-if="cameraError" class="step-error">{{ tx(cameraError) }}</div>
        <div v-if="selfieError" class="step-error">{{ tx(selfieError) }}</div>
      </div>

      <!-- Ekran -->
      <div class="step">
        <div class="d-flex align-center">
          <v-icon :icon="screenStream ? 'mdi-check-circle' : 'mdi-close-circle'" :color="screenStream ? 'success' : 'error'" class="mr-2" />
          <div class="flex-grow-1">{{ tx('Butun ekran ulashildi') }}</div>
          <v-btn v-if="!screenStream" size="small" variant="tonal" :disabled="!consent" :loading="openingScreen" @click="startScreen">
            {{ tx('Ekranni ulashish') }}
          </v-btn>
        </div>
        <div v-if="screenError" class="step-error">{{ tx(screenError) }}</div>
      </div>

      <!-- Ikkinchi monitor -->
      <div v-if="secondMonitor !== null" class="step">
        <div class="d-flex align-center">
          <v-icon :icon="secondMonitor ? 'mdi-close-circle' : 'mdi-check-circle'" :color="secondMonitor ? 'error' : 'success'" class="mr-2" />
          <div class="flex-grow-1">{{ tx(secondMonitor ? 'Ikkinchi monitor ulangan — uzing' : 'Ikkinchi monitor ulanmagan') }}</div>
          <v-btn v-if="secondMonitor" size="small" variant="tonal" :disabled="!consent" @click="recheckMonitor">{{ tx('Qayta tekshirish') }}</v-btn>
        </div>
      </div>

      <v-btn
        color="primary"
        size="large"
        block
        rounded="lg"
        class="mt-6"
        :disabled="!canStart"
        :loading="starting || launching"
        @click="onStart"
      >
        {{ tx('Testni boshlash') }}
      </v-btn>
    </template>
  </div>
</template>

<script setup>
import { ref, shallowRef, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import publicApi from '../../services/publicApi'
import { needsCamera, needsScreen } from '../../proctoring/levels'
import {
  supportsScreenCapture, openCamera, openScreen, hasSecondMonitor, captureFrame,
  enterFullscreen, stopStream, cameraErrorMessage, screenErrorMessage,
} from '../../proctoring/media'
import { loadFaceDetector } from '../../proctoring/faceDetector'
import { useTestDisplay } from '../../composables/useTestDisplay'

const { tx } = useTestDisplay()

const props = defineProps({
  level: { type: String, required: true },
  token: { type: String, required: true },
  hasSelfie: { type: Boolean, default: false },
  starting: { type: Boolean, default: false },
  retentionDays: { type: Number, default: 90 },
})
const emit = defineEmits(['start'])

const browserOk = supportsScreenCapture()
const consent = ref(false)
const cameraNeeded = computed(() => needsCamera(props.level))
const screenNeeded = computed(() => needsScreen(props.level))

const cameraVideo = ref(null)
const cameraStream = shallowRef(null)
const screenStream = shallowRef(null)
const cameraError = ref('')
const screenError = ref('')
const selfieError = ref('')
const selfieTaken = ref(false)
const openingCamera = ref(false)
const openingScreen = ref(false)
const uploading = ref(false)
const launching = ref(false)
const secondMonitor = ref(hasSecondMonitor())
let handedOff = false
let unmounted = false

const selfieDone = computed(() => selfieTaken.value || props.hasSelfie)
const cameraOk = computed(() => !cameraNeeded.value || (!!cameraStream.value && selfieDone.value))
const screenOk = computed(() => !screenNeeded.value || !!screenStream.value)
const canStart = computed(() =>
  browserOk && consent.value && cameraOk.value && screenOk.value && secondMonitor.value !== true && !props.starting && !launching.value,
)

// Oqim to'xtasa (masalan "Stop sharing"), qadam qaytadan ✗ bo'ladi.
function releaseOnEnd(stream, target) {
  stream.getVideoTracks().forEach(t => t.addEventListener('ended', () => {
    if (target.value === stream) {
      stopStream(stream)
      target.value = null
    }
  }))
}

async function startCamera() {
  cameraError.value = ''
  openingCamera.value = true
  try {
    const stream = await openCamera()
    if (unmounted || !cameraNeeded.value) { // yopilgan yoki ochilayotganda operator darajani tushirgan
      stopStream(stream)
      return
    }
    stopStream(cameraStream.value)
    cameraStream.value = stream
    releaseOnEnd(stream, cameraStream)
  } catch (e) {
    cameraError.value = cameraErrorMessage(e)
  } finally {
    openingCamera.value = false
  }
}

async function startScreen() {
  screenError.value = ''
  openingScreen.value = true
  try {
    const stream = await openScreen()
    if (unmounted || !screenNeeded.value) {
      stopStream(stream)
      return
    }
    stopStream(screenStream.value)
    screenStream.value = stream
    releaseOnEnd(stream, screenStream)
    recheckMonitor()
  } catch (e) {
    screenError.value = screenErrorMessage(e)
  } finally {
    openingScreen.value = false
  }
}

function recheckMonitor() {
  secondMonitor.value = hasSecondMonitor()
}

async function takeSelfie() {
  selfieError.value = ''
  uploading.value = true
  try {
    const blob = await captureFrame(cameraVideo.value, { maxWidth: 480, quality: 0.6 })
    const form = new FormData()
    form.append('kind', 'selfie')
    form.append('trigger', 'selfie')
    form.append('image', blob, 'selfie.jpg')
    await publicApi.post(`/public/exam-sessions/${props.token}/snapshots`, form)
    selfieTaken.value = true
  } catch (e) {
    selfieError.value = e.response?.data?.message || "Surat olinmadi. Qayta urinib ko'ring"
  } finally {
    uploading.value = false
  }
}

async function onStart() {
  launching.value = true
  try {
    await enterFullscreen() // foydalanuvchi bosgan paytda bo'lishi shart
  } catch {
    // To'liq ekran rad etildi — davom etamiz, parda keyingi bosqichda chiqadi.
  }
  handedOff = true
  launching.value = false
  emit('start', {
    camera: cameraNeeded.value ? cameraStream.value : null,
    screen: screenStream.value,
  })
}

watch(cameraStream, async stream => {
  await nextTick()
  if (cameraVideo.value) cameraVideo.value.srcObject = stream
})

// Operator darajani pasaytirsa: keraksiz qadamlar yo'qoladi.
watch(cameraNeeded, needed => {
  if (needed) return
  stopStream(cameraStream.value)
  cameraStream.value = null
  cameraError.value = ''
  selfieError.value = ''
})

onMounted(() => {
  if (cameraNeeded.value) loadFaceDetector().catch(() => {})
})

onUnmounted(() => {
  unmounted = true
  if (handedOff) return
  stopStream(cameraStream.value)
  stopStream(screenStream.value)
})
</script>

<style scoped>
.step {
  padding: 10px 0;
  border-top: 1px solid #eef0f4;
}
.preview {
  display: block;
  width: 240px;
  max-width: 100%;
  margin-top: 8px;
  border-radius: 8px;
  background: #000;
}
.step-error {
  margin-top: 6px;
  font-size: 0.85rem;
  color: rgb(var(--v-theme-error));
}
</style>
