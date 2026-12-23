# O'quvchi tashkilotlari — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** "Markaziy/Filial" turini olib tashlash; har tashkilotga o'z "o'quvchi tashkilotlari" ro'yxati va o'quvchida ixtiyoriy "O'quvchi tashkiloti" maydoni (bo'lim ixtiyoriy bo'ladi).

**Architecture:** Yangi `client_organizations` jadvali (`organization_id` bo'yicha `OrgScope` bilan ajratilgan) va `employees.client_organization_id` (nullable, `nullOnDelete`). API `/client-organizations` (admin + operator, auditor yopiq). Frontend: yangi sahifa, xodim shakli/ro'yxati, davriy imtihonda tashkilot bo'yicha tanlash, natija/sertifikat/hisobot ustunlari.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, Vue 3 + Vuetify 3.

**Spec:** `docs/superpowers/specs/2026-12-23-oquvchi-tashkilotlari-design.md`

## Global Constraints

- Branch `feature/oquvchi-tashkilotlari`. Backend testlari: `cd backend/muhofaza && /tmp/claude-1000/s/015816331087/scratchpad/devenv/php.sh php artisan test --colors=never`; frontend: `npm run build` → `✓ built`.
- Nomlar (aynan): maydon/ustun "O'quvchi tashkiloti"; sidebar — operatorga "Tashkilotlar", adminga "O'quvchi tashkilotlari"; davriy imtihon tanlovi "Tashkilotlar".
- Xato xabarlari o'zbekcha: takroriy nom — "Bu nomdagi tashkilot allaqachon bor"; boshqa tashkilotniki — "O'quvchi tashkiloti xodim tashkilotiga tegishli emas".
- Ruxsat: `OrgScope` (admin — hammasi, `organization_id` bilan; operator — o'ziniki; tashkilotsiz operator — hech narsa); auditor — `deny.auditor` guruhi.

## Review Focus

1. Operator o'quvchiga boshqa tashkilotning o'quvchi tashkilotini biriktirsa — rad etiladi (yaratish va tahrirlashda).
2. O'quvchilari bor o'quvchi tashkiloti o'chirilsa — o'quvchilar qoladi, maydon `null`.
3. Bo'limsiz o'quvchi: xodimlar ro'yxati, xodim sahifasi, hisobot va tashkilot xodimlari ro'yxati yiqilmaydi.
4. Bir tashkilot ichida takroriy nom — 422; boshqa tashkilotda shu nom — ruxsat.
5. Tur ustuni olib tashlangandan keyin tashkilot yaratish/tahrirlash `type` siz ishlaydi; eski mijoz `type` yuborsa — e'tiborsiz qoldiriladi.

---

### Task 1: Backend — tur olib tashlanadi, o'quvchi tashkilotlari API

**Files:**
- Create: `database/migrations/2026_12_23_000001_drop_organization_type.php`, `database/migrations/2026_12_23_000002_create_client_organizations.php`, `app/Models/ClientOrganization.php`, `app/Http/Controllers/Api/ClientOrganizationController.php`, `tests/Feature/ClientOrganizations/ClientOrganizationApiTest.php`
- Modify: `app/Models/Organization.php` (`type` fillable'dan chiqadi, `clientOrganizations()`), `app/Http/Controllers/Api/OrganizationController.php` (`type` validatsiyasi olib tashlanadi), `routes/api.php`, `database/seeders/DatabaseSeeder.php`, test fixture'lardagi `'type' => 'branch'`

**Interfaces:**
- Produces: `client_organizations(id, organization_id FK cascade, name varchar255, inn varchar20 null, phone varchar30 null, timestamps, unique(organization_id,name))`; `ClientOrganization` (`organization()`, `employees()`); `GET /client-organizations?organization_id=` → massiv, har birida `employees_count`; `POST`, `PUT /{id}`, `DELETE /{id}`.

- [ ] **Step 1: Failing tests:** operator o'z ro'yxatini yaratadi/ko'radi/tahrirlaydi/o'chiradi; boshqa tashkilotnikini ko'rmaydi (index) va o'zgartira olmaydi (403); admin `organization_id` bilan yaratadi, siz — 422 "Tashkilotni tanlang"; takroriy nom bir tashkilotda 422 (xabar aynan), boshqa tashkilotda 201; auditor 403; tashkilot `type` siz yaratiladi va `type` javobda yo'q.
- [ ] **Step 2:** FAIL → **Step 3:** migratsiyalar, model, controller, route, fixture'lar → **Step 4:** PASS (butun suite).
- [ ] **Step 5: Commit** — `feat(client-orgs): o'quvchi tashkilotlari API, tashkilot turi olib tashlandi`.

### Task 2: Backend — o'quvchida "O'quvchi tashkiloti", bo'lim ixtiyoriy

**Files:**
- Create: `database/migrations/2026_12_23_000003_add_client_organization_to_employees.php`, `tests/Feature/ClientOrganizations/EmployeeClientOrganizationTest.php`
- Modify: `app/Models/Employee.php`, `app/Http/Controllers/Api/EmployeeController.php`, `app/Http/Controllers/Api/ExamResultController.php`, `app/Http/Controllers/Api/CertificateController.php`, `app/Http/Controllers/Api/ReportController.php`

**Interfaces:**
- Consumes: Task 1 `ClientOrganization`.
- Produces: `employees.client_organization_id` (nullable, FK `nullOnDelete`), `employees.department_id` nullable; `Employee::clientOrganization()`; xodim, natija, sertifikat va hisobot javoblarida `employee.client_organization` (`{id,name}`); `GET /employees?client_organization_id=`.

- [ ] **Step 1: Failing tests:** o'quvchi bo'limsiz va o'quvchi tashkiloti bilan yaratiladi; boshqa tashkilotning o'quvchi tashkiloti — rad (yaratish va tahrirlash); `client_organization_id` filtri; o'quvchi tashkiloti o'chirilsa xodim qoladi, maydon `null`; natijalar va sertifikatlar ro'yxatida `employee.client_organization.name`; bo'limsiz xodim hisobot va xodim sahifasida 200.
- [ ] **Step 2:** FAIL → **Step 3:** amalga oshirish → **Step 4:** PASS (butun suite).
- [ ] **Step 5: Commit** — `feat(employees): o'quvchi tashkiloti maydoni, bo'lim ixtiyoriy`.

### Task 3: Frontend — tur olib tashlanadi, "O'quvchi tashkilotlari" sahifasi

**Files:**
- Create: `frontend/muhofaza/src/views/employees/ClientOrganizationsView.vue`
- Modify: `views/organizations/OrganizationsView.vue`, `views/reports/ReportsView.vue` (tur belgisi), `router/index.js` (`/client-organizations`), `components/layout/AppSidebar.vue`

- [ ] **Step 1:** Sahifa: jadval (Nomi, STIR, Telefon, O'quvchilar soni, amallar), qo'shish/tahrirlash oynasi, o'chirish tasdig'i ("O'quvchilar o'chmaydi, ulardagi tashkilot maydoni bo'shaydi"); admin uchun tashkilot tanlovi.
- [ ] **Step 2:** Brauzerda (Playwright): operator qo'shadi/tahrirlaydi/o'chiradi; takroriy nom xabari; admin tashkilot tanlab ko'radi; Tashkilotlar sahifasida "Tur" yo'q.
- [ ] **Step 3: Commit** — `feat(client-orgs): o'quvchi tashkilotlari sahifasi, tur olib tashlandi`.

### Task 4: Frontend — xodim, davriy imtihon, natija/sertifikat/hisobot

**Files:**
- Modify: `views/employees/EmployeesView.vue`, `views/employees/EmployeeDetailView.vue`, `views/exams/PeriodicExamsView.vue`, `views/exams/ExamDetailView.vue`, `views/certificates/CertificatesView.vue`, `views/reports/ReportsView.vue`, `README.md`

- [ ] **Step 1:** Xodim shakli (ixtiyoriy "O'quvchi tashkiloti", "Bo'lim" ixtiyoriy), ro'yxat ustuni va filtri, xodim sahifasi; davriy imtihonda "Tashkilotlar" tanlovi (bo'limlar bilan bir xil qo'shish/olib tashlash mantig'i); natija, sertifikat, hisobot jadvallarida ustun; sertifikatlarda yuqori "Tashkilot" ustuni faqat adminga.
- [ ] **Step 2:** Brauzerda (Playwright): o'quvchi tashkiloti bilan xodim qo'shish va filtrlash; bo'limsiz xodim; davriy imtihonda tashkilot tanlanganda uning o'quvchilari qo'shiladi va olib tashlanganda chiqadi; natija/sertifikat ustunlari; konsolda xato yo'q. Vaqtinchalik ma'lumot tozalanadi.
- [ ] **Step 3:** README: "O'quvchi tashkilotlari" bo'limi.
- [ ] **Step 4: Commit** — `feat(employees): o'quvchi tashkiloti — xodim, imtihon va ro'yxatlar`.
