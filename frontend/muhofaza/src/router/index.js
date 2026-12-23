import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
  { path: '/test/:token', component: () => import('../views/public/TestSessionView.vue') },
  { path: '/sertifikat/:code', component: () => import('../views/public/CertificateVerifyView.vue') },
  {
    path: '/',
    component: () => import('../components/layout/AppLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', component: () => import('../views/DashboardView.vue') },
      { path: 'organizations', component: () => import('../views/organizations/OrganizationsView.vue') },
      { path: 'employees', component: () => import('../views/employees/EmployeesView.vue') },
      { path: 'employees/:id', component: () => import('../views/employees/EmployeeDetailView.vue') },
      { path: 'departments', component: () => import('../views/employees/DepartmentsView.vue') },
      { path: 'client-organizations', component: () => import('../views/employees/ClientOrganizationsView.vue') },
      { path: 'positions', component: () => import('../views/employees/PositionsView.vue') },
      { path: 'exams/periodic', component: () => import('../views/exams/PeriodicExamsView.vue') },
      { path: 'exams/periodic/:id', component: () => import('../views/exams/ExamDetailView.vue') },
      { path: 'exams/types', component: () => import('../views/exams/ExamTypesView.vue') },
      { path: 'exams/question-banks', component: () => import('../views/exams/QuestionBanksView.vue') },
      { path: 'exams/question-banks/:id', component: () => import('../views/exams/QuestionsView.vue') },
      { path: 'exams/questions', redirect: '/exams/question-banks' },
      { path: 'exams/types/:id/questions', redirect: '/exams/question-banks' },
      { path: 'exams/retakes', component: () => import('../views/exams/RetakesView.vue') },
      { path: 'certificates', component: () => import('../views/certificates/CertificatesView.vue') },
      { path: 'monitoring', component: () => import('../views/monitoring/MonitoringView.vue') },
      { path: 'orders', component: () => import('../views/orders/OrdersView.vue') },
      { path: 'notifications', component: () => import('../views/notifications/NotificationsView.vue') },
      { path: 'reports', component: () => import('../views/reports/ReportsView.vue') },
      { path: 'settings/users', component: () => import('../views/settings/UsersView.vue') },
      { path: 'settings/certificate', component: () => import('../views/settings/CertificateSettingsView.vue') },
      { path: 'settings/leads', component: () => import('../views/settings/LeadsView.vue') },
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
})

export default router
