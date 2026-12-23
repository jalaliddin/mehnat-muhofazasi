<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <div class="text-h5 font-weight-bold" style="color: #0D1B2A">Arizalar</div>
        <div class="text-body-2" style="color: #666">Landing sahifadagi shakl orqali tashkilotlardan kelgan arizalar</div>
      </div>
    </div>

    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="mb-4 pa-4">
      <v-chip-group v-model="status" selected-class="text-primary" mandatory>
        <v-chip value="all" variant="outlined" filter>Hammasi</v-chip>
        <v-chip v-for="s in STATUSES" :key="s.value" :value="s.value" variant="outlined" filter>
          {{ s.title }}<span v-if="s.value === 'new' && newCount" class="ml-1 font-weight-bold">({{ newCount }})</span>
        </v-chip>
      </v-chip-group>
    </v-card>

    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0">
      <v-alert v-if="loadError" type="error" variant="tonal" rounded="0">{{ loadError }}</v-alert>
      <v-data-table-server
        v-model:page="page"
        v-model:items-per-page="perPage"
        :headers="headers"
        :items="leads"
        :items-length="total"
        :loading="loading"
        :items-per-page-options="[10, 25, 50, 100]"
        no-data-text="Hali ariza yo'q"
        loading-text="Yuklanmoqda..."
        items-per-page-text="Sahifada:"
        hover
        @update:options="load"
      >
        <template #item.created_at="{ item }">
          <span class="text-no-wrap">{{ formatDate(item.created_at) }}</span>
        </template>
        <template #item.organization_name="{ item }">
          <div class="font-weight-medium">{{ item.organization_name }}</div>
          <div class="text-caption" style="color: #666">{{ item.contact_name }}</div>
        </template>
        <template #item.contact="{ item }">
          <a :href="`tel:${item.phone.replace(/[^\d+]/g, '')}`" class="text-no-wrap">{{ item.phone }}</a>
          <div v-if="item.email" class="text-caption"><a :href="`mailto:${item.email}`">{{ item.email }}</a></div>
        </template>
        <template #item.trainees_count="{ item }">{{ item.trainees_count ?? '—' }}</template>
        <template #item.message="{ item }">
          <div style="max-width: 320px; white-space: pre-line">{{ item.message || '—' }}</div>
        </template>
        <template #item.locale="{ item }">{{ item.locale === 'ru' ? 'RU' : 'UZ' }}</template>
        <template #item.status="{ item }">
          <v-select
            :model-value="item.status"
            :items="STATUSES"
            :loading="savingId === item.id"
            :disabled="savingId === item.id"
            density="compact"
            variant="outlined"
            hide-details
            rounded="lg"
            style="min-width: 160px"
            @update:model-value="v => setStatus(item, v)"
          >
            <template #selection="{ item: sel }">
              <v-chip :color="COLORS[sel.value]" size="small" label>{{ sel.title }}</v-chip>
            </template>
          </v-select>
        </template>
      </v-data-table-server>
    </v-card>

    <v-snackbar v-model="snackbar" :color="snackbarColor" timeout="4000">{{ snackbarText }}</v-snackbar>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import api from '../../services/api'

const STATUSES = [
  { value: 'new', title: 'Yangi' },
  { value: 'contacted', title: "Bog'lanildi" },
  { value: 'closed', title: 'Yopildi' },
]
const COLORS = { new: 'orange', contacted: 'primary', closed: 'grey' }

const headers = [
  { title: 'Sana', key: 'created_at', sortable: false },
  { title: 'Tashkilot', key: 'organization_name', sortable: false },
  { title: 'Aloqa', key: 'contact', sortable: false },
  { title: "O'quvchilar", key: 'trainees_count', sortable: false },
  { title: 'Izoh', key: 'message', sortable: false },
  { title: 'Til', key: 'locale', sortable: false },
  { title: 'Holat', key: 'status', sortable: false },
]

const leads = ref([])
const total = ref(0)
const newCount = ref(0)
const page = ref(1)
const perPage = ref(25)
const status = ref('all')
const loading = ref(false)
const loadError = ref('')
const savingId = ref(null)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

function notify(text, color = 'success') {
  snackbarText.value = text
  snackbarColor.value = color
  snackbar.value = true
}

function formatDate(d) {
  if (!d) return '—'
  const dt = new Date(d)
  const pad = n => String(n).padStart(2, '0')
  return `${pad(dt.getDate())}.${pad(dt.getMonth() + 1)}.${dt.getFullYear()} ${pad(dt.getHours())}:${pad(dt.getMinutes())}`
}

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const params = { page: page.value, per_page: perPage.value }
    if (status.value !== 'all') params.status = status.value
    const res = await api.get('/leads', { params, silent: true })
    leads.value = res.data.data
    total.value = res.data.meta.total
    newCount.value = res.data.new_count
    window.dispatchEvent(new CustomEvent('leads-changed', { detail: newCount.value }))
  } catch (e) {
    loadError.value = "Arizalarni yuklab bo'lmadi"
  }
  loading.value = false
}

watch(status, () => {
  if (page.value !== 1) page.value = 1
  else load()
})

async function setStatus(item, value) {
  if (value === item.status) return
  savingId.value = item.id
  try {
    const res = await api.put(`/leads/${item.id}`, { status: value }, { silent: true })
    item.status = res.data.status
    notify('Holat saqlandi')
    await load()
  } catch (e) {
    notify(e.response?.data?.message || "Saqlab bo'lmadi", 'error')
  }
  savingId.value = null
}
</script>
