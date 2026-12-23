<template>
  <div class="d-flex flex-column align-center">
    <div v-if="src" class="photo-frame mb-2">
      <img :src="src" alt="O'quvchi rasmi" />
    </div>
    <slot v-else name="placeholder">
      <div class="photo-frame mb-2 d-flex align-center justify-center">
        <v-progress-circular v-if="loading" indeterminate size="24" color="primary" />
        <v-icon v-else icon="mdi-account" size="48" color="grey" />
      </div>
    </slot>

    <div v-if="editable" class="d-flex flex-wrap justify-center ga-2">
      <v-btn
        size="small"
        variant="tonal"
        color="primary"
        prepend-icon="mdi-camera"
        :loading="busy"
        :disabled="disabled"
        @click="inputRef.click()"
      >
        Rasm yuklash
      </v-btn>
      <v-btn
        v-if="canRemove"
        size="small"
        variant="text"
        color="error"
        prepend-icon="mdi-delete"
        :disabled="busy || disabled"
        @click="remove"
      >
        O'chirish
      </v-btn>
      <input ref="inputRef" type="file" :accept="ACCEPT" class="d-none" @change="onSelect" />
    </div>

    <ConfirmDialog
      ref="confirmRef"
      title="Rasmni o'chirish"
      message="O'quvchi rasmini o'chirmoqchimisiz?"
      @confirm="deletePhoto"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onBeforeUnmount } from 'vue'
import api from '../../services/api'
import ConfirmDialog from '../common/ConfirmDialog.vue'
import { notify } from '../../services/notify'

const ACCEPT = '.jpg,.jpeg,.png'
const MAX_SIZE = 5 * 1024 * 1024

const props = defineProps({
  // null — xodim hali saqlanmagan: fayl `pendingFile`da turadi, saqlangach ota komponent yuklaydi.
  employeeId: { type: [Number, String], default: null },
  hasPhoto: { type: Boolean, default: false },
  editable: { type: Boolean, default: false },
  // Ota oyna saqlayotganda rasmni o'zgartirib bo'lmaydi.
  disabled: { type: Boolean, default: false },
  pendingFile: { type: Object, default: null },
})
// `update:busy` — yuklash/o'chirish ketyapti: ota oyna shu paytda yopilmasin, aks holda `changed` yo'qoladi.
const emit = defineEmits(['update:pendingFile', 'update:busy', 'changed'])

const inputRef = ref(null)
const confirmRef = ref(null)
const src = ref('')
const loading = ref(false)
const busy = ref(false)
// Eskirgan javob (boshqa xodimga o'tilgan) rasmni almashtirib yubormasin.
let request = 0
let unmounted = false

const canRemove = computed(() => (props.employeeId ? props.hasPhoto : !!props.pendingFile))

function setSrc(blob) {
  if (src.value) URL.revokeObjectURL(src.value)
  // Komponent yopilgandan keyin yangi URL yaratilmaydi — uni bo'shatadigan joy qolmagan.
  src.value = blob && !unmounted ? URL.createObjectURL(blob) : ''
}

function setBusy(value) {
  busy.value = value
  emit('update:busy', value)
}

async function load() {
  if (unmounted) return
  const current = ++request
  if (!props.employeeId) {
    loading.value = false
    setSrc(props.pendingFile)
    return
  }
  if (!props.hasPhoto) {
    loading.value = false
    setSrc(null)
    return
  }
  loading.value = true
  try {
    const res = await api.get(`/employees/${props.employeeId}/photo`, { responseType: 'blob', silent: true })
    if (current === request) setSrc(res.data)
  } catch (e) {
    if (current === request) setSrc(null)
  }
  if (current === request) loading.value = false
}

// Boshqa xodimga o'tilganda oldingi rasm ko'rinib turmasin.
watch(() => props.employeeId, () => setSrc(null))
watch(() => [props.employeeId, props.hasPhoto, props.pendingFile], load, { immediate: true })

async function onSelect(event) {
  const file = event.target.files?.[0]
  // Shu faylni qayta tanlaganda ham `change` ishlasin.
  event.target.value = ''
  if (!file) return
  if (!['image/jpeg', 'image/png'].includes(file.type)) return notify('Rasm JPG yoki PNG bo\'lishi kerak')
  if (file.size > MAX_SIZE) return notify('Rasm hajmi 5 MB dan oshmasin')

  if (!props.employeeId) {
    emit('update:pendingFile', file)
    return
  }

  const data = new FormData()
  data.append('photo', file)
  setBusy(true)
  try {
    const res = await api.post(`/employees/${props.employeeId}/photo`, data, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    emit('changed', res.data)
    if (res.data.warning) notify(res.data.warning)
    // Rasm almashtirilganda `hasPhoto` o'zgarmaydi — serverda saqlangan (kesilgan) rasmni qo'lda qayta yuklaymiz.
    await nextTick()
    await load()
  } catch (e) {
    // Xatoni api interceptor ko'rsatadi.
  }
  setBusy(false)
}

function remove() {
  if (!props.employeeId) return emit('update:pendingFile', null)
  confirmRef.value.open()
}

async function deletePhoto() {
  setBusy(true)
  try {
    const res = await api.delete(`/employees/${props.employeeId}/photo`)
    emit('changed', res.data)
    if (res.data.warning) notify(res.data.warning)
  } catch (e) {}
  setBusy(false)
}

onBeforeUnmount(() => {
  unmounted = true
  request++
  setSrc(null)
})
</script>

<style scoped>
.photo-frame {
  width: 108px;
  height: 144px;
  border: 1px solid #e8eaf0;
  border-radius: 8px;
  overflow: hidden;
  background: #f5f6f8;
}
.photo-frame img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
