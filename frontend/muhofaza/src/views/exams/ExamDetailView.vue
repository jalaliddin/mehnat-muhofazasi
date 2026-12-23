<template>
  <div>
    <div class="d-flex align-center mb-6">
      <v-btn icon="mdi-arrow-left" variant="text" @click="$router.back()" class="mr-3" />
      <div class="text-h5 font-weight-bold" style="color: #0D1B2A">Imtihon tafsilotlari</div>
    </div>

    <!-- Exam info card -->
    <v-card v-if="exam" rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="mb-6 pa-6">
      <v-row>
        <v-col cols="12" md="8">
          <div class="text-h6 font-weight-bold mb-2" style="color: #0D1B2A">{{ exam.title }}</div>
          <div class="d-flex flex-wrap ga-4">
            <div>
              <span class="text-body-2" style="color: #888">Tashkilot: </span>
              <span class="text-body-2 font-weight-medium">{{ exam.organization?.name }}</span>
            </div>
            <div>
              <span class="text-body-2" style="color: #888">Tur: </span>
              <span class="text-body-2 font-weight-medium">{{ exam.exam_type?.name }}</span>
            </div>
            <div>
              <span class="text-body-2" style="color: #888">Sana: </span>
              <span class="text-body-2 font-weight-medium">{{ formatDate(exam.exam_date) }}</span>
            </div>
            <div>
              <span class="text-body-2" style="color: #888">Keyingi: </span>
              <span class="text-body-2 font-weight-medium">{{ formatDate(exam.next_exam_date) }}</span>
            </div>
            <div>
              <span class="text-body-2" style="color: #888">Chastota: </span>
              <span class="text-body-2 font-weight-medium">{{ exam.frequency_months }} oy</span>
            </div>
            <template v-if="isGuvohnoma">
              <div>
                <span class="text-body-2" style="color: #888">Kasb: </span>
                <span class="text-body-2 font-weight-medium">{{ exam.profession || '-' }}</span>
              </div>
              <div>
                <span class="text-body-2" style="color: #888">Razryad: </span>
                <span class="text-body-2 font-weight-medium">{{ exam.qualification_rank || '-' }}</span>
              </div>
              <div>
                <span class="text-body-2" style="color: #888">Bayonnoma: </span>
                <span class="text-body-2 font-weight-medium">{{ protocolText }}</span>
              </div>
            </template>
          </div>
        </v-col>
        <v-col cols="12" md="4" class="d-flex align-center justify-end">
          <v-chip :color="statusColor(exam.status)" size="large" label class="mr-2">
            {{ statusText(exam.status) }}
          </v-chip>
        </v-col>
      </v-row>
    </v-card>

    <!-- Online test links -->
    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="mb-6">
      <v-card-title class="pa-5 d-flex align-center">
        <v-icon icon="mdi-laptop" color="primary" class="mr-2" />
        <span style="color: #0D1B2A">Onlayn test havolalari</span>
        <v-spacer />
        <v-btn icon="mdi-refresh" variant="text" size="small" @click="fetchSessions" />
        <v-btn variant="tonal" color="primary" prepend-icon="mdi-printer" rounded="lg" size="small" class="mr-2"
          :disabled="!sessions.length" @click="printAccessCodes">
          ID larni chop etish
        </v-btn>
        <v-btn color="primary" prepend-icon="mdi-link-variant" rounded="lg" size="small" :loading="generating" @click="generateLinks">
          Havolalarni yaratish
        </v-btn>
      </v-card-title>
      <v-alert v-if="generateError" type="error" variant="tonal" density="compact" class="mx-4 mb-3">
        {{ generateError }}
      </v-alert>
      <v-divider />
      <v-data-table
        :headers="sessionHeaders"
        :items="sessions"
        :loading="loadingSessions"
        hover
        density="comfortable"
      >
        <template #item.employee.full_name="{ item }">
          {{ item.employee?.full_name }}
          <v-chip v-if="item.retake_of_result_id" size="x-small" color="warning" label class="ml-1">Qayta</v-chip>
        </template>
        <template #item.status="{ item }">
          <v-chip size="small" :color="sessionStatusColor(item.status)" label>{{ sessionStatusText(item.status) }}</v-chip>
        </template>
        <template #item.score_percent="{ item }">{{ item.score_percent != null ? item.score_percent + '%' : '-' }}</template>
        <template #item.access_code="{ item }">
          <span class="d-inline-flex align-center" style="white-space: nowrap">
            <span style="font-family: monospace; letter-spacing: 1px">{{ formatAccessCode(item.access_code) }}</span>
            <v-btn icon="mdi-content-copy" variant="text" size="x-small" class="ml-1" @click="copyAccessCode(item)" />
          </span>
        </template>
        <template #item.proctoring="{ item }">
          <div class="d-flex align-center ga-2">
            <v-chip size="small" label>{{ LEVEL_LABELS[item.effective_proctoring] || '-' }}</v-chip>
            <LowerProctoringButton
              v-if="['pending', 'in_progress'].includes(item.status) && item.effective_proctoring && item.effective_proctoring !== 'none'"
              :session-id="item.id"
              :level="item.effective_proctoring"
              :employee-name="item.employee?.full_name || ''"
              @lowered="fetchSessions"
            />
          </div>
        </template>
        <template #item.link="{ item }">
          <v-btn variant="text" size="small" prepend-icon="mdi-content-copy" @click="copyLink(item)">
            Havolani nusxalash
          </v-btn>
        </template>
      </v-data-table>
    </v-card>

    <AccessCodePrintSheet :sessions="sessions" :exam-title="exam?.title || ''" />

    <!-- Results table -->
    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0">
      <v-card-title class="pa-5 d-flex align-center">
        <v-icon icon="mdi-clipboard-list" color="primary" class="mr-2" />
        <span style="color: #0D1B2A">Natijalar</span>
        <v-spacer />
        <v-btn variant="tonal" color="primary" prepend-icon="mdi-certificate" rounded="lg" size="small" class="mr-2"
          :loading="generatingCertificates" @click="generateCertificates">
          {{ kindTitle(exam?.document_kind) }} yaratish
        </v-btn>
        <v-btn variant="tonal" color="primary" prepend-icon="mdi-printer" rounded="lg" size="small" class="mr-2"
          :loading="printingCertificates" @click="printCertificates">
          Imzolash uchun chop etish (PDF)
        </v-btn>
        <v-btn color="primary" prepend-icon="mdi-plus" rounded="lg" size="small" @click="openAddResult">
          Natija qo'shish
        </v-btn>
      </v-card-title>
      <v-alert v-if="certificateWarnings.length" type="warning" variant="tonal" density="compact" class="mx-4 mb-3" closable
        @click:close="certificateWarnings = []">
        <div class="font-weight-medium mb-1">Hujjatlarda ba'zi ma'lumotlar bo'sh qoldi:</div>
        <div v-for="w in certificateWarnings" :key="w">• {{ w }}</div>
      </v-alert>
      <v-divider />
      <v-data-table
        :headers="resultHeaders"
        :items="results"
        :loading="loadingResults"
        hover
        density="comfortable"
      >
        <template #item.grade="{ item }">
          <GradeBadge :grade="item.grade" />
        </template>
        <template #item.practical_grade="{ item }">
          <GradeBadge v-if="item.practical_grade" :grade="item.practical_grade" />
          <span v-else style="color: #999">—</span>
        </template>
        <template #item.score="{ item }">{{ item.score ?? '-' }}</template>
        <template #item.is_passed="{ item }">
          <v-icon :icon="item.is_passed ? 'mdi-check-circle' : 'mdi-close-circle'" :color="item.is_passed ? 'success' : 'error'" size="small" />
        </template>
        <template #item.retake_required="{ item }">
          <v-icon :icon="item.retake_required ? 'mdi-check-circle' : 'mdi-minus-circle'" :color="item.retake_required ? 'error' : 'grey'" size="small" />
        </template>
        <template #item.certificate="{ item }">
          <v-chip v-if="item.certificate" size="small" label :color="item.certificate.status === 'signed' ? 'success' : 'warning'"
            @click="router.push(`/certificates?periodic_exam_id=${route.params.id}`)">
            {{ item.certificate.number ? `№ ${item.certificate.number}` : "Raqam yo'q" }} · {{ item.certificate.status === 'signed' ? 'Imzolangan' : 'Imzo kutilmoqda' }}
          </v-chip>
          <span v-else style="color: #999">—</span>
        </template>
        <template #item.actions="{ item }">
          <v-btn icon="mdi-pencil" variant="text" size="small" color="warning" @click="openEditResult(item)" />
          <v-btn icon="mdi-delete" variant="text" size="small" color="error" @click="openDeleteResult(item)" />
        </template>
      </v-data-table>
    </v-card>

    <!-- Add/Edit Result Dialog -->
    <v-dialog v-model="resultDialog" max-width="500">
      <v-card rounded="xl">
        <v-card-title class="pa-6 d-flex align-center">
          <v-icon :icon="editResult ? 'mdi-pencil' : 'mdi-plus'" class="mr-2" color="primary" />
          {{ editResult ? 'Natijani tahrirlash' : 'Natija qo\'shish' }}
        </v-card-title>
        <v-divider />
        <v-card-text class="pa-6">
          <v-form ref="resultFormRef" @submit.prevent="saveResult">
            <v-autocomplete
              v-if="!editResult"
              v-model="resultForm.employee_id"
              :items="availableEmployees"
              item-title="full_name"
              item-value="id"
              label="Xodim *"
              variant="outlined"
              rounded="lg"
              :rules="[v => !!v || 'Majburiy maydon']"
              class="mb-3"
            />
            <v-select
              v-model="resultForm.grade"
              :items="GRADE_OPTIONS"
              label="Baho *"
              variant="outlined"
              rounded="lg"
              :rules="[v => !!v || 'Majburiy maydon']"
              class="mb-3"
            />
            <v-select
              v-if="isGuvohnoma"
              v-model="resultForm.practical_grade"
              :items="GRADE_OPTIONS"
              label="Amaliy baho"
              variant="outlined"
              rounded="lg"
              clearable
              class="mb-3"
            />
            <v-text-field
              v-model.number="resultForm.score"
              step="0.01"
              min="0"
              max="100"
              hint="Kasr ham bo'lishi mumkin, masalan 3.8"
              label="Ball"
              type="number"
              variant="outlined"
              rounded="lg"
              class="mb-3"
            />
            <v-text-field
              v-model="resultForm.exam_date"
              label="Topshirgan sana"
              type="date"
              variant="outlined"
              rounded="lg"
              class="mb-3"
            />
            <v-switch
              v-model="resultForm.retake_required"
              label="Qayta topshirish kerak"
              color="error"
              class="mb-2"
            />
            <v-textarea
              v-model="resultForm.notes"
              label="Izoh"
              variant="outlined"
              rounded="lg"
              rows="2"
            />
          </v-form>
        </v-card-text>
        <v-card-actions class="pa-4">
          <v-spacer />
          <v-btn variant="text" @click="resultDialog = false">Bekor qilish</v-btn>
          <v-btn color="primary" variant="flat" rounded="lg" :loading="savingResult" @click="saveResult">Saqlash</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <ConfirmDialog
      ref="confirmRef"
      title="Natijani o'chirish"
      message="Ushbu natijani o'chirmoqchimisiz?"
      @confirm="deleteResult"
    />

    <BulkPrintDialog ref="bulkPrintRef" @saved="fetchResults" />

    <v-snackbar v-model="certSnackbar" :color="certSnackbarColor" timeout="5000">{{ certSnackbarText }}</v-snackbar>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../../services/api'
import { notify } from '../../services/notify'
import { GRADE_OPTIONS, kindTitle } from '../../utils/documentKind'
import GradeBadge from '../../components/common/GradeBadge.vue'
import ConfirmDialog from '../../components/common/ConfirmDialog.vue'
import BulkPrintDialog from '../../components/certificates/BulkPrintDialog.vue'
import LowerProctoringButton from '../../components/proctoring/LowerProctoringButton.vue'
import AccessCodePrintSheet from '../../components/exams/AccessCodePrintSheet.vue'
import { formatAccessCode } from '../../utils/accessCode'
import { LEVEL_LABELS } from '../../proctoring/levels'
import { notify } from '../../services/notify'

const route = useRoute()
const router = useRouter()
const generatingCertificates = ref(false)
const printingCertificates = ref(false)
const bulkPrintRef = ref(null)
const certificateWarnings = ref([])
const certSnackbar = ref(false)
const certSnackbarText = ref('')
const certSnackbarColor = ref('success')
const exam = ref(null)
const results = ref([])
const availableEmployees = ref([])
const loadingResults = ref(false)
const resultDialog = ref(false)
const savingResult = ref(false)
const editResult = ref(null)
const deleteResultItem = ref(null)
const resultFormRef = ref(null)
const confirmRef = ref(null)
const sessions = ref([])
const loadingSessions = ref(false)
const generating = ref(false)
const generateError = ref('')

const isGuvohnoma = computed(() => exam.value?.document_kind === 'guvohnoma')
const protocolText = computed(() => {
  const parts = []
  if (exam.value?.protocol_number) parts.push(`№ ${exam.value.protocol_number}`)
  if (exam.value?.protocol_date) parts.push(formatDate(exam.value.protocol_date))
  return parts.join(', ') || '-'
})

const sessionHeaders = [
  { title: 'Xodim', key: 'employee.full_name' },
  { title: 'Holat', key: 'status' },
  { title: 'Ball', key: 'score_percent' },
  { title: 'ID', key: 'access_code', sortable: false },
  { title: 'Nazorat', key: 'proctoring', sortable: false },
  { title: 'Havola', key: 'link', sortable: false },
]

const resultHeaders = computed(() => [
  { title: 'Xodim', key: 'employee.full_name' },
  { title: "O'quvchi tashkiloti", key: 'employee.client_organization.name', sortable: false },
  { title: 'Lavozim', key: 'employee.position.name', sortable: false },
  { title: 'Ball', key: 'score' },
  { title: 'Baho', key: 'grade' },
  ...(isGuvohnoma.value ? [{ title: 'Amaliy baho', key: 'practical_grade' }] : []),
  { title: 'O\'tdi', key: 'is_passed', sortable: false },
  { title: 'Qayta topshirish', key: 'retake_required', sortable: false },
  { title: 'Izoh', key: 'notes', sortable: false },
  { title: kindTitle(exam.value?.document_kind), key: 'certificate', sortable: false },
  { title: 'Amallar', key: 'actions', sortable: false, align: 'end' },
])

function certNotify(text, color = 'success') {
  certSnackbarText.value = text
  certSnackbarColor.value = color
  certSnackbar.value = true
}

async function generateCertificates() {
  generatingCertificates.value = true
  try {
    const res = await api.post('/certificates/generate', { periodic_exam_id: Number(route.params.id) }, { silent: true })
    const { created, regenerated, skipped_signed, warnings } = res.data
    certNotify(`Yaratildi: ${created}, yangilandi: ${regenerated}, imzolangan (o'zgarmadi): ${skipped_signed}`)
    certificateWarnings.value = warnings || []
    await fetchResults()
  } catch (e) {
    certNotify(e.response?.data?.message || `${kindTitle(exam.value?.document_kind)} yaratib bo'lmadi`, 'error')
  }
  generatingCertificates.value = false
}

function printCertificates() {
  // Avval raqamlar kiritiladi (ketma-ket to'ldirish bilan), keyin PDF yuklanadi.
  bulkPrintRef.value.open(Number(route.params.id), exam.value?.document_kind)
}

const defaultResultForm = () => ({
  employee_id: null,
  grade: null,
  practical_grade: null,
  score: null,
  retake_required: false,
  notes: '',
})

const resultForm = ref(defaultResultForm())

function formatDate(d) {
  if (!d) return '-'
  const date = new Date(d)
  return `${String(date.getDate()).padStart(2,'0')}.${String(date.getMonth()+1).padStart(2,'0')}.${date.getFullYear()}`
}

function statusColor(s) {
  return { planned: 'primary', in_progress: 'warning', completed: 'success' }[s] || 'grey'
}

function statusText(s) {
  return { planned: 'Rejalashtirilgan', in_progress: 'Jarayonda', completed: 'Tugallangan' }[s] || s
}

function openAddResult() {
  editResult.value = null
  resultForm.value = defaultResultForm()
  resultDialog.value = true
}

function openEditResult(item) {
  editResult.value = item
  resultForm.value = {
    employee_id: item.employee_id,
    grade: item.grade,
    practical_grade: item.practical_grade ?? null,
    score: item.score,
    retake_required: item.retake_required,
    notes: item.notes || '',
  }
  resultDialog.value = true
}

function openDeleteResult(item) {
  deleteResultItem.value = item
  confirmRef.value.open()
}

async function fetchExam() {
  try {
    const res = await api.get(`/periodic-exams/${route.params.id}`)
    exam.value = res.data
    // Always load all org employees for the result entry dialog
    if (exam.value?.organization_id) {
      const empRes = await api.get('/employees', { params: { organization_id: exam.value.organization_id, is_active: 1 } })
      availableEmployees.value = empRes.data.data || empRes.data
    }
  } catch (e) {}
}

async function fetchResults() {
  loadingResults.value = true
  try {
    const res = await api.get(`/exam-results`, { params: { periodic_exam_id: route.params.id } })
    results.value = res.data.data || res.data
  } catch (e) {}
  loadingResults.value = false
}

async function saveResult() {
  const { valid } = await resultFormRef.value.validate()
  if (!valid) return
  savingResult.value = true
  try {
    if (editResult.value) {
      const res = await api.put(`/exam-results/${editResult.value.id}`, resultForm.value)
      // Guvohnoma bo'yicha ogohlantirish (masalan, amaliy baho qoniqarsiz).
      if (res.data.warning) notify(res.data.warning, 'warning')
    } else {
      await api.post(`/exam-results`, {
        ...resultForm.value,
        periodic_exam_id: Number(route.params.id),
      })
    }
    resultDialog.value = false
    await fetchResults()
  } catch (e) {}
  savingResult.value = false
}

async function deleteResult() {
  try {
    await api.delete(`/exam-results/${deleteResultItem.value.id}`)
    await fetchResults()
  } catch (e) {}
}

function sessionStatusColor(s) {
  return { pending: 'grey', in_progress: 'warning', completed: 'success', expired: 'error' }[s] || 'grey'
}

function sessionStatusText(s) {
  return { pending: 'Boshlanmagan', in_progress: 'Jarayonda', completed: 'Tugallangan', expired: 'Muddati o\'tgan' }[s] || s
}

async function fetchSessions() {
  loadingSessions.value = true
  try {
    const res = await api.get('/exam-sessions', { params: { periodic_exam_id: route.params.id } })
    sessions.value = res.data
  } catch (e) {}
  loadingSessions.value = false
}

async function generateLinks() {
  generating.value = true
  generateError.value = ''
  try {
    await api.post('/exam-sessions/generate', { periodic_exam_id: Number(route.params.id) }, { silent: true })
    await fetchSessions()
  } catch (e) {
    generateError.value = e.response?.data?.message || 'Havola yaratishda xatolik yuz berdi'
  }
  generating.value = false
}

function copyLink(item) {
  const url = `${window.location.origin}/test/${item.token}`
  navigator.clipboard.writeText(url)
}

async function copyAccessCode(item) {
  try {
    await navigator.clipboard.writeText(formatAccessCode(item.access_code))
    notify('ID nusxalandi', 'success')
  } catch {
    notify("Nusxalab bo'lmadi", 'error')
  }
}

function printAccessCodes() {
  window.print()
}

onMounted(async () => {
  await fetchExam()
  await fetchResults()
  await fetchSessions()
})
</script>
