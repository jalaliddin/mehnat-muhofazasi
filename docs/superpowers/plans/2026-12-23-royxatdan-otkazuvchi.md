# "Ro'yxatdan o'tkazuvchi" roli — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Operator o'z tashkiloti uchun "Ro'yxatdan o'tkazuvchi" foydalanuvchilarini yaratadi. Bu rol faqat o'quvchilarni ro'yxatga oladi (ko'radi, qo'shadi, tahrirlaydi) va kerak bo'lsa yangi lavozim yoki o'quvchi tashkilotini qo'shadi.

**Architecture:** Backend:
- yangi `registrar` roli;
- `deny.registrar` middleware;
- ruxsat etilgan marshrutlar alohida guruhda;
- `UserController` doirasi rolga qarab belgilanadi;
- faolsizlantirilganda yoki parol o'zgarganda tokenlar o'chiriladi.

Frontend:
- rolga qarab yo'naltirish sof funksiyada (`router/access.js`, node testlari bilan);
- menyu va sahifalar rolga moslanadi;
- o'quvchi formasida "+" tugmasi orqali tez qo'shish.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, Sanctum, Vue 3 + Vuetify 3 + Pinia.

**Spec:** `docs/superpowers/specs/2026-12-23-royxatdan-otkazuvchi-design.md`

## Global Constraints

- **Ish tartibi.** Bajarish `feature/ux-tuzatishlar` tugagandan keyin boshlanadi (foydalanuvchi qarori). Avval shu tarmoq UX tarmog'ining yakuniy holatiga rebase qilinadi: `git rebase feature/ux-tuzatishlar feature/royxatdan-otkazuvchi`. Asosiy papkada boshqa sessiya ishlayotgan bo'lsa, ish alohida worktree'da olib boriladi.
- **Backend testlari** (hostda PHP yo'q): `docker run --rm -i --network muhofaza-dev --user $(id -u):$(id -g) -e HOME=/tmp -e DB_HOST=muhofaza-dev-mysql -e DB_USERNAME=root -e DB_PASSWORD=root -v <worktree>/backend/muhofaza:/app -w /app muhofaza-dev-php php artisan test --colors=never`
- **Frontend tekshiruvi:** `cd frontend/muhofaza && npm run build` → `✓ built`. Node testlari: `node --test src/router/access.test.js`.
- **Rol nomi:** bazada `registrar`, ekranda aynan "Ro'yxatdan o'tkazuvchi".
- **Rad etish xabari** (aynan): "Ro'yxatdan o'tkazuvchi faqat o'quvchilarni ro'yxatga oladi".
- **Ro'yxatdan o'tkazuvchiga ochiq marshrutlar** (boshqa hech biri ochiq emas):
  - `auth/me`, `auth/logout`;
  - `GET /employees`, `POST /employees`, `PUT|PATCH /employees/{id}`;
  - `GET /positions`, `POST /positions`;
  - `GET /client-organizations`, `POST /client-organizations`;
  - `GET /departments`.
- **Tez qo'shish oynalari:** sarlavhalari "Yangi lavozim" va "Yangi o'quvchi tashkiloti", yagona maydon "Nomi *".
- **Operator shaklidagi yozuv:** "Ro'yxatdan o'tkazuvchi · {tashkilot nomi}".
- **Tashkilot ID si** yaratilgandan keyin o'zgarmaydi (`OrgScope::assertUnchanged`) — mavjud qoida.

## Review Focus

1. Operator ro'yxatdan o'tkazuvchini faolsizlantirsa, uning ochiq sessiyasi darhol 401 oladi. Test: Task 2, `test_deactivation_revokes_tokens`.
2. Ro'yxatdan o'tkazuvchi `organization_id` sifatida boshqa tashkilotni yuborsa (o'quvchi, lavozim yoki o'quvchi tashkiloti), server 403 qaytaradi. Test: Task 1, `test_registrar_cannot_write_into_other_organization`.
3. Operator o'z ro'yxatdan o'tkazuvchisini tahrirlab, `role: 'admin'` yoki boshqa tashkilotni yuborsa, server 403 qaytaradi (huquqni oshirib olish). Test: Task 2, `test_operator_cannot_escalate_registrar`.
4. Ro'yxatdan o'tkazuvchi eski `/dashboard` yoki `/employees/5` havolasini ochsa, `/employees`ga tushadi. Kirgandan keyin fon so'rovlari (bildirishnomalar, `/organizations`) 403 snackbar chiqarmaydi. Tekshiruv: Task 3 node testlari va Task 5 brauzer tekshiruvi.
5. Tez qo'shishda takror nom kiritilsa, oyna yopilmaydi va ichida "Bu nomdagi tashkilot allaqachon bor" xabari chiqadi. Admin tashkilotni tanlamagan bo'lsa, "+" faol emas. Tekshiruv: Task 4 brauzer tekshiruvi.

---

### Task 1: Backend — `registrar` roli va server qulfi

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_000005_add_registrar_role_and_optional_email.php`
- Create: `backend/muhofaza/app/Http/Middleware/DenyRegistrar.php`
- Modify: `backend/muhofaza/bootstrap/app.php` (`deny.registrar` alias'i)
- Modify: `app/Models/User.php` (`isRegistrar(): bool`)
- Modify: `routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Registrar/RegistrarAccessTest.php`

**Interfaces:**
- Produces:
  - `User::isRegistrar(): bool`;
  - middleware alias `deny.registrar` — 403 `{message: "Ro'yxatdan o'tkazuvchi faqat o'quvchilarni ro'yxatga oladi"}`;
  - `users.role` enum: `admin, operator, auditor, registrar`;
  - `users.email` nullable (unique saqlanadi).

- [ ] **Step 1: Failing testlar** (`CertificateFixtures`: `makeUser('registrar', $org)`, `makeOrganization()`, `makeExam($org)`, `makeEmployee($exam)`):
  - `test_registrar_registers_employee_in_own_org`: `POST /api/employees` (`full_name` va o'z tashkilotidagi `position_id`) → 201, `organization_id` = o'z tashkiloti.
  - `test_registrar_lists_and_updates_only_own_org`: `GET /api/employees` faqat o'z tashkilotinikini qaytaradi; o'z o'quvchisiga `PUT` → 200; boshqa tashkilotnikiga → 403.
  - `test_registrar_adds_position_and_client_organization`: `POST /api/positions {name}` va `POST /api/client-organizations {name}` → 201, ikkalasida `organization_id` = o'z tashkiloti.
  - `test_registrar_reads_reference_lists`: `GET /api/departments`, `/api/positions`, `/api/client-organizations` → 200.
  - `test_registrar_cannot_write_into_other_organization`: yuqoridagi uchta `POST` boshqa `organization_id` bilan → 403.
  - `test_registrar_is_denied_everything_else`: quyidagilarning har biri 403 qaytaradi va `message` aynan rad etish xabariga teng:
    - `GET /api/employees/{id}`, `/employees/{id}/exam-history`, `/dashboard/stats`, `/periodic-exams`, `/certificates`, `/users`, `/notifications/unread-count`, `/monitoring/active`, `/organizations`;
    - `DELETE /api/employees/{id}`;
    - `PUT /api/positions/{id}`;
    - `DELETE /api/client-organizations/{id}`;
    - `POST /api/departments`.
  - `test_registrar_without_organization_sees_nothing`: `GET /api/employees` → `[]`; `POST /api/employees` → 403.
  - `test_auditor_and_operator_unaffected`: auditor `GET /api/employees` → 403 (auditor xabari bilan); operator `DELETE /api/employees/{id}` → 200.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Migratsiya:
  - `up`: `ALTER TABLE users MODIFY role ENUM('admin','operator','auditor','registrar') NOT NULL DEFAULT 'operator'`, email ustuni `->nullable()->change()`.
  - `down`: avval ro'yxatdan o'tkazuvchilarni `role='operator', is_active=false` qiladi va tokenlarini o'chiradi (huquq oshib ketmasin). Keyin `email IS NULL` bo'lgan yozuvlarga `CONCAT(username,'@example.invalid')` yozadi va enum hamda `NOT NULL`ni qaytaradi.
- [ ] **Step 4:** `DenyRegistrar` middleware'i `DenyAuditor` naqshida yoziladi. `routes/api.php` tartibi:
  - `['auth:sanctum', 'deny.auditor']` guruhida faqat ruxsat etilgan marshrutlar (Global Constraints);
  - asosiy guruh va `monitoring` guruhiga `deny.registrar` qo'shiladi;
  - asosiy guruhdagi `apiResource` chaqiruvlaridan ko'chirilganlari `->except([...])` bilan olib tashlanadi.
- [ ] **Step 5:** Run → PASS. To'liq suite yashil (`AuditorAccessTest` ham).
- [ ] **Step 6: Commit** — `feat(roles): ro'yxatdan o'tkazuvchi roli va server qulfi`.

### Task 2: Backend — operator foydalanuvchilarni boshqaradi

**Files:**
- Modify: `backend/muhofaza/app/Http/Middleware/RoleMiddleware.php` (`handle(Request $request, Closure $next, string ...$roles)`)
- Modify: `routes/api.php` (`users` → `role:admin,operator`; `leads` → `role:admin` holicha qoladi)
- Modify: `app/Http/Controllers/Api/UserController.php`
- Test: `backend/muhofaza/tests/Feature/Registrar/UserManagementTest.php`

**Interfaces:**
- Consumes: Task 1 — `registrar` roli, `deny.registrar`, nullable email.
- Produces:
  - Operatorga `GET /api/users` faqat o'z tashkilotining `registrar`larini qaytaradi.
  - Operatorning `POST /api/users {name, username, password, email?, is_active?}` so'rovi rolni `registrar`, tashkilotni o'zinikini qo'yadi.
  - Admin `role: 'registrar'` yuborsa, `organization_id` majburiy (422 `errors.organization_id`).

- [ ] **Step 1: Failing testlar:**
  - `test_operator_sees_only_own_registrars`: admin, operator1, registrar(org1), registrar(org2) va operator(org2) bor. Operator1 `GET /api/users` qilsa, faqat registrar(org1) qaytadi.
  - `test_operator_creates_registrar_in_own_org`: email, rol va tashkilotsiz so'rov → 201, `role`=`registrar`, `organization_id`=org1, `email`=null.
  - `test_operator_cannot_create_other_roles_or_orgs`: `role: 'operator'` → 403; `organization_id`=org2 → 403.
  - `test_operator_cannot_manage_foreign_users`: registrar(org2)ga `PUT` → 403; boshqa operatorga (org1) `PUT` → 403; adminni `DELETE` → 403; `GET /api/users/{registrar(org2)}` → 403.
  - `test_operator_cannot_escalate_registrar`: o'z ro'yxatdan o'tkazuvchisiga `PUT {role:'admin'}` → 403; `PUT {organization_id: org2}` → 403 yoki 422. Ikkala holatda ham bazadagi rol va tashkilot o'zgarmaydi.
  - `test_operator_without_organization_manages_nobody`: `GET` → `[]`; `POST` → 403.
  - `test_admin_registrar_requires_organization`: tashkilotsiz → 422 `errors.organization_id`; tashkilot bilan → 201.
  - `test_deactivation_revokes_tokens`: registrar uchun `createToken()` olinadi. Operator `PUT {is_active:false}` qiladi. Natijada tokenlar soni 0, eski token bilan `GET /api/auth/me` → 401. Haqiqiy so'rovdan oldin `app('auth')->forgetGuards()` chaqiriladi.
  - `test_password_change_revokes_tokens`: yuqoridagidek, `PUT {password:'newpass1'}` bilan.
  - `test_registrar_cannot_manage_users`: registrar `GET /api/users` → 403.
  - `test_email_optional_but_unique`: emailsiz ikki foydalanuvchi → ikkalasi 201; band email bilan → 422 `errors.email`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** `UserController`ga xususiy `manageable(Request $request, $id): User` metodi qo'shiladi: admin — har kim; operator — faqat `role=registrar` va `OrgScope::authorize` dan o'tganlar, aks holda 403. Qolgan qoidalar:
  - `index` operator uchun `where('role','registrar')` va `OrgScope::apply`.
  - `store` operator uchun: `role` berilib `registrar` bo'lmasa → 403; tashkilot — `OrgScope::resolveForCreate`.
  - `update` operator uchun: `role` ≠ `registrar` → 403; `organization_id` — `OrgScope::authorize` va `assertUnchanged`.
  - Email qoidasi: `nullable|email|unique:users,email`.
  - Admin uchun: `organization_id` → `required_if:role,registrar`.
  - `is_active` `false` bo'lsa yoki parol berilsa → `$user->tokens()->delete()`. `destroy` ham tokenlarni o'chiradi.
- [ ] **Step 4:** Run → PASS, suite yashil.
- [ ] **Step 5: Commit** — `feat(users): operator ro'yxatdan o'tkazuvchilarni boshqaradi, faolsizlantirilganda sessiya yopiladi`.

### Task 3: Frontend — rolga qarab yo'naltirish, menyu, sarlavha

**Files:**
- Create: `frontend/muhofaza/src/router/access.js`
- Create: `frontend/muhofaza/src/router/access.test.js`
- Modify: `src/stores/auth.js` (`isRegistrar`, `isOperator`, `homePath`)
- Modify: `src/router/index.js`
- Modify: `src/views/LoginView.vue`
- Modify: `src/components/layout/AppSidebar.vue`
- Modify: `src/components/layout/AppHeader.vue`
- Modify: `src/stores/notification.js`

**Interfaces:**
- Produces:
  - `homeFor(role: string): string` — `registrar` → `/employees`, `auditor` → `/monitoring`, boshqalar → `/dashboard`.
  - `accessRedirect(role: string, path: string, meta: object): string | null` — `null` sahifa ochiq degani, aks holda qaytariladigan yo'l.
  - `ROLE_LABELS: Record<string, string>` (`access.js` dan eksport qilinadi) = `{ admin: 'Administrator', operator: 'Operator', auditor: 'Auditor', registrar: "Ro'yxatdan o'tkazuvchi" }`.
  - `authStore.isRegistrar`, `authStore.isOperator`, `authStore.homePath` (computed, `homeFor(user.role)`).

- [ ] **Step 1: Failing test** (`access.test.js`, `node:test`):
  - `accessRedirect('registrar','/employees',{})` → `null`;
  - registrar uchun `/dashboard`, `/employees/5`, `/settings/users` → `/employees`;
  - `accessRedirect('auditor','/employees',{})` → `/monitoring`; auditor `/monitoring` → `null`;
  - operator `/settings/users` (`{roles:['admin','operator']}`) → `null`;
  - operator `/settings/leads` (`{roles:['admin']}`) → `/dashboard`;
  - admin `/settings/leads` → `null`;
  - `homeFor` uchun uchta holat.
- [ ] **Step 2:** `node --test src/router/access.test.js` → FAIL.
- [ ] **Step 3:** `access.js` yoziladi. Qoidalar:
  - registrar faqat `path === '/employees'`;
  - auditor faqat `/monitoring`;
  - `meta.roles` bo'lsa, rol ro'yxatda bo'lishi shart, aks holda `/dashboard`.

  UX 5-vazifasidagi `meta.adminOnly` quyidagicha almashtiriladi: `settings/leads` → `meta.roles: ['admin']`, `settings/users` → `meta.roles: ['admin','operator']`. `beforeEach` `accessRedirect` dan foydalanadi, mehmon (kirmagan foydalanuvchi) yo'naltirishi va `LoginView` → `authStore.homePath`.
- [ ] **Step 4:** Menyu va sarlavha:
  - Sidebar: registrar uchun faqat "Xodimlar Ro'yxati" bandi; "Foydalanuvchilar" bandi admin va operatorga; pastdagi rol nomi `ROLE_LABELS` dan.
  - Header: bildirishnoma qo'ng'irog'i registrarga ham ko'rinmaydi.
  - `notification.startPolling`: registrar uchun ham so'rov yuborilmaydi.
- [ ] **Step 5:** Node testlari PASS; build `✓ built`.
- [ ] **Step 6: Commit** — `feat(ui): ro'yxatdan o'tkazuvchi uchun yo'naltirish va menyu`.

### Task 4: Frontend — o'quvchilar sahifasi va tez qo'shish

**Files:**
- Create: `frontend/muhofaza/src/components/common/QuickCreateDialog.vue`
- Modify: `src/views/employees/EmployeesView.vue`

**Interfaces:**
- Consumes: Task 3 — `authStore.isRegistrar`.
- Produces: `QuickCreateDialog`:
  - props: `title: string`, `endpoint: string` (`'/positions'` yoki `'/client-organizations'`), `organizationId: number | null`;
  - `open()` metodi (`defineExpose`);
  - `created` hodisasi (yaratilgan yozuv);
  - POST `{ name, organization_id? }` yuboradi (`silent: true`). Xato oyna ichida chiqadi (birinchi validatsiya xabari) va oyna yopilmaydi.

- [ ] **Step 1:** `QuickCreateDialog` yoziladi. EmployeesView'da:
  - "Lavozim" va "O'quvchi tashkiloti" `v-select`lariga `append` slotida "+" tugmasi qo'yiladi. Admin `form.organization_id`ni tanlamagan bo'lsa, tugma faol emas.
  - `created` hodisasida yozuv tegishli ro'yxatga (`positions` / `formClientOrganizations` va filtr ro'yxati) qo'shiladi va formada tanlanadi.
  - Registrar uchun o'chirish va "ko'z" tugmalari yo'q, ism oddiy matn bo'ladi (havolasiz).
  - `GET /organizations` faqat admin uchun chaqiriladi.
- [ ] **Step 2:** Build `✓ built`.
- [ ] **Step 3:** Brauzerda vaqtinchalik registrar bilan (`muhofaza` bazasida, admin orqali yaratiladi) tekshiriladi:
  - yangi lavozim va yangi o'quvchi tashkiloti "+" orqali qo'shiladi va tanlangan holda turadi;
  - takror nomda oyna ichida xabar chiqadi;
  - o'quvchi saqlanadi va tahrirlanadi;
  - o'chirish va "ko'z" tugmalari yo'q;
  - konsolda xato yo'q.

  Admin uchun: tashkilot tanlanmagan bo'lsa "+" faol emas.
- [ ] **Step 4: Commit** — `feat(employees): forma ichidan lavozim va tashkilot qo'shish, ro'yxatdan o'tkazuvchi ko'rinishi`.

### Task 5: Frontend — Foydalanuvchilar sahifasi, README, yakuniy tekshiruv

**Files:**
- Modify: `frontend/muhofaza/src/views/settings/UsersView.vue`
- Modify: `README.md` (rollar bo'limi: 4 ta rol va har biri nimani ko'radi)

**Interfaces:**
- Consumes: Task 2 API va Task 3 — `ROLE_LABELS`, `authStore.isOperator`.

- [ ] **Step 1:** UsersView'dagi o'zgarishlar:
  - Rol chiplari `ROLE_LABELS` dan olinadi (registrar uchun alohida rang).
  - Operatorda rol va tashkilot tanlovlari yo'q, ular o'rniga "Ro'yxatdan o'tkazuvchi · {authStore.user.organization.name}" yozuvi turadi.
  - Operatorda `/organizations` so'rovi yuborilmaydi; saqlashda `role`/`organization_id` yuborilmaydi.
  - Admin rol ro'yxatiga "Ro'yxatdan o'tkazuvchi" qo'shiladi, u uchun tashkilot majburiy.
  - Email majburiy emas.
- [ ] **Step 2:** Build `✓ built`.
- [ ] **Step 3:** Brauzerda yakuniy tekshiruv (1400px va 390px):
  - operator (`urgench_op`) ro'yxatdan o'tkazuvchi yaratadi;
  - yaratilgan foydalanuvchi bilan kiriladi: `/employees`ga tushadi, menyuda bitta band bor, `/dashboard` qo'lda ochilsa `/employees`ga qaytadi, snackbar xatolari yo'q;
  - operator uni faolsizlantiradi → ochiq sessiya keyingi so'rovda login sahifasiga chiqadi;
  - admin hamma foydalanuvchilarni ko'radi va ro'yxatdan o'tkazuvchi yarata oladi.

  Tekshiruvdan keyin vaqtinchalik ma'lumot tozalanadi.
- [ ] **Step 4: Commit** — `feat(users): operator uchun foydalanuvchilar sahifasi, README`.
