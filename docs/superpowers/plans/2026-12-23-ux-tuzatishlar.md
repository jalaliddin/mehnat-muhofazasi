# UX tuzatishlari — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tekshiruvda topilgan kamchiliklarni tuzatish: xavfsiz o'chirish, ko'rinadigan o'zbekcha xatolar, o'zbekcha matnlar, telefon uchun menyu, rejalashtirilgan bildirishnomalar va mayda xatolar.

**Architecture:** Backend: o'chirish qoidalari (FK `nullOnDelete` + controller cheklovlari, ro'yxatlarda `withCount`), `lang/uz/validation.php`, `routes/console.php` jadvali va compose `scheduler` xizmati. Frontend: axios interceptor + umumiy snackbar (`silent` bilan chiqarish), Vuetify o'zbekcha matnlari, `useDisplay` bilan javob beruvchi drawer, router `meta.title`/`meta.adminOnly`.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, Vue 3 + Vuetify 3 + Pinia, Docker Compose.

**Spec:** `docs/superpowers/specs/2026-12-23-ux-tuzatishlar-design.md`

## Global Constraints

- Branch `feature/ux-tuzatishlar`. Backend testlari: `cd backend/muhofaza && /tmp/claude-1000/s/015816331087/scratchpad/devenv/php.sh php artisan test --colors=never`; frontend: `npm run build` → `✓ built`.
- Xabarlar aynan: lavozim — "Bu lavozimda {N} ta xodim bor. Avval ularni boshqa lavozimga o'tkazing."; tur — "Bu turda {N} ta davriy imtihon bor. Avval ularni o'chiring."
- Snackbar xabarlari: 403 — server `message` yoki "Bu amal uchun ruxsat yo'q"; 404 — "Ma'lumot topilmadi"; 422 — birinchi validatsiya xabari yoki `message`; 5xx — "Serverda xatolik yuz berdi. Keyinroq qayta urinib ko'ring."; tarmoq — "Server bilan aloqa yo'q. Internetni tekshiring."
- Telefon chegarasi: 960px (`smAndDown`).
- Rejalashtirish: `exams:check-notifications` → `dailyAt('08:00')`, `timezone('Asia/Tashkent')`.
- Bazada lavozim/tur uchun `restrict` FK ishlatilmaydi (tashkilotni o'chirishni buzadi).

## Review Focus

1. Tashkilot o'chirilganda (xodimlari bo'lim va lavozimga ega) — o'chirish hali ham ishlaydi (kaskadlar va yangi `nullOnDelete` birga).
2. Xatoni o'zi ko'rsatadigan joylarda xabar ikki marta chiqmaydi (login, raqam oynasi, test sahifasi, QR sahifa va h.k.).
3. Fon so'rovlari (bildirishnomalar soni, monitoring yangilanishi, javob avtosaqlash) xatolari snackbar bilan bezovta qilmaydi.
4. Telefonda drawer band tanlanganda yopiladi; katta ekranda rail hozirgidek ishlaydi.
5. `scheduler` konteyneri migratsiya va config cache'ni qayta ishga tushirmaydi (entrypoint chetlab o'tiladi).

---

### Task 1: Backend — o'chirish qoidalari va sonlar

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_000004_employee_department_null_on_delete.php`
- Modify: `app/Http/Controllers/Api/{Department,Position,ExamType,PeriodicExam,Organization}Controller.php`, `app/Models/PeriodicExam.php` (`certificates()` hasMany)
- Test: `backend/muhofaza/tests/Feature/Deletion/DeletionRulesTest.php`

**Interfaces:**
- Produces: `GET /departments` va `GET /positions` — har birida `employees_count`; `GET /periodic-exams` — `results_count`, `certificates_count`; `GET /organizations` — `employees_count`, `periodic_exams_count`. `DELETE /positions/{id}` va `DELETE /exam-types/{id}` ishlatilayotgan bo'lsa 422 `{message}`.

- [ ] **Step 1: Failing testlar** — `test_deleting_department_keeps_employees` (bo'lim o'chadi, xodim qoladi, `department_id` null); `test_position_in_use_cannot_be_deleted` (422, `message` = "Bu lavozimda 1 ta xodim bor. Avval ularni boshqa lavozimga o'tkazing.", lavozim qoladi) va bo'sh lavozim o'chadi; `test_exam_type_in_use_cannot_be_deleted` (422 "Bu turda 1 ta davriy imtihon bor. Avval ularni o'chiring.") va ishlatilmagan tur o'chadi; `test_lists_include_counts` (yuqoridagi `*_count` maydonlari); `test_deleting_organization_with_staff_still_works` (bo'lim + lavozim + xodim + natija bor tashkilot o'chadi, hammasi ketadi).
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Migratsiya: `employees.department_id` FK'ni `nullOnDelete` bilan qayta yaratish (`down` — `cascadeOnDelete`). Controller'lar: cheklovlar va `withCount`.
- [ ] **Step 4:** Run → PASS; to'liq suite yashil.
- [ ] **Step 5: Commit** — `feat(delete): bo'lim o'chsa xodimlar qoladi, ishlatilayotgan lavozim va tur o'chmaydi`.

### Task 2: Backend — o'zbekcha validatsiya xabarlari

**Files:**
- Create: `backend/muhofaza/lang/uz/validation.php` (Laravel standart qoidalari + `attributes`: loyihadagi maydon nomlari — `username` "foydalanuvchi nomi", `password` "parol", `name` "nomi", `full_name` "to'liq ism", `position_id` "lavozim", `department_id` "bo'lim", `organization_id` "tashkilot", `code` "kod", `exam_date` "imtihon sanasi", `exam_type_id` "imtihon turi", `title` "sarlavha", `phone` "telefon", `email` "email", `score` "ball" va h.k.)
- Modify: `config/app.php` (`locale` standarti `uz`), `.env.example`, `.env` (`APP_LOCALE=uz`)
- Test: `backend/muhofaza/tests/Feature/Localization/UzbekValidationTest.php`

- [ ] **Step 1: Failing test** — `POST /api/auth/login {}` → `errors.username.0` = "Foydalanuvchi nomi maydoni to'ldirilishi shart."; operator `POST /api/employees {full_name: 'X'}` → `errors.position_id.0` = "Lavozim maydoni to'ldirilishi shart."; `max` qoidasi: `name` 300 belgi → "Nomi 255 belgidan oshmasligi kerak.".
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS, suite yashil.
- [ ] **Step 5: Commit** — `feat(i18n): server xabarlari o'zbekcha`.

### Task 3: Backend — bildirishnomalarni rejalashtirish

**Files:**
- Modify: `backend/muhofaza/routes/console.php`, `docker-compose.yml` (`scheduler` xizmati: `app` bilan bir xil `build`, `env_file`, `environment`, `volumes`; `entrypoint: ["php", "artisan"]`, `command: ["schedule:work"]`; `depends_on: app`; `restart: unless-stopped`)
- Test: `backend/muhofaza/tests/Feature/Notifications/ScheduleTest.php`

- [ ] **Step 1: Failing test** — `app(Schedule::class)->events()` ichida buyrug'i `exams:check-notifications` bo'lgan hodisa bor, `expression` = `0 8 * * *`, `timezone` = `Asia/Tashkent`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; `docker compose config` xatosiz.
- [ ] **Step 5: Commit** — `feat(notifications): har kuni 08:00 da tekshirish, scheduler xizmati`.

### Task 4: Frontend — umumiy xato xabari va Vuetify o'zbekcha matnlari

**Files:**
- Create: `frontend/muhofaza/src/services/notify.js` (`notify(text, color)` + reaktiv holat), `src/components/common/GlobalSnackbar.vue`, `src/services/errorMessage.js` (`errorMessage(error): string|null` — Global Constraints jadvali bo'yicha; `null` = ko'rsatmaslik), `src/services/errorMessage.test.js` (node --test), `src/locales/vuetify-uz.js`
- Modify: `src/services/api.js` (interceptor: `config.silent` bo'lmasa va (`method !== 'get'` yoki status ≥ 500 yoki tarmoq xatosi) va status ≠ 401 → `notify(errorMessage(e), 'error')`), `src/App.vue` (`<GlobalSnackbar />`), `src/plugins/vuetify.js` (`locale: { locale: 'uz', fallback: 'en', messages: { uz, en } }`), xatoni o'zi ko'rsatadigan chaqiriqlar va fon so'rovlari (`silent: true`): `stores/auth.js` (login, logout, me), `stores/notification.js` (unread-count), monitoring polling (`MonitoringView`, `SessionDetailDrawer`), `views/public/*`, va catch'da `e.response` xabarini ko'rsatadigan har bir chaqiriq (ro'yxat: BulkPrintDialog, CertificateNumberDialog, TestCompositionDialog, CertificatesView, ClientOrganizationsView, EmployeeDetailView, EmployeesView, ExamDetailView, ExamTypesView, QuestionBanksView, QuestionsView, OrganizationsView, CertificateSettingsView, LeadsView).

- [ ] **Step 1: Failing test** — `errorMessage.test.js`: 422 `{errors:{name:['A']}}` → 'A'; 422 faqat `message` → message; 403 xabarsiz → "Bu amal uchun ruxsat yo'q"; 404 → "Ma'lumot topilmadi"; 500 → server xatosi matni; javobsiz → tarmoq matni; 401 → `null`.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; build.
- [ ] **Step 5:** Brauzer: Bo'limlar sahifasida xato (masalan, server rad etadigan so'rov) snackbar chiqaradi; login noto'g'ri parol — xabar bir marta; jadvalda "Ma'lumot yo'q"/"Sahifada" o'zbekcha.
- [ ] **Step 6: Commit** — `feat(ui): xatolar uchun umumiy xabar, Vuetify o'zbekcha`.

### Task 5: Frontend — telefon menyusi, sarlavhalar, admin sahifalari, sana

**Files:**
- Create: `frontend/muhofaza/src/stores/ui.js` (`drawerOpen`)
- Modify: `components/layout/AppSidebar.vue` (`useDisplay().smAndDown` → `temporary`/`permanent`, rail faqat katta ekranda, route o'zgarganda mobil drawer yopiladi), `components/layout/AppHeader.vue` (mobilda `v-app-bar-nav-icon`; sarlavha `route.meta.title`, `/client-organizations` admin varianti saqlanadi), `router/index.js` (har bir ichki route'ga `meta.title`; `settings/users`, `settings/leads` → `meta.adminOnly`, guard → `/dashboard`), `views/exams/PeriodicExamsView.vue` (`exam_date: item.exam_date?.slice(0, 10) || ''`)

- [ ] **Step 1: Failing brauzer tekshiruvi** — 390px: drawer yopiq, ☰ ochadi, band bosilganda yopiladi; 1400px: drawer doim ochiq; 7 sahifa sarlavhasi (Savollar bazalari, Sertifikatlar, Hisobotlar, Sertifikat sozlamalari, Arizalar, imtihon va xodim sahifalari); operator `/settings/users` → `/dashboard`; tahrirlashda "Imtihon sanasi" to'ldirilgan.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; build.
- [ ] **Step 5: Commit** — `feat(ui): telefon menyusi, sahifa sarlavhalari, admin sahifalari, sana`.

### Task 6: Frontend — o'chirish tasdiqlari, README, yakuniy brauzer tekshiruvi

**Files:**
- Modify: `views/employees/DepartmentsView.vue` (tasdiq: "«X» bo'limi o'chiriladi. Undagi N ta xodim qoladi, bo'lim maydoni bo'shaydi." — N>0 bo'lsa ikkinchi gap), `views/employees/PositionsView.vue` (N>0 bo'lsa tasdiq: "Bu lavozimda N ta xodim bor, uni o'chirib bo'lmaydi." va o'chirish tugmasi faol emas), `views/exams/PeriodicExamsView.vue` (natija/sertifikat soni bilan), `views/organizations/OrganizationsView.vue` (xodim/imtihon soni bilan), `README.md` ("UX va xatolar", deploy: `scheduler` xizmati)

- [ ] **Step 1:** Implement; build.
- [ ] **Step 2:** Brauzer: bo'lim o'chirilganda xodim qoladi; ishlatilayotgan lavozim o'chmaydi va xabar chiqadi; davriy imtihon/tashkilot tasdig'ida sonlar; butun sahifalar bo'ylab konsolda xato yo'q (admin, operator, 1400 va 390px). Vaqtinchalik ma'lumot tozalanadi.
- [ ] **Step 3: Commit** — `feat(ui): o'chirish tasdiqlarida sonlar, README`.
