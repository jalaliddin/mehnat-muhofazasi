import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
  { path: '/imtihon', component: () => import('../views/public/ExamAccessView.vue') },
  { path: '/test/:token', component: () => import('../views/public/TestSessionView.vue') },
  { path: '/sertifikat/:code', component: () => import('../views/public/CertificateVerifyView.vue') },
  {
    path: '/',
    component: () => import('../components/layout/AppLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', component: () => import('../views/DashboardView.vue'), meta: { title: 'Dashboard' } },
      { path: 'organizations', component: () => import('../views/organizations/OrganizationsView.vue'), meta: { title: 'Tashkilotlar' } },
      { path: 'employees', component: () => import('../views/employees/EmployeesView.vue'), meta: { title: 'Xodimlar' } },
      { path: 'employees/:id', component: () => import('../views/employees/EmployeeDetailView.vue'), meta: { title: "Xodim ma'lumotlari" } },
      { path: 'departments', component: () => import('../views/employees/DepartmentsView.vue'), meta: { title: "Bo'limlar" } },
      { path: 'client-organizations', component: () => import('../views/employees/ClientOrganizationsView.vue'), meta: { title: 'Tashkilotlar' } },
      { path: 'positions', component: () => import('../views/employees/PositionsView.vue'), meta: { title: 'Lavozimlar' } },
      { path: 'exams/periodic', component: () => import('../views/exams/PeriodicExamsView.vue'), meta: { title: 'Davriy Imtihonlar' } },
      { path: 'exams/periodic/:id', component: () => import('../views/exams/ExamDetailView.vue'), meta: { title: 'Imtihon tafsilotlari' } },
      { path: 'exams/types', component: () => import('../views/exams/ExamTypesView.vue'), meta: { title: 'Imtihon Turlari' } },
      { path: 'exams/question-banks', component: () => import('../views/exams/QuestionBanksView.vue'), meta: { title: 'Savollar bazalari' } },
      { path: 'exams/question-banks/:id', component: () => import('../views/exams/QuestionsView.vue'), meta: { title: 'Baza savollari' } },
      { path: 'exams/questions', redirect: '/exams/question-banks' },
      { path: 'exams/types/:id/questions', redirect: '/exams/question-banks' },
      { path: 'exams/retakes', component: () => import('../views/exams/RetakesView.vue'), meta: { title: 'Qayta Topshirish' } },
      { path: 'certificates', component: () => import('../views/certificates/CertificatesView.vue'), meta: { title: 'Sertifikatlar' } },
      { path: 'monitoring', component: () => import('../views/monitoring/MonitoringView.vue'), meta: { title: 'Monitoring' } },
      { path: 'orders', component: () => import('../views/orders/OrdersView.vue'), meta: { title: 'Buyruqlar' } },
      { path: 'notifications', component: () => import('../views/notifications/NotificationsView.vue'), meta: { title: 'Bildirishnomalar' } },
      { path: 'reports', component: () => import('../views/reports/ReportsView.vue'), meta: { title: 'Hisobotlar' } },
      { path: 'settings/users', component: () => import('../views/settings/UsersView.vue'), meta: { title: 'Foydalanuvchilar', adminOnly: true } },
      { path: 'settings/certificate', component: () => import('../views/settings/CertificateSettingsView.vue'), meta: { title: 'Sertifikat sozlamalari' } },
      { path: 'settings/leads', component: () => import('../views/settings/LeadsView.vue'), meta: { title: 'Arizalar', adminOnly: true } },
    ]
  },
  { path: '/:pathMatch(.*)*', redirect: '/' }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to) => {
  const authStore = useAuthStore()
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return '/login'
  }
  if (to.meta.guest && authStore.isAuthenticated) {
    return authStore.isAuditor ? '/monitoring' : '/'
  }
  // Auditor uchun ichki bo'limlardan faqat Monitoring ochiq.
  if (to.meta.requiresAuth && authStore.isAuditor && to.path !== '/monitoring') {
    return '/monitoring'
  }
  // Foydalanuvchilar va arizalar faqat admin uchun.
  if (to.meta.adminOnly && !authStore.isAdmin) {
    return '/dashboard'
  }
})

export default router
