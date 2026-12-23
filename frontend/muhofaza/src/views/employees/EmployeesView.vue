<template>
  <div>
    <div class="d-flex align-center justify-space-between mb-6">
      <div class="text-h5 font-weight-bold" style="color: #0D1B2A">Xodimlar</div>
      <v-btn color="primary" prepend-icon="mdi-plus" rounded="lg" @click="openCreate">
        Yangi Xodim
      </v-btn>
    </div>

    <!-- Filters -->
    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0" class="mb-4 pa-4">
      <v-row dense>
        <v-col cols="12" sm="4" md="3">
          <v-select
            v-if="authStore.isAdmin"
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
            @update:model-value="onOrgChange"
          />
        </v-col>
        <v-col cols="12" sm="4" md="3">
          <v-select
            v-model="filterDept"
            :items="departments"
            item-title="name"
            item-value="id"
            label="Bo'lim"
            variant="outlined"
            density="compact"
            hide-details
            rounded="lg"
            clearable
          />
        </v-col>
        <v-col cols="12" sm="4" md="3">
          <v-select
            v-model="filterClient"
            :items="clientOrganizations"
            item-title="name"
            item-value="id"
            label="O'quvchi tashkiloti"
            variant="outlined"
            density="compact"
            hide-details
            rounded="lg"
            clearable
          />
        </v-col>
        <v-col cols="12" sm="4" md="3">
          <v-text-field
            v-model="search"
            placeholder="Qidirish (ism, FIO)..."
            prepend-inner-icon="mdi-magnify"
            variant="outlined"
            density="compact"
            hide-details
            rounded="lg"
          />
        </v-col>
      </v-row>
    </v-card>

    <v-card rounded="xl" elevation="0" style="border: 1px solid #e8eaf0">
      <v-data-table
        :headers="headers"
        :items="filteredEmployees"
        :loading="loading"
        hover
        rounded="xl"
      >
        <template #item.full_name="{ item }">
          <span v-if="authStore.isRegistrar" class="font-weight-medium">{{ item.full_name }}</span>
          <router-link v-else :to="`/employees/${item.id}`" class="text-primary text-decoration-none font-weight-medium">
            {{ item.full_name }}
          </router-link>
        </template>
        <template #item.is_active="{ item }">
          <v-chip size="x-small" :color="item.is_active ? 'success' : 'error'">
            {{ item.is_active ? 'Faol' : 'Nofaol' }}
          </v-chip>
        </template>
        <template #item.actions="{ item }">
          <v-btn v-if="!authStore.isRegistrar" icon="mdi-eye" variant="text" size="small" color="primary" :to="`/employees/${item.id}`" />
          <v-btn icon="mdi-pencil" variant="text" size="small" color="warning" @click="openEdit(item)" />
          <v-btn v-if="!authStore.isRegistrar" icon="mdi-delete" variant="text" size="small" color="error" @click="openDelete(item)" />
        </template>
      </v-data-table>
    </v-card>

    <!-- Create/Edit Dialog -->
    <v-dialog v-model="dialog" max-width="600" :persistent="photoBusy || saving">
      <v-card rounded="xl">
        <v-card-title class="pa-6 d-flex align-center">
          <v-icon :icon="editItem ? 'mdi-pencil' : 'mdi-plus'" class="mr-2" color="primary" />
          {{ editItem ? "Xodimni tahrirlash" : "Yangi Xodim" }}
        </v-card-title>
        <v-divider />
        <v-card-text class="pa-6">
          <v-form ref="formRef" @submit.prevent="save">
            <v-row dense>
              <v-col cols="12" class="mb-4">
                <EmployeePhoto
                  :employee-id="editItem?.id ?? null"
                  :has-photo="!!editItem?.photo_path"
                  editable
                  :disabled="saving"
                  v-model:pending-file="photoFile"
                  @update:busy="photoBusy = $event"
                  @changed="onPhotoChanged"
                />
              </v-col>
              <v-col cols="12">
                <v-text-field
                  v-model="form.full_name"
                  label="To'liq ism *"
                  variant="outlined"
                  rounded="lg"
                  :rules="[v => !!v || 'Majburiy maydon']"
                />
              </v-col>
              <v-col cols="12" sm="6" v-if="authStore.isAdmin">
                <v-select
                  v-model="form.organization_id"
                  :disabled="!!editItem"
                  :hint="editItem ? 'Tashkilotni tahrirlashda o\'zgartirib bo\'lmaydi' : ''"
                  :persistent-hint="!!editItem"
                  :items="organizations"
                  item-title="name"
                  item-value="id"
                  label="Tashkilot *"
                  variant="outlined"
                  rounded="lg"
                  :rules="[v => !!v || 'Majburiy maydon']"
                  @update:model-value="onFormOrgChange"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-select
                  v-model="form.client_organization_id"
                  :items="formClientOrganizations"
                  item-title="name"
                  item-value="id"
                  label="O'quvchi tashkiloti"
                  hint="O'quvchi qaysi tashkilotdan kelgani"
                  variant="outlined"
                  rounded="lg"
                  clearable
                  :error-messages="fieldErrors.client_organization_id"
                >
                  <template #append>
                    <v-btn
                      icon="mdi-plus"
                      variant="tonal"
                      size="small"
                      color="primary"
                      aria-label="Yangi o'quvchi tashkiloti qo'shish"
                      :disabled="quickDisabled"
                      @click="clientCreateRef.open()"
                    />
                  </template>
                </v-select>
              </v-col>
              <v-col cols="12" sm="6">
                <v-select
                  v-model="form.department_id"
                  :items="formDepartments"
                  item-title="name"
                  item-value="id"
                  label="Bo'lim"
                  variant="outlined"
                  rounded="lg"
                  clearable
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-select
                  v-model="form.position_id"
                  :items="positions"
                  item-title="name"
                  item-value="id"
                  label="Lavozim *"
                  variant="outlined"
                  rounded="lg"
                  :rules="[v => !!v || 'Majburiy maydon']"
                  clearable
                >
                  <template #append>
                    <v-btn
                      icon="mdi-plus"
                      variant="tonal"
                      size="small"
                      color="primary"
                      aria-label="Yangi lavozim qo'shish"
                      :disabled="quickDisabled"
                      @click="positionCreateRef.open()"
                    />
                  </template>
                </v-select>
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.personnel_number"
                  label="Shaxsiy raqam"
                  variant="outlined"
                  rounded="lg"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.hire_date"
                  label="Ishga kirgan sana"
                  type="date"
                  variant="outlined"
                  rounded="lg"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-text-field
                  v-model="form.phone"
                  label="Telefon"
                  variant="outlined"
                  rounded="lg"
                />
              </v-col>
              <v-col cols="12" sm="6">
                <v-switch
                  v-model="form.is_active"
                  label="Faol xodim"
                  color="success"
                  inset
                />
              </v-col>
            </v-row>
          </v-form>
          <v-alert v-if="formError" type="error" variant="tonal" rounded="lg" density="compact" class="mt-3">
            {{ formError }}
          </v-alert>
        </v-card-text>
        <v-card-actions class="pa-4">
          <v-spacer />
          <v-btn variant="text" :disabled="photoBusy || saving" @click="dialog = false">Bekor qilish</v-btn>
          <v-btn color="primary" variant="flat" rounded="lg" :loading="saving" :disabled="photoBusy" @click="save">Saqlash</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <QuickCreateDialog
      ref="positionCreateRef"
      title="Yangi lavozim"
      endpoint="/positions"
      :organization-id="quickOrgId"
      @created="onPositionCreated"
    />
    <QuickCreateDialog
      ref="clientCreateRef"
      title="Yangi o'quvchi tashkiloti"
      endpoint="/client-organizations"
      :organization-id="quickOrgId"
      @created="onClientCreated"
    />

    <ConfirmDialog
      ref="confirmRef"
      title="Xodimni o'chirish"
      :message="`'${deleteItem?.full_name}' xodimini o'chirmoqchimisiz?`"
      @confirm="deleteEmployee"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import api from '../../services/api'
import ConfirmDialog from '../../components/common/ConfirmDialog.vue'
import QuickCreateDialog from '../../components/common/QuickCreateDialog.vue'
import EmployeePhoto from '../../components/employees/EmployeePhoto.vue'
import { notify } from '../../services/notify'
import { errorMessage } from '../../utils/errorMessage'
import { useAuthStore } from '../../stores/auth'

const authStore = useAuthStore()
const employees = ref([])
const organizations = ref([])
const departments = ref([])
const formDepartments = ref([])
const clientOrganizations = ref([])
const formClientOrganizations = ref([])
const filterClient = ref(null)
const formError = ref('')
const fieldErrors = ref({})
const positions = ref([])
const loading = ref(false)
const dialog = ref(false)
const saving = ref(false)
const editItem = ref(null)
// Yangi xodim uchun tanlangan rasm: xodim saqlangach alohida yuklanadi.
const photoFile = ref(null)
// Mavjud xodim rasmi yuklanayotganda/o'chirilayotganda oynani yopib bo'lmaydi.
const photoBusy = ref(false)
// Brauzerning "Orqaga" tugmasi oynani sahifa bilan birga yopib yubormasin.
onBeforeRouteLeave(() => !photoBusy.value)
const deleteItem = ref(null)
const search = ref('')
const filterOrg = ref(null)
const filterDept = ref(null)
const formRef = ref(null)
const confirmRef = ref(null)
const positionCreateRef = ref(null)
const clientCreateRef = ref(null)

// Admin uchun tashkilot tanlanmaguncha "+" faol emas; operator/ro'yxatdan o'tkazuvchida tashkilot serverda belgilanadi.
const quickOrgId = computed(() => (authStore.isAdmin ? form.value.organization_id : null))
const quickDisabled = computed(() => authStore.isAdmin && !form.value.organization_id)

function onPositionCreated(item) {
  positions.value.push(item)
  form.value.position_id = item.id
}

function onClientCreated(item) {
  formClientOrganizations.value.push(item)
  if (!filterOrg.value || filterOrg.value === item.organization_id) clientOrganizations.value.push(item)
  form.value.client_organization_id = item.id
}

const defaultForm = () => ({
  full_name: '',
  organization_id: authStore.isAdmin ? null : authStore.organizationId,
  department_id: null,
  client_organization_id: null,
  position_id: null,
  personnel_number: '',
  hire_date: '',
  phone: '',
  is_active: true,
})

const form = ref(defaultForm())

const headers = computed(() => [
  { title: 'FIO', key: 'full_name' },
  ...(authStore.isAdmin ? [{ title: 'Tashkilot', key: 'organization.name' }] : []),
  { title: "O'quvchi tashkiloti", key: 'client_organization.name' },
  { title: "Bo'lim", key: 'department.name' },
  { title: 'Lavozim', key: 'position.name' },
  { title: 'Shaxsiy raqam', key: 'personnel_number' },
  { title: 'Telefon', key: 'phone' },
  { title: 'Holat', key: 'is_active', sortable: false },
  { title: 'Amallar', key: 'actions', sortable: false, align: 'end' },
])

const filteredEmployees = computed(() => {
  let list = employees.value
  if (filterOrg.value) list = list.filter(e => e.organization_id === filterOrg.value)
  if (filterDept.value) list = list.filter(e => e.department_id === filterDept.value)
  if (filterClient.value) list = list.filter(e => e.client_organization_id === filterClient.value)
  if (search.value) {
    const q = search.value.toLowerCase()
    list = list.filter(e => e.full_name?.toLowerCase().includes(q))
  }
  return list
})

function formatDate(d) {
  if (!d) return '-'
  const date = new Date(d)
  return `${String(date.getDate()).padStart(2,'0')}.${String(date.getMonth()+1).padStart(2,'0')}.${date.getFullYear()}`
}

// Tashkilotning bo'limlari va o'quvchi tashkilotlari (filtr va shakl ro'yxatlari uchun).
async function loadStructure(orgId) {
  const params = orgId ? { organization_id: orgId } : {}
  const [deptRes, clientRes] = await Promise.all([
    orgId ? api.get('/departments', { params }) : Promise.resolve({ data: [] }),
    api.get('/client-organizations', { params }),
  ])
  return { departments: deptRes.data.data || deptRes.data, clients: clientRes.data }
}

async function onOrgChange(val) {
  filterDept.value = null
  filterClient.value = null
  const s = await loadStructure(val)
  departments.value = s.departments
  clientOrganizations.value = s.clients
}

// Shakldagi ro'yxatlarni yuklaydi. Tanlangan qiymatlarga tegmaydi: tahrirlashda bo'lim va tashkilot saqlanib qolishi kerak.
async function loadFormStructure(orgId) {
  formDepartments.value = []
  formClientOrganizations.value = []
  if (!orgId) return
  const s = await loadStructure(orgId)
  formDepartments.value = s.departments
  formClientOrganizations.value = s.clients
}

function onFormOrgChange(orgId) {
  form.value.department_id = null
  form.value.client_organization_id = null
  loadFormStructure(orgId)
}

function openCreate() {
  editItem.value = null
  photoFile.value = null
  photoBusy.value = false
  form.value = defaultForm()
  formError.value = ''
  fieldErrors.value = {}
  loadFormStructure(authStore.isAdmin ? null : authStore.organizationId)
  dialog.value = true
}

function openEdit(item) {
  editItem.value = item
  photoFile.value = null
  photoBusy.value = false
  form.value = {
    full_name: item.full_name,
    organization_id: item.organization_id,
    department_id: item.department_id,
    client_organization_id: item.client_organization_id,
    position_id: item.position_id,
    personnel_number: item.personnel_number || '',
    hire_date: item.hire_date || '',
    phone: item.phone || '',
    is_active: item.is_active,
  }
  formError.value = ''
  fieldErrors.value = {}
  loadFormStructure(item.organization_id)
  dialog.value = true
}

function openDelete(item) {
  deleteItem.value = item
  confirmRef.value.open()
}

async function fetchAll() {
  loading.value = true
  try {
    const [empRes, orgRes, posRes] = await Promise.all([
      api.get('/employees'),
      authStore.isAdmin ? api.get('/organizations') : Promise.resolve(null),
      api.get('/positions'),
    ])
    employees.value = empRes.data.data || empRes.data
    if (orgRes) organizations.value = orgRes.data.data || orgRes.data
    positions.value = posRes.data.data || posRes.data
  } catch (e) {}
  // Operatorda tashkilot tanlovi yo'q: filtr ro'yxatlari darhol o'z tashkilotidan yuklanadi.
  if (!authStore.isAdmin || filterOrg.value) {
    try {
      const s = await loadStructure(authStore.isAdmin ? filterOrg.value : authStore.organizationId)
      departments.value = s.departments
      clientOrganizations.value = s.clients
    } catch (e) {}
  } else if (!clientOrganizations.value.length) {
    try { clientOrganizations.value = (await loadStructure(null)).clients } catch (e) {}
  }
  loading.value = false
}

async function save() {
  if (photoBusy.value || saving.value) return
  // Birinchi await'dan oldin olinadi: kutish paytida shakl boshqa xodimga o'tsa ham rasm adashmaydi.
  const file = photoFile.value
  const { valid } = await formRef.value.validate()
  if (!valid) return
  saving.value = true
  formError.value = ''
  fieldErrors.value = {}
  try {
    if (editItem.value) {
      await api.put(`/employees/${editItem.value.id}`, form.value, { silent: true })
    } else {
      const res = await api.post('/employees', form.value, { silent: true })
      if (file) await uploadPhoto(res.data.id, file)
    }
    dialog.value = false
    await fetchAll()
  } catch (e) {
    const errors = e.response?.data?.errors
    if (errors) fieldErrors.value = errors
    formError.value = errors ? Object.values(errors).flat()[0] : (e.response?.data?.message || "Saqlab bo'lmadi. Qayta urinib ko'ring.")
  }
  saving.value = false
}

// Rasm yuklanmasa ham xodim saqlangan bo'ladi — faqat xato ko'rsatiladi.
async function uploadPhoto(employeeId, file) {
  const data = new FormData()
  data.append('photo', file)
  try {
    const res = await api.post(`/employees/${employeeId}/photo`, data, {
      headers: { 'Content-Type': 'multipart/form-data' },
      silent: true,
    })
    if (res.data.warning) notify(res.data.warning)
  } catch (e) {
    notify(`Xodim saqlandi, lekin rasm yuklanmadi: ${errorMessage(e)}`)
  }
}

// Mavjud xodim rasmi darhol saqlanadi: ro'yxatdagi yozuv ham yangilanadi.
function onPhotoChanged(employee) {
  const row = employees.value.find(e => e.id === employee.id)
  if (row) row.photo_path = employee.photo_path
}

async function deleteEmployee() {
  try {
    await api.delete(`/employees/${deleteItem.value.id}`)
    await fetchAll()
  } catch (e) {}
}

onMounted(fetchAll)
</script>
