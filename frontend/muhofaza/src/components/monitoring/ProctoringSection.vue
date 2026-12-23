<template>
  <div class="proctoring mb-4">
    <div class="d-flex align-center mb-3" style="gap: 8px">
      <div class="text-subtitle-2 font-weight-bold flex-grow-1" style="color: #0D1B2A">Test nazorati: {{ LEVEL_LABELS[detail.proctoring] }}</div>
      <LowerProctoringButton
        v-if="canLower"
        :session-id="detail.id"
        :level="detail.proctoring"
        :employee-name="detail.employee?.full_name"
        @lowered="level => emit('lowered', level)"
      />
    </div>

    <div class="d-flex mb-3" style="gap: 12px">
      <div v-for="photo in photos" :key="photo.title" class="photo">
        <div class="text-caption mb-1" style="color: #777">{{ photo.title }}</div>
        <div class="photo-box" :class="{ clickable: photo.url }" @click="photo.url && zoom(photo.url, photo.caption)">
          <img v-if="photo.url" :src="photo.url" :alt="photo.title">
          <v-progress-circular v-else-if="photo.url === null" indeterminate size="20" width="2" />
          <v-icon v-else-if="photo.url === false" icon="mdi-image-broken-variant" color="grey" />
          <span v-else class="text-caption" style="color: #999">Rasm yo'q</span>
        </div>
      </div>
    </div>

    <div class="text-caption mb-3 text-break" style="color: #666">
      IP: {{ detail.start_ip || '—' }} · Brauzer: {{ detail.start_user_agent || '—' }}
    </div>

    <div v-if="detail.events.length" class="events mb-3">
      <div v-for="(e, i) in detail.events" :key="i" class="d-flex text-body-2" style="gap: 8px">
        <span style="color: #888">{{ time(e.occurred_at) }}</span>
        <div class="flex-grow-1">
          {{ EVENT_LABELS[e.type] || e.type }}
          <div v-if="e.type === 'proctoring_lowered'" class="text-caption" style="color: #666">{{ loweredText(e.meta) }}</div>
        </div>
        <span v-if="e.meta?.duration_ms != null" style="color: #888">{{ Math.round(e.meta.duration_ms / 1000) }} s</span>
      </div>
    </div>

    <div v-for="group in galleries" :key="group.title" class="mb-2">
      <div class="text-caption font-weight-bold mb-1" style="color: #555">{{ group.title }}</div>
      <div v-if="group.items.length" class="thumbs">
        <div v-for="s in group.items" :key="s.id" class="thumb" :class="{ clickable: images.get(s.id) }"
          @click="images.get(s.id) && zoom(images.get(s.id), caption(s))">
          <img v-if="images.get(s.id)" :src="images.get(s.id)" :alt="caption(s)" :title="caption(s)">
          <v-icon v-else-if="images.get(s.id) === false" icon="mdi-image-broken-variant" color="grey" size="18" />
          <v-progress-circular v-else indeterminate size="16" width="2" />
        </div>
      </div>
      <div v-else class="text-caption" style="color: #999">Rasm yo'q</div>
    </div>

    <v-dialog v-model="zoomOpen" max-width="960">
      <v-card v-if="zoomed" rounded="xl">
        <div class="d-flex align-center pa-3">
          <div class="text-body-2 font-weight-bold flex-grow-1">{{ zoomed.caption }}</div>
          <v-btn icon="mdi-close" variant="text" size="small" @click="zoomOpen = false" />
        </div>
        <img :src="zoomed.url" :alt="zoomed.caption" class="zoomed">
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onUnmounted } from 'vue'
import api from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { LEVEL_LABELS } from '../../proctoring/levels'
import { EVENT_LABELS, TRIGGER_LABELS } from '../../proctoring/labels'
import LowerProctoringButton from '../proctoring/LowerProctoringButton.vue'

// Bitta sessiyaga bog'langan: boshqa sessiya uchun komponent qayta yaratiladi.
const props = defineProps({
  detail: { type: Object, required: true },
})
const emit = defineEmits(['lowered'])

const authStore = useAuthStore()
// Ruxsat ro'yxati: faqat admin va operator (auditor va boshqa rollar ko'radi, bosa olmaydi).
const canLower = computed(() => (authStore.isAdmin || authStore.isOperator) && props.detail.status === 'in_progress' && props.detail.proctoring !== 'none')

// Kalit (surat id yoki 'employee') → object URL; null — yuklanmoqda, false — yuklab bo'lmadi.
const images = reactive(new Map())
const aborter = new AbortController()

async function fetchImage(key, path) {
  if (images.has(key)) return
  images.set(key, null)
  try {
    const res = await api.get(`/monitoring/sessions/${props.detail.id}/${path}`, { responseType: 'blob', silent: true, signal: aborter.signal })
    if (!aborter.signal.aborted) images.set(key, URL.createObjectURL(res.data))
  } catch (e) {
    images.set(key, false)
  }
}

watch(() => props.detail, detail => {
  if (detail.has_employee_photo) fetchImage('employee', 'employee-photo')
  for (const s of detail.snapshots) fetchImage(s.id, `snapshots/${s.id}`)
}, { immediate: true })

onUnmounted(() => {
  aborter.abort()
  for (const url of images.values()) if (url) URL.revokeObjectURL(url)
  images.clear()
})

function time(iso) {
  return new Date(iso).toLocaleTimeString('uz-UZ', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
}

// Kim va qaysi darajadan qaysi darajaga pasaytirgani.
function loweredText(meta) {
  const level = key => LEVEL_LABELS[key] || key
  const change = `${level(meta?.from)} → ${level(meta?.to)}`
  return meta?.user_name ? `${meta.user_name}: ${change}` : change
}

function caption(s) {
  return `${time(s.taken_at)} · ${TRIGGER_LABELS[s.trigger] || s.trigger}`
}

const photos = computed(() => {
  const selfie = props.detail.snapshots.findLast(s => s.kind === 'selfie')
  // url: undefined — rasm yo'q.
  return [
    { title: 'Selfi', url: selfie && images.get(selfie.id), caption: selfie && caption(selfie) },
    { title: 'Xodim rasmi', url: props.detail.has_employee_photo ? images.get('employee') : undefined, caption: 'Xodim rasmi' },
  ]
})

const galleries = computed(() => [
  { title: 'Kamera', items: props.detail.snapshots.filter(s => s.kind === 'camera') },
  { title: 'Ekran', items: props.detail.snapshots.filter(s => s.kind === 'screen') },
])

const zoomed = ref(null)
const zoomOpen = ref(false)

function zoom(url, text) {
  zoomed.value = { url, caption: text }
  zoomOpen.value = true
}
</script>

<style scoped>
.proctoring {
  border: 1px solid #e8eaf0;
  border-radius: 12px;
  padding: 12px;
}
.photo {
  flex: 1;
  min-width: 0;
}
.photo-box,
.thumb {
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f5f6f9;
  border-radius: 8px;
  overflow: hidden;
}
.photo-box {
  height: 150px;
}
.photo-box img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.events {
  max-height: 200px;
  overflow-y: auto;
}
.thumbs {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  max-height: 180px;
  overflow-y: auto;
}
.thumb {
  width: 92px;
  height: 62px;
}
.thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.clickable {
  cursor: pointer;
}
.zoomed {
  display: block;
  width: 100%;
  max-height: 80vh;
  object-fit: contain;
}
</style>
