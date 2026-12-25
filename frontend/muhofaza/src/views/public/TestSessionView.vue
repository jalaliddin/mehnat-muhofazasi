<template>
  <div class="test-page d-flex justify-center pa-4" style="min-height: 100vh; background: #f4f6f9" :style="{ '--test-fs': fontSize + 'px' }">
    <div style="max-width: 720px; width: 100%; padding-top: 32px">
      <TestDisplayControls />
      <div v-if="loading" class="text-center pa-10">
        <v-progress-circular indeterminate color="primary" />
      </div>

      <v-alert v-else-if="loadError" type="error" variant="tonal" rounded="xl">
        {{ tx(loadError) }}
      </v-alert>

      <!-- Intro screen -->
      <v-card v-else-if="session.status === 'pending'" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8">
        <div class="text-h5 font-weight-bold mb-4" style="color: #0D1B2A">{{ tx(session.exam_type_name) }}</div>
        <div class="info-line mb-2"><span style="color: #888">{{ tx('Xodim') }}: </span><strong>{{ tx(session.employee_name) }}</strong></div>
        <div v-if="session.employee_position" class="info-line mb-2"><span style="color: #888">{{ tx('Lavozim') }}: </span><strong>{{ tx(session.employee_position) }}</strong></div>
        <div v-if="session.client_organization_name" class="info-line mb-2"><span style="color: #888">{{ tx('Tashkilot') }}: </span><strong>{{ tx(session.client_organization_name) }}</strong></div>
        <div class="info-line mb-2"><span style="color: #888">{{ tx('Imtihon') }}: </span><strong>{{ tx(session.exam_title) }}</strong></div>
        <div class="info-line mb-2"><span style="color: #888">{{ tx('Savollar soni') }}: </span><strong>{{ session.total_questions }}</strong></div>
        <div class="info-line mb-6"><span style="color: #888">{{ tx('Vaqt') }}: </span><strong>{{ session.duration_minutes }} {{ tx('daqiqa') }}</strong></div>
        <v-alert type="info" variant="tonal" density="compact" class="mb-6">
          {{ tx("Test boshlangach taymer ishga tushadi. Vaqt tugaganda test avtomatik topshiriladi. Testni qaytadan boshlash imkoni yo'q.") }}
        </v-alert>
        <v-alert v-if="startError" type="error" variant="tonal" density="compact" class="mb-4">{{ tx(startError) }}</v-alert>
        <ProctorCheck
          v-if="session.proctoring && session.proctoring !== 'none'"
          :level="session.proctoring"
          :token="token"
          :has-selfie="!!session.has_selfie"
          :starting="starting"
          :retention-days="session.retention_days"
          @start="onProctorStart"
        />
        <v-btn v-else color="primary" size="large" block rounded="lg" :loading="starting" @click="startTest">{{ tx('Testni boshlash') }}</v-btn>
      </v-card>

      <!-- Already completed -->
      <v-card v-else-if="session.status === 'completed'" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8 text-center">
        <v-icon icon="mdi-check-circle" color="success" size="64" class="mb-4" />
        <div class="text-h5 font-weight-bold mb-2" style="color: #0D1B2A">{{ tx('Test allaqachon topshirilgan') }}</div>
        <div class="text-h4 font-weight-bold mb-2" style="color: #2e7d32">{{ session.score_percent }}%</div>
        <template v-if="session.certificate">
          <v-btn
            v-if="session.certificate.status === 'signed'"
            :href="certificateDownloadUrl(session.certificate)"
            target="_blank"
            color="primary"
            size="large"
            rounded="lg"
            prepend-icon="mdi-download"
            block
            class="mt-4 text-none"
          >
            {{ tx(kindTitle(session.certificate.kind) + 'ni yuklab olish') }}
          </v-btn>
          <v-alert v-else type="info" variant="tonal" density="compact" rounded="lg" class="mt-4 text-left">
            <!-- Raqam xodim kiritgan matn — o'girilmaydi (sertifikatda ham shunday chop etilgan). -->
            {{ session.certificate.number
              ? `${tx(kindTitle(session.certificate.kind))} № ${session.certificate.number} — ${tx('imzo kutilmoqda')}`
              : tx(`${kindTitle(session.certificate.kind)} tayyorlanmoqda — imzo kutilmoqda`) }}
          </v-alert>
        </template>
      </v-card>

      <!-- Expired without submission -->
      <v-card v-else-if="session.status === 'expired'" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8 text-center">
        <v-icon icon="mdi-clock-alert" color="error" size="64" class="mb-4" />
        <div class="text-h5 font-weight-bold" style="color: #0D1B2A">{{ tx('Test vaqti tugagan') }}</div>
      </v-card>

      <!-- Savollarni yuklashda tarmoq xatosi (test davom etmoqda) -->
      <v-card v-else-if="resumeError" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8 text-center">
        <v-icon icon="mdi-wifi-alert" color="warning" size="56" class="mb-4" />
        <div class="text-h6 font-weight-bold mb-2" style="color: #0D1B2A">{{ tx("Savollarni yuklab bo'lmadi") }}</div>
        <div class="text-body-2 mb-6" style="color: #666">{{ tx("Testingiz davom etmoqda — internet aloqasini tekshirib, qayta urinib ko'ring.") }}</div>
        <v-btn color="primary" rounded="lg" size="large" :loading="resuming" @click="resumeTest">{{ tx('Qayta urinish') }}</v-btn>
      </v-card>

      <!-- In-progress: question form -->
      <template v-else-if="session.status === 'in_progress' && !result">
        <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-4 mb-4 d-flex align-center justify-space-between" :style="timeLeft <= 60 ? 'border-color:#f44336' : ''">
          <div class="font-weight-bold" style="color: #0D1B2A">{{ tx(session.exam_title) }}</div>
          <v-chip :color="timeLeft <= 60 ? 'error' : 'primary'" label size="large">
            <v-icon start icon="mdi-clock-outline" />
            {{ formattedTime }}
          </v-chip>
        </v-card>

        <!-- Nazorat pardasi: savollar yopiladi, taymer va saqlangan javoblar qoladi -->
        <v-card v-if="curtain" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8 text-center">
          <v-icon icon="mdi-shield-alert-outline" color="warning" size="56" class="mb-4" />
          <div class="text-h6 font-weight-bold mb-4" style="color: #0D1B2A">{{ tx('Nazoratni qayta yoqing') }}</div>
          <div v-for="reason in curtain.reasons" :key="reason" class="d-flex align-center justify-center mb-2">
            <v-icon icon="mdi-close-circle" color="error" size="small" class="mr-2" />
            {{ tx(CURTAIN_REASONS[reason]) }}
          </div>
          <v-alert v-if="restoreError" type="error" variant="tonal" density="compact" rounded="lg" class="mt-4 text-left">
            {{ tx(restoreError) }}
          </v-alert>
          <v-btn color="primary" size="large" rounded="lg" class="mt-6" :loading="restoring" @click="onRestore">{{ tx('Qayta yoqish') }}</v-btn>
          <div class="text-body-2 mt-4" style="color: #666">{{ tx("Qayta yoqib bo'lmasa, nazoratchiga murojaat qiling") }}</div>
        </v-card>

        <div v-else class="test-questions" :class="{ 'no-select': proctorLevel !== 'none' }">
          <v-card
            v-for="(q, idx) in questions"
            :key="q.exam_session_question_id"
            rounded="xl"
            elevation="0"
            style="border: 1px solid #e8eaf0"
            class="pa-6 mb-4"
          >
            <div class="question-text font-weight-bold mb-3" style="color: #0D1B2A">{{ idx + 1 }}. {{ tx(q.question_text) }}</div>
            <v-radio-group
              v-model="answers[q.exam_session_question_id]"
              hide-details
              class="answer-group"
              @update:model-value="option => saveAnswer(q.exam_session_question_id, option)"
            >
              <v-radio
                v-for="opt in q.options"
                :key="opt.key"
                :value="opt.key"
                :label="tx(opt.text)"
                color="primary"
                class="answer-option"
                :class="{ selected: answers[q.exam_session_question_id] === opt.key }"
              />
            </v-radio-group>
          </v-card>

          <v-btn color="primary" size="large" block rounded="lg" :loading="submitting" @click="submitTest(false)">
            {{ tx('Testni topshirish') }}
          </v-btn>
        </div>
      </template>

      <!-- Result screen -->
      <v-card v-else-if="result" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="pa-8 text-center">
        <v-icon :icon="result.grade === 'unsatisfactory' ? 'mdi-close-circle' : 'mdi-check-circle'" :color="result.grade === 'unsatisfactory' ? 'error' : 'success'" size="64" class="mb-4" />
        <div class="text-h4 font-weight-bold mb-2">{{ result.score_percent }}%</div>
        <div class="text-body-1 mb-4" style="color: #888">{{ result.earned_points }} / {{ result.total_points }} {{ tx('ball') }}</div>
        <v-chip :color="gradeColor(result.grade)" size="large" label>{{ tx(gradeText(result.grade)) }}</v-chip>
        <v-alert v-if="result.certificate" type="success" variant="tonal" rounded="lg" class="mt-6 text-left">
          {{ tx((result.certificate.kind === 'guvohnoma' ? 'Guvohnomangiz' : 'Sertifikatingiz') + " yaratildi. Mas'ul shaxslar raqam berib imzolagandan so'ng shu havolada yuklab olishingiz mumkin.") }}
        </v-alert>
      </v-card>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import publicApi, { publicBaseUrl } from '../../services/publicApi'
import ProctorCheck from '../../components/proctoring/ProctorCheck.vue'
import { stopStream, cameraErrorMessage, screenErrorMessage } from '../../proctoring/media'
import { useProctoring } from '../../proctoring/useProctoring'
import { kindTitle } from '../../utils/documentKind'
import TestDisplayControls from '../../components/public/TestDisplayControls.vue'
import { useTestDisplay } from '../../composables/useTestDisplay'

const { tx, fontSize } = useTestDisplay()

const route = useRoute()
const token = route.params.token

function certificateDownloadUrl(certificate) {
  return `${publicBaseUrl}/public/certificates/${certificate.public_code}/download`
}

const loading = ref(true)
const loadError = ref('')
const session = ref(null)
const questions = ref([])
const answers = ref({})
const starting = ref(false)
const submitting = ref(false)
const result = ref(null)
const resumeError = ref(false)
const resuming = ref(false)
const deadline = ref(null)
const timeLeft = ref(0)
let timer = null
const startError = ref('')
// Tekshiruv ekranidan kelgan, hali useProctoring'ga o'tmagan oqimlar (reaktiv emas).
let proctorStreams = null
let pollTimer = null

const CURTAIN_REASONS = {
  camera: 'Kamera uzildi',
  screen: "Ekranni ulashish to'xtadi",
  fullscreen: "To'liq ekrandan chiqildi",
}
// Nusxa olish to'sig'i faqat savollar maydonida (parda tugmalari bunga kirmaydi).
const QUESTIONS_AREA = '.test-questions'

// Amaldagi nazorat darajasi: events javobi va parda ochiqligidagi so'rov uni yangilaydi.
const proctorLevel = computed({
  get: () => session.value?.proctoring || 'none',
  set: value => {
    if (session.value) session.value.proctoring = value
  },
})
const proctor = useProctoring({ token, level: proctorLevel })
const curtain = proctor.curtain
const restoring = ref(false)
const restoreError = ref('')

const formattedTime = computed(() => {
  const m = Math.floor(timeLeft.value / 60)
  const s = timeLeft.value % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})

function gradeColor(grade) {
  return { excellent: 'success', good: 'primary', satisfactory: 'warning', unsatisfactory: 'error' }[grade] || 'grey'
}

function gradeText(grade) {
  return { excellent: "A'lo", good: 'Yaxshi', satisfactory: 'Qoniqarli', unsatisfactory: 'Qoniqarsiz' }[grade] || grade
}

async function fetchSession() {
  loading.value = true
  try {
    const res = await publicApi.get(`/public/exam-sessions/${token}`)
    session.value = res.data
    if (session.value.status === 'in_progress') {
      await resumeTest()
    }
  } catch (e) {
    loadError.value = "Test havolasi topilmadi yoki noto'g'ri."
  }
  loading.value = false
}

// Sahifa yangilansa yoki qayta ochilsa: savollar va saqlangan javoblar tiklanadi, taymer davom etadi.
async function resumeTest() {
  resuming.value = true
  try {
    const res = await publicApi.get(`/public/exam-sessions/${token}/questions`)
    questions.value = res.data.questions
    answers.value = Object.fromEntries(
      res.data.questions.filter(q => q.selected_option).map(q => [q.exam_session_question_id, q.selected_option]),
    )
    resumeError.value = false
    // Qolgan vaqt serverdan — kompyuter soati noto'g'ri bo'lsa ham taymer to'g'ri ishlaydi.
    deadline.value = Date.now() + res.data.remaining_seconds * 1000
    startTimer()
    // Oqimlar sahifa bilan yo'qolgan: daraja `none` bo'lmasa parda chiqadi (`none` da hech narsa qilmaydi).
    proctor.attach({ camera: null, screen: null, area: QUESTIONS_AREA })
  } catch (e) {
    if (e.response?.status === 422) {
      session.value.status = 'expired' // vaqt haqiqatan tugagan
    } else {
      resumeError.value = true // tarmoq yoki server xatosi — test davom etmoqda
    }
  }
  resuming.value = false
}

// Har tanlov serverga darhol yuboriladi (Monitoring uchun). Xato bo'lsa jim — topshirishda hammasi qayta yuboriladi.
function saveAnswer(examSessionQuestionId, option) {
  publicApi
    .put(`/public/exam-sessions/${token}/answer`, { exam_session_question_id: examSessionQuestionId, selected_option: option })
    .catch(() => {})
}

function onProctorStart(streams) {
  proctorStreams = streams
  startTest()
}

// Tekshiruv ekrani yoki parda ochiq turganda daraja o'zgarishini (operator pasaytirishi) kuzatadi.
async function pollSession() {
  try {
    const res = await publicApi.get(`/public/exam-sessions/${token}`)
    if (session.value?.status === 'in_progress') {
      // useProctoring watch orqali o'zi qo'llaydi.
      if (curtain.value && typeof res.data?.proctoring === 'string') proctorLevel.value = res.data.proctoring
      return
    }
    if (session.value?.status !== 'pending') return
    session.value.proctoring = res.data.proctoring
    session.value.has_selfie = res.data.has_selfie
    if (res.data.proctoring === 'none' && proctorStreams) {
      stopStream(proctorStreams.camera)
      stopStream(proctorStreams.screen)
      proctorStreams = null
    }
  } catch (e) {
    // tarmoq xatosi — keyingi urinishda
  }
}

function stopPolling() {
  if (pollTimer) clearInterval(pollTimer)
  pollTimer = null
}

watch(
  () => (session.value?.status === 'pending' && session.value?.proctoring !== 'none') || !!curtain.value,
  active => {
    stopPolling()
    if (active) pollTimer = setInterval(pollSession, 5000)
  },
  { immediate: true },
)

async function startTest() {
  starting.value = true
  startError.value = ''
  try {
    const res = await publicApi.post(`/public/exam-sessions/${token}/start`)
    questions.value = res.data.questions
    session.value.status = 'in_progress'
    deadline.value = Date.now() + res.data.remaining_seconds * 1000
    startTimer()
    if (proctorStreams) {
      proctor.attach({ ...proctorStreams, area: QUESTIONS_AREA })
      proctorStreams = null // endi useProctoring egasi
    }
  } catch (e) {
    const message = e.response?.data?.message || 'Xatolik yuz berdi'
    if (proctorStreams) startError.value = message // tekshiruv ekrani va oqimlar saqlanadi
    else loadError.value = message
  }
  starting.value = false
}

function startTimer() {
  updateTimeLeft()
  timer = setInterval(() => {
    updateTimeLeft()
    if (timeLeft.value <= 0) {
      clearInterval(timer)
      submitTest(true)
    }
  }, 1000)
}

function updateTimeLeft() {
  timeLeft.value = Math.max(0, Math.round((deadline.value - Date.now()) / 1000))
}

async function submitTest(auto) {
  if (submitting.value) return
  submitting.value = true
  if (timer) clearInterval(timer)
  stopProctoring() // kutilmaydi: topshirish nazoratga bog'liq emas
  try {
    const payload = {
      answers: Object.entries(answers.value).map(([exam_session_question_id, selected_option]) => ({
        exam_session_question_id: Number(exam_session_question_id),
        selected_option,
      })),
    }
    const res = await publicApi.post(`/public/exam-sessions/${token}/submit`, payload)
    result.value = res.data
  } catch (e) {
    if (!auto) loadError.value = e.response?.data?.message || 'Xatolik yuz berdi'
  }
  submitting.value = false
}

// Nazorat xatosi topshirishni ham, sahifadan chiqishni ham to'xtatmasin.
function stopProctoring() {
  try {
    proctor.stop().catch(() => {})
  } catch {
    // e'tiborsiz
  }
}

async function onRestore() {
  restoreError.value = ''
  restoring.value = true
  try {
    await proctor.restore()
  } catch (e) {
    restoreError.value = e?.kind === 'camera' ? cameraErrorMessage(e) : screenErrorMessage(e)
  }
  restoring.value = false
}

watch(curtain, value => {
  if (!value) restoreError.value = ''
})

onMounted(fetchSession)
onUnmounted(() => {
  if (timer) clearInterval(timer)
  stopPolling()
  stopProctoring()
  // Start muvaffaqiyatsiz bo'lgan bo'lsa, oqimlar useProctoring'ga o'tmagan — o'zimiz to'xtatamiz.
  if (proctorStreams) {
    stopStream(proctorStreams.camera)
    stopStream(proctorStreams.screen)
    proctorStreams = null
  }
})
</script>

<style scoped>
/* Tanlangan shrift o'lchami (A− / A+): savol, javob va kirish oynasidagi ma'lumot qatorlari. */
.question-text,
.info-line {
  font-size: var(--test-fs, 16px);
  line-height: 1.45;
}
/* Nazoratli testda savol matnini belgilab bo'lmaydi. */
.no-select {
  user-select: none;
}
/* Har bir javob — alohida, keng, butun qatori bosiladigan blok (telefonda ham qulay). */
.answer-group :deep(.v-selection-control-group) {
  gap: 10px;
}
.answer-option {
  border: 1px solid #dfe3ea;
  border-radius: 12px;
  min-height: 52px;
  padding: 4px 12px 4px 4px;
  transition: border-color 0.15s, background-color 0.15s;
}
.answer-option:hover {
  border-color: #b8c2d3;
}
.answer-option.selected {
  border-color: rgb(var(--v-theme-primary));
  background-color: rgba(var(--v-theme-primary), 0.06);
}
.answer-option :deep(.v-label) {
  font-size: var(--test-fs, 16px);
  width: 100%;
  min-height: 44px;
  padding: 8px 0;
  opacity: 1;
  white-space: normal;
  line-height: 1.4;
  color: #0D1B2A;
  cursor: pointer;
}
</style>
