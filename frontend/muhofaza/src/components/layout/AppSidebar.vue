<template>
  <v-navigation-drawer
    v-model="drawerModel"
    :rail="rail"
    :permanent="!mobile"
    :temporary="mobile"
    :style="{ background: '#0D1B2A' }"
    width="260"
  >
    <!-- Logo -->
    <div class="d-flex align-center px-4 py-4" style="border-bottom: 1px solid rgba(255,255,255,0.1); min-height: 64px">
      <v-icon icon="mdi-shield-check" color="white" size="28" class="mr-3 flex-shrink-0" />
      <div v-if="!rail" class="flex-grow-1 overflow-hidden">
        <div class="text-body-1 font-weight-bold text-white text-truncate">Mehnat Muhofazasi</div>
        <div class="text-caption" style="color: rgba(255,255,255,0.5)">Sanoat xavfsizligi</div>
      </div>
      <v-btn
        v-if="!mobile"
        variant="text"
        :icon="rail ? 'mdi-chevron-right' : 'mdi-chevron-left'"
        color="white"
        size="small"
        @click="railPreferred = !railPreferred"
        class="flex-shrink-0"
      />
    </div>

    <!-- Menu -->
    <div v-if="authStore.isAuditor" class="pa-2 mt-1">
      <NavItem icon="mdi-monitor-eye" label="Monitoring" path="/monitoring" :rail="rail" />
    </div>

    <div v-else-if="authStore.isRegistrar" class="pa-2 mt-1">
      <NavItem icon="mdi-account-multiple" label="Xodimlar Ro'yxati" path="/employees" :rail="rail" />
    </div>

    <div v-else class="pa-2 mt-1">

      <!-- Dashboard -->
      <NavItem icon="mdi-view-dashboard" label="Dashboard" path="/dashboard" :rail="rail" />

      <div class="my-1" style="border-bottom: 1px solid rgba(255,255,255,0.08)" />

      <!-- Tashkilotlar (admin only) -->
      <NavItem v-if="authStore.isAdmin" icon="mdi-domain" label="Tashkilotlar" path="/organizations" :rail="rail" />

      <!-- XODIMLAR guruh -->
      <NavGroup label="XODIMLAR" icon="mdi-account-multiple" :rail="rail" :open="groupOpen.employees" @toggle="groupOpen.employees = !groupOpen.employees">
        <NavItem icon="mdi-account-multiple" label="Xodimlar Ro'yxati" path="/employees" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-office-building" label="Bo'limlar" path="/departments" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-handshake" :label="authStore.isAdmin ? 'O\'quvchi tashkilotlari' : 'Tashkilotlar'" path="/client-organizations" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-briefcase" label="Lavozimlar" path="/positions" :rail="rail" :indent="!rail" />
      </NavGroup>

      <!-- IMTIHONLAR guruh -->
      <NavGroup label="IMTIHONLAR" icon="mdi-clipboard-check" :rail="rail" :open="groupOpen.exams" @toggle="groupOpen.exams = !groupOpen.exams">
        <NavItem icon="mdi-calendar-check" label="Davriy Imtihonlar" path="/exams/periodic" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-shape" label="Imtihon Turlari" path="/exams/types" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-database-outline" label="Savollar bazalari" path="/exams/question-banks" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-refresh" label="Qayta Topshirish" path="/exams/retakes" :rail="rail" :indent="!rail" :badge="retakesCount" />
        <NavItem icon="mdi-certificate" label="Sertifikat va guvohnomalar" path="/certificates" :rail="rail" :indent="!rail" />
        <NavItem icon="mdi-monitor-eye" label="Monitoring" path="/monitoring" :rail="rail" :indent="!rail" />
      </NavGroup>

      <div class="my-1" style="border-bottom: 1px solid rgba(255,255,255,0.08)" />

      <!-- Buyruqlar -->
      <NavItem icon="mdi-file-document" label="Buyruqlar" path="/orders" :rail="rail" />

      <!-- Bildirishnomalar -->
      <NavItem icon="mdi-bell" label="Bildirishnomalar" path="/notifications" :rail="rail" :badge="notifStore.unreadCount" />

      <!-- Hisobotlar -->
      <NavItem icon="mdi-chart-bar" label="Hisobotlar" path="/reports" :rail="rail" />

      <!-- Sozlamalar: foydalanuvchilar — admin va operator; sertifikat sozlamalari — har tashkilot o'zinikini -->
      <div class="my-1" style="border-bottom: 1px solid rgba(255,255,255,0.08)" />
      <NavItem v-if="authStore.isAdmin" icon="mdi-inbox-arrow-down" label="Arizalar" path="/settings/leads" :rail="rail" :badge="leadsCount" />
      <NavItem v-if="authStore.isAdmin || authStore.isOperator" icon="mdi-account-cog" label="Foydalanuvchilar" path="/settings/users" :rail="rail" />
      <NavItem icon="mdi-certificate-outline" label="Sertifikat sozlamalari" path="/settings/certificate" :rail="rail" />
    </div>

    <!-- User info -->
    <template #append>
      <div style="border-top: 1px solid rgba(255,255,255,0.1)" class="pa-3">
        <div class="d-flex align-center">
          <v-avatar color="#1565C0" size="36" class="flex-shrink-0">
            <span class="text-body-2 font-weight-bold text-white">
              {{ authStore.user?.name?.charAt(0)?.toUpperCase() }}
            </span>
          </v-avatar>
          <div v-if="!rail" class="ml-3 flex-grow-1 overflow-hidden">
            <div class="text-body-2 font-weight-medium text-white text-truncate">{{ authStore.user?.name }}</div>
            <div class="text-caption" style="color: rgba(255,255,255,0.5)">
              {{ ROLE_LABELS[authStore.user?.role] || 'Operator' }}
            </div>
          </div>
          <v-btn
            icon="mdi-logout"
            variant="text"
            color="rgba(255,255,255,0.5)"
            size="small"
            @click="handleLogout"
            class="flex-shrink-0"
            :class="rail ? 'ml-0' : 'ml-1'"
            title="Chiqish"
          />
        </div>
      </div>
    </template>
  </v-navigation-drawer>
</template>

<script setup>
import { ref, reactive, watch, onMounted, onBeforeUnmount, defineComponent, h, computed } from 'vue'
import { useAuthStore } from '../../stores/auth'
import { useNotificationStore } from '../../stores/notification'
import { useRouter, useRoute } from 'vue-router'
import { useDisplay } from 'vuetify'
import api from '../../services/api'
import { useUiStore } from '../../stores/ui'
import { ROLE_LABELS } from '../../router/access'

const authStore = useAuthStore()
const notifStore = useNotificationStore()
const router = useRouter()
const route = useRoute()
const ui = useUiStore()
// 960px dan kichik ekranda menyu yashirin, header'dagi tugma bilan ochiladi.
const { smAndDown: mobile } = useDisplay()
const railPreferred = ref(false)
const rail = computed(() => railPreferred.value && !mobile.value)
const drawerModel = computed({
  get: () => (mobile.value ? ui.drawerOpen : true),
  set: (value) => { if (mobile.value) ui.drawerOpen = value },
})
const retakesCount = ref(0)
const leadsCount = ref(0)

const groupOpen = reactive({
  employees: true,
  exams: true,
})

// Auto-expand group when navigating directly to a child route
watch(() => route.path, (path) => {
  if (['/employees', '/departments', '/client-organizations', '/positions'].some(p => path.startsWith(p))) {
    groupOpen.employees = true
  }
  if (path.startsWith('/exams')) {
    groupOpen.exams = true
  }
}, { immediate: true })

// Telefonda band tanlangach menyu yopiladi.
watch(() => route.fullPath, () => {
  if (mobile.value) ui.drawerOpen = false
})

async function fetchLeadsCount() {
  try {
    leadsCount.value = (await api.get('/leads', { params: { status: 'new', per_page: 1 } })).data.new_count
  } catch (e) {}
}

function onLeadsChanged(e) {
  leadsCount.value = e.detail
}

async function fetchRetakesCount() {
  try {
    const res = await api.get('/retakes')
    retakesCount.value = (res.data.data || res.data).length
  } catch (e) {}
}

async function handleLogout() {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  notifStore.startPolling()
  if (!authStore.isAuditor && !authStore.isRegistrar) fetchRetakesCount()
  if (authStore.isAdmin) fetchLeadsCount()
  window.addEventListener('leads-changed', onLeadsChanged)
})

onBeforeUnmount(() => window.removeEventListener('leads-changed', onLeadsChanged))

// ── NavItem ──────────────────────────────────────────────
const NavItem = defineComponent({
  name: 'NavItem',
  props: {
    icon: String,
    label: String,
    path: String,
    rail: Boolean,
    indent: { type: Boolean, default: false },
    badge: { type: Number, default: 0 },
  },
  setup(props) {
    const route = useRoute()
    const router = useRouter()
    const isActive = computed(() => {
      if (props.path === '/dashboard') return route.path === '/dashboard'
      return route.path.startsWith(props.path)
    })
    function navigate() {
      // Telefonda joriy sahifa bandi bosilganda ham menyu yopiladi.
      if (mobile.value) ui.drawerOpen = false
      if (route.path !== props.path) router.push(props.path)
    }
    return () => h('div', {
      style: {
        borderRadius: '8px',
        background: isActive.value ? '#1565C0' : 'transparent',
        cursor: 'pointer',
        transition: 'background 0.15s',
        minHeight: '38px',
        display: 'flex',
        alignItems: 'center',
        padding: props.indent ? '0 12px 0 28px' : '0 12px',
        marginBottom: '2px',
      },
      onClick: navigate,
      onMouseenter: (e) => { if (!isActive.value) e.currentTarget.style.background = 'rgba(255,255,255,0.08)' },
      onMouseleave: (e) => { if (!isActive.value) e.currentTarget.style.background = 'transparent' },
    }, [
      h('v-icon', {
        icon: props.icon,
        size: 18,
        color: isActive.value ? 'white' : 'rgba(255,255,255,0.6)',
        style: { flexShrink: 0, marginRight: props.rail ? '0' : '10px' },
      }),
      !props.rail && h('span', {
        style: {
          color: isActive.value ? 'white' : 'rgba(255,255,255,0.7)',
          fontSize: '13.5px',
          fontWeight: isActive.value ? '600' : '400',
          flexGrow: 1,
          whiteSpace: 'nowrap',
          overflow: 'hidden',
          textOverflow: 'ellipsis',
        }
      }, props.label),
      !props.rail && props.badge > 0 && h('span', {
        style: {
          background: '#D32F2F',
          color: 'white',
          borderRadius: '10px',
          padding: '1px 7px',
          fontSize: '11px',
          fontWeight: '700',
          minWidth: '20px',
          textAlign: 'center',
          marginLeft: '4px',
        }
      }, String(props.badge)),
    ])
  }
})

// ── NavGroup ─────────────────────────────────────────────
const NavGroup = defineComponent({
  name: 'NavGroup',
  props: {
    label: String,
    icon: String,
    rail: Boolean,
    open: Boolean,
  },
  emits: ['toggle'],
  setup(props, { slots, emit }) {
    return () => {
      const header = h('div', {
        style: {
          display: 'flex',
          alignItems: 'center',
          padding: props.rail ? '0 12px' : '0 12px',
          minHeight: '32px',
          marginBottom: '2px',
          cursor: 'pointer',
          borderRadius: '6px',
        },
        onClick: () => emit('toggle'),
        onMouseenter: (e) => { e.currentTarget.style.background = 'rgba(255,255,255,0.05)' },
        onMouseleave: (e) => { e.currentTarget.style.background = 'transparent' },
      }, props.rail
        ? [h('v-icon', { icon: props.icon, size: 18, color: 'rgba(255,255,255,0.4)' })]
        : [
            h('span', {
              style: {
                color: 'rgba(255,255,255,0.35)',
                fontSize: '11px',
                fontWeight: '700',
                letterSpacing: '0.08em',
                flexGrow: 1,
              }
            }, props.label),
            h('v-icon', {
              icon: props.open ? 'mdi-chevron-down' : 'mdi-chevron-right',
              size: 16,
              color: 'rgba(255,255,255,0.3)',
            }),
          ]
      )

      const children = (!props.rail && props.open)
        ? h('div', { style: { overflow: 'hidden' } }, slots.default?.())
        : props.rail
          ? h('div', {}, slots.default?.())
          : null

      return h('div', [header, children])
    }
  }
})
</script>
