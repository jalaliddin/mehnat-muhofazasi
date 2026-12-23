<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-2">
      <div class="text-h5 font-weight-bold" style="color: #0D1B2A">{{ pageTitle }}</div>
      <v-btn color="primary" prepend-icon="mdi-plus" rounded="lg" @click="openCreate">
        Yangi tashkilot
      </v-btn>
    </div>
    <div class="text-body-2 mb-6" style="color: #5b6475">
      O'quvchilar qaysi tashkilotdan kelgani shu ro'yxatdan tanlanadi.
    </div>

    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="mb-4 pa-4">
      <v-row dense>
        <v-col v-if="authStore.isAdmin" cols="12" sm="4" md="3">
          <v-select
            v-model="filterOrg"
            :items="organizations"
            item-title="name"
            item-value="id"
            label="Tashkilot"
            variant="outlined"
            density="compact"
            hide-details
            rounded="lg"
            clearable
          />
        </v-col>
        <v-col cols="12" sm="4" md="4">
          <v-text-field
            v-model="search"
            placeholder="Nomi yoki STIR bo'yicha qidirish"
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            rounded="lg"
          />
        </v-col>
      </v-row>
    </v-card>

    <v-alert v-if="loadError" type="error" variant="tonal" rounded="lg" class="mb-4">{{ loadError }}</v-alert>

    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0">
      <v-data-table
        :headers="headers"
        :items="filteredItems"
        :loading="loading"
        hover
        rounded="xl"
        no-data-text="Hali tashkilot qo'shilmagan"
      >
        <template #item.inn="{ item }">{{ item.inn || '—' }}</template>
        <template #item.phone="{ item }">{{ item.phone || '—' }}</template>
        <template #item.employees_count="{ item }">
          <v-chip size="small" variant="tonal" :color="item.employees_count ? 'primary' : undefined">
            {{ item.employees_count }}
          </v-chip>
        </template>
        <template #item.actions="{ item }">
          <v-btn icon="mdi-pencil" variant="text" size="small" color="primary" aria-label="Tahrirlash" @click="openEdit(item)" />
          <v-btn icon="mdi-delete" variant="text" size="small" color="error" aria-label="O'chirish" @click="openDelete(item)" />
        </template>
      </v-data-table>
    </v-card>

    <v-dialog v-model="dialog" max-width="500">
      <v-card rounded="xl">
        <v-card-title class="pa-6 d-flex align-center">
          <v-icon :icon="editItem ? 'mdi-pencil' : 'mdi-plus'" class="mr-2" color="primary" />
          {{ editItem ? 'Tashkilotni tahrirlash' : 'Yangi tashkilot' }}
        </v-card-title>
        <v-divider />
        <v-card-text class="pa-6">
          <v-form ref="formRef" @submit.prevent="save">
            <v-select
              v-if="authStore.isAdmin"
              v-model="form.organization_id"
              :disabled="!!editItem"
              :items="organizations"
              item-title="name"
              item-value="id"
              label="Qaysi tashkilot ro'yxatiga *"
              variant="outlined"
              rounded="lg"
              :rules="[v => !!v || 'Majburiy maydon']"
              :error-messages="fieldErrors.organization_id"
              class="mb-3"
            />
            <v-text-field
              v-model="form.name"
              label="Tashkilot nomi *"
              variant="outlined"
              rounded="lg"
              :rules="[v => !!v?.trim() || 'Majburiy maydon']"
              :error-messages="fieldErrors.name"
              class="mb-3"
              @update:model-value="fieldErrors.name = []"
            />
            <v-text-field
              v-model="form.inn"
              label="STIR"
              variant="outlined"
              rounded="lg"
              maxlength="20"
              :error-messages="fieldErrors.inn"
              class="mb-3"
            />
            <v-text-field
              v-model="form.phone"
              label="Telefon"
              variant="outlined"
              rounded="lg"
              maxlength="30"
              :error-messages="fieldErrors.phone"
            />
          </v-form>
          <v-alert v-if="formError" type="error" variant="tonal" rounded="lg" density="compact" class="mt-3">
            {{ formError }}
          </v-alert>
        </v-card-text>
        <v-card-actions class="pa-4">
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Bekor qilish</v-btn>
          <v-btn color="primary" variant="flat" rounded="lg" :loading="saving" @click="save">Saqlash</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <ConfirmDialog
      ref="confirmRef"
      title="Tashkilotni o'chirish"
      :message="deleteMessage"
      confirm-text="O'chirish"
      @confirm="remove"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../../services/api'
import ConfirmDialog from '../../components/common/ConfirmDialog.vue'
import { useAuthStore } from '../../stores/auth'

const authStore = useAuthStore()
// Adminning sidebar'ida "Tashkilotlar" (asosiy tashkilotlar) bandi bor, shuning uchun bu sahifa unda boshqacha ataladi.
const pageTitle = computed(() => (authStore.isAdmin ? "O'quvchi tashkilotlari" : 'Tashkilotlar'))

const items = ref([])
const organizations = ref([])
const loading = ref(false)
const loadError = ref('')
const dialog = ref(false)
const saving = ref(false)
const editItem = ref(null)
const deleteItem = ref(null)
const search = ref('')
const filterOrg = ref(null)
const formRef = ref(null)
const confirmRef = ref(null)
const formError = ref('')
const fieldErrors = ref({})

const emptyForm = () => ({ name: '', inn: '', phone: '', organization_id: authStore.isAdmin ? filterOrg.value : authStore.organizationId })
const form = ref(emptyForm())

const headers = computed(() => [
  { title: 'Nomi', key: 'name' },
  { title: 'STIR', key: 'inn' },
  { title: 'Telefon', key: 'phone' },
  { title: "O'quvchilar", key: 'employees_count', align: 'center' },
  ...(authStore.isAdmin ? [{ title: 'Tashkilot', key: 'organization.name' }] : []),
  { title: 'Amallar', key: 'actions', sortable: false, align: 'end' },
])

const filteredItems = computed(() => {
  let list = items.value
  if (filterOrg.value) list = list.filter(i => i.organization_id === filterOrg.value)
  if (search.value) {
    const q = search.value.toLowerCase()
    list = list.filter(i => i.name?.toLowerCase().includes(q) || i.inn?.includes(q))
  }
  return list
})

const deleteMessage = computed(() => {
  const item = deleteItem.value
  if (!item) return ''
  const tail = item.employees_count
    ? ` ${item.employees_count} ta o'quvchi o'chmaydi, ulardagi tashkilot maydoni bo'shaydi.`
    : ''
  return `"${item.name}" tashkilotini o'chirmoqchimisiz?${tail}`
})

function resetErrors() {
  formError.value = ''
  fieldErrors.value = {}
}

function openCreate() {
  editItem.value = null
  form.value = emptyForm()
  resetErrors()
  dialog.value = true
}

function openEdit(item) {
  editItem.value = item
  form.value = { name: item.name, inn: item.inn || '', phone: item.phone || '', organization_id: item.organization_id }
  resetErrors()
  dialog.value = true
}

function openDelete(item) {
  deleteItem.value = item
  confirmRef.value.open()
}

async function fetchAll() {
  loading.value = true
  loadError.value = ''
  try {
    const requests = [api.get('/client-organizations', { silent: true })]
    if (authStore.isAdmin) requests.push(api.get('/organizations', { silent: true }))
    const [listRes, orgRes] = await Promise.all(requests)
    items.value = listRes.data
    if (orgRes) organizations.value = orgRes.data.data || orgRes.data
  } catch (e) {
    loadError.value = "Ro'yxatni yuklab bo'lmadi. Sahifani yangilab ko'ring."
  }
  loading.value = false
}

async function save() {
  const { valid } = await formRef.value.validate()
  if (!valid) return
  saving.value = true
  resetErrors()
  const payload = { name: form.value.name.trim(), inn: form.value.inn || null, phone: form.value.phone || null }
  try {
    if (editItem.value) {
      await api.put(`/client-organizations/${editItem.value.id}`, payload, { silent: true })
    } else {
      await api.post('/client-organizations', { ...payload, organization_id: form.value.organization_id }, { silent: true })
    }
    dialog.value = false
    await fetchAll()
  } catch (e) {
    if (e.response?.status === 422 && e.response.data?.errors) {
      fieldErrors.value = e.response.data.errors
    } else {
      formError.value = e.response?.data?.message || "Saqlab bo'lmadi. Qayta urinib ko'ring."
    }
  }
  saving.value = false
}

async function remove() {
  try {
    await api.delete(`/client-organizations/${deleteItem.value.id}`, { silent: true })
    await fetchAll()
  } catch (e) {
    loadError.value = e.response?.data?.message || "O'chirib bo'lmadi. Qayta urinib ko'ring."
  }
}

onMounted(fetchAll)
</script>
