# Tashkilotlarni ajratish — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Har bir tashkilot faqat o'z ma'lumotini ko'radi va o'zgartiradi (ro'yxatda va ID bo'yicha); imtihon turlari, savollar bazalari, savollar va test tarkibi tashkilotga tegishli; mavjud ma'lumot tashkilotlarga ko'chiriladi.

**Architecture:** Bitta yordamchi `App\Support\OrgScope` doira qoidasini beradi (filtr, ID tekshiruvi, yaratishda tashkilotni aniqlash, ishora tekshiruvi); barcha controllerlar shundan foydalanadi. `exam_types` va `question_banks` ga `organization_id`; qayta ishga tushiriladigan migratsiya umumiy turlar/bazalarni ishlatgan tashkilotlarga nusxalaydi va test tarixini nusxalarga yo'naltiradi. Vue'da admin uchun tashkilot ustuni/tanlovi, operator uchun bazalarni yozish ochiladi.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8, Vue 3 + Vuetify 3.

**Spec:** `docs/superpowers/specs/2026-12-16-tashkilotlarni-ajratish-design.md`

## Global Constraints

- Branch: `feature/tashkilot-ajratish` (unda kasr ball va login tuzatishlari allaqachon bor). Commit'larda faqat o'z fayllaringiz.
- Mahalliy PHP/MySQL yo'q — Docker: tarmoq `muhofaza-dev`, MySQL konteyner `muhofaza-dev-mysql` (`mysql:8.4`, root/root, bazalar `muhofaza`, `muhofaza_test`), PHP obrazi `muhofaza-dev-php` (php:8.3-cli-alpine + pdo_mysql gd zip bcmath mbstring intl + composer). Buyruqlar: `/tmp/claude-1000/s/015816331087/scratchpad/devenv/php.sh php artisan test --colors=never` (skript `docker run --rm --network muhofaza-dev -e DB_HOST=muhofaza-dev-mysql -e DB_USERNAME=root -e DB_PASSWORD=root -v backend/muhofaza:/app -w /app muhofaza-dev-php "$@"`; scratchpad tozalansa — qayta yarating). Dev API: konteyner `muhofaza-dev-api` (`php -S 0.0.0.0:8000` `/app/public` dan, `server.php` bilan), frontend `npx vite --port 5173`.
- Har task oxirida **butun** backend to'plami yashil; frontend tasklarida `npm run build` → `✓ built`; brauzer tekshiruvi scratchpad Playwright (`~/.npm/_npx/*/node_modules/playwright`, `channel: 'chrome'`), vaqtinchalik ma'lumot oxirida o'chiriladi.
- Doira qoidasi (spec 4): admin — hammasi; operator+org — o'sha; operator org'siz — **hech narsa**; auditor+org — o'sha; auditor org'siz — hammasi.
- Doiradan tashqari yozuv → **403**. Operator so'rovda boshqa tashkilot `organization_id` sini bersa (yaratish yoki tahrir) → **403**; bermasa — o'z tashkiloti. Admin yaratishda `organization_id` bermasa → 422 `Tashkilotni tanlang`.
- O'zbekcha xabarlar (aynan): `Tashkilotni tanlang` · `Bo'lim xodim tashkilotiga tegishli emas` · `Lavozim xodim tashkilotiga tegishli emas` · `Imtihon turi imtihon tashkilotiga tegishli emas` · `Buyruq imtihon tashkilotiga tegishli emas` · `Xodim imtihon tashkilotiga tegishli emas` · `Baza imtihon turi tashkilotiga tegishli emas` · `Bu savol o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi` · `Bazadagi savollar o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi` · `Bu nomdagi baza allaqachon mavjud` (endi tashkilot ichida).
- Sertifikat turlari/sozlamalari, foydalanuvchilar, bildirishnomalar — o'zgarishsiz.

## Review Focus

1. Operator ro'yxatga `?organization_id=<B>` filtri bilan so'rov yuborsa ham faqat o'z ma'lumotini oladi (bo'sh ro'yxat) (Task 1 testi).
2. Operator tahrir so'roviga `organization_id: <B>` qo'shib yozuvni B ga "ko'chirmoqchi" bo'lsa → 403, yozuv o'zgarmaydi (Task 3 testi).
3. Hech kim ishlatmagan tur/bazalar bor va tashkilotlar ko'p — har tashkilotda nusxa; migratsiyani ikki marta ishga tushirish nusxani ko'paytirmaydi (Task 2 testi).
4. Admin B tashkiloti turining tarkibiga A bazasini qo'shmoqchi bo'lsa → 422 (Task 5 testi); oynada faqat B bazalari ko'rinadi (Task 8 Playwright).
5. Tashkilotsiz operator dashboard/hisobotlarda hech narsa ko'rmaydi (hozir hammasini ko'radi) (Task 1 testi).

---

### Task 1: `OrgScope` yordamchisi va mavjud tekshiruvlarni unga o'tkazish

**Files:**
- Create: `backend/muhofaza/app/Support/OrgScope.php`
- Modify (ro'yxat filtrlari va mavjud tekshiruvlar → `OrgScope`): `app/Http/Controllers/Api/{Employee,Department,Position,Order,PeriodicExam,ExamResult,Retake,ExamSession,Organization,Dashboard,Report,Certificate,Monitoring}Controller.php`, `app/Models/Certificate.php` (`scopeVisibleTo`)
- Test: `backend/muhofaza/tests/Unit/OrgScopeTest.php` (`RefreshDatabase` kerak bo'lsa — `tests/Feature/Isolation/OrgScopeTest.php`), `backend/muhofaza/tests/Feature/Isolation/ScopeRulesTest.php`

**Interfaces:**
- Produces (`App\Support\OrgScope`, static):
  - `orgId(User $user): ?int` — `null` = cheklovsiz (admin, org'siz auditor); org id (operator/auditor); **`0`** — org'siz operator (hech qaysi tashkilot ID si 0 emas → hech narsa mos kelmaydi).
  - `apply(Builder $query, User $user, string $column = 'organization_id'): Builder`
  - `applyVia(Builder $query, User $user, string $relation): Builder` — `whereHas($relation, organization_id = orgId)`.
  - `authorize(User $user, ?int $organizationId): void` — doiradan tashqari → `abort(403)`.
  - `resolveForCreate(User $user, ?int $requested): int` — admin: `$requested` majburiy (aks holda `ValidationException` `organization_id` → `Tashkilotni tanlang`); operator: `$requested` null yoki o'ziniki → o'ziniki, boshqasi → 403; org'siz operator → 403.
  - `assertSameOrganization(string $field, ?int $actualOrgId, int $expectedOrgId, string $message): void` — mos kelmasa `ValidationException` `[$field => [$message]]`.

- [ ] **Step 1: Failing tests.** `OrgScopeTest`: `orgId` jadvali (5 holat, Global Constraints); `resolveForCreate` (admin+null → `ValidationException` `Tashkilotni tanlang`; operator+null → o'z id; operator+boshqa → `HttpException` 403). `ScopeRulesTest` (`CertificateFixtures`, A va B tashkilotlarida bittadan xodim/imtihon/natija):
  - `test_operator_list_filter_cannot_widen_scope` — A operatori `GET /api/employees?organization_id={B}` → `[]`; `/api/periodic-exams?organization_id={B}` → `[]` (Review Focus 1).
  - `test_operator_without_organization_sees_nothing` — org'siz operator: `/api/employees`, `/api/periodic-exams`, `/api/exam-results` → `[]`; `/api/dashboard/stats` → `total_employees` 0; `/api/reports/organizations` → `organizations` bo'sh (Review Focus 5).
  - `test_admin_sees_all` — admin `/api/employees` → 2 ta.
- [ ] **Step 2:** FAIL (klass yo'q; org'siz operator hammasini ko'radi).
- [ ] **Step 3:** `OrgScope` va controllerlarda `role === 'operator' && organization_id` / `limitedTo` / `authorizeExam` ichini `OrgScope::apply`/`applyVia`/`authorize` ga almashtiring. `ReportController::organizations` — `Organization` so'roviga `OrgScope::apply($q, $user, 'id')`.
- [ ] **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): OrgScope yordamchisi, tashkilotsiz operator hech narsa ko'rmaydi`.

---

### Task 2: Sxema va ma'lumot migratsiyasi (turlar va bazalar tashkilotga)

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_16_000002_scope_exam_types_and_banks_to_organizations.php`
- Modify: `app/Models/ExamType.php`, `app/Models/QuestionBank.php` (fillable `organization_id`, `organization()`), `database/seeders/DatabaseSeeder.php` (turlar markaziy tashkilotga), `tests/Concerns/CertificateFixtures.php`, turlarga/bazalarga tayangan mavjud testlar
- Test: `backend/muhofaza/tests/Feature/Isolation/ScopeMigrationTest.php` (`DatabaseMigrations`; setUp'da migratsiya `down()`, eski shaklda ma'lumot)

**Interfaces:**
- Produces: `exam_types.organization_id`, `question_banks.organization_id` (NOT NULL, FK `organizations` cascadeOnDelete); `question_banks` `unique(organization_id, name)` (global `unique(name)` olib tashlanadi). Fixtures: `makeBank(?string $name = null, int $questionCount = 2, int $points = 1, ?Organization $org = null)` — `$org` null bo'lsa yangi tashkilot; `makeExam()` turni va bazani `$org` ga yaratadi.

- [ ] **Step 1: Failing tests** (har biri eski sxemada ma'lumot yozib, `up()` chaqiradi):
  - `test_type_used_by_two_orgs_is_split` — T ni A va B davriy imtihonlari ishlatadi, T tarkibida baza X → A da T (asl), B da T' (nusxa, barcha maydonlar bir xil); B imtihoni `exam_type_id` = T'; T' tarkibida X ning B nusxasi, `question_count` bir xil.
  - `test_shared_bank_is_copied_with_questions` — X (3 savol) A va B turlarida → A da X, B da X' (3 savol, matn/variant/to'g'ri javob/ball bir xil).
  - `test_history_points_to_own_copies` — B ning test sessiyasi X savoliga javob bergan → migratsiyadan keyin o'sha `exam_session_questions.question_id` X' savolida (B ga tegishli); A sessiyasi X da qoladi.
  - `test_unused_type_and_bank_copied_to_every_org` — hech kim ishlatmagan U turi va Y bazasi, 3 tashkilot → har tashkilotda bittadan (Review Focus 3).
  - `test_bank_used_only_in_history_goes_to_that_org` — Z hech qaysi tarkibda yo'q, faqat B tarixida → Z B ga (A va C ga emas).
  - `test_single_org_gets_everything_without_copies` — 1 tashkilot → turlar/bazalar soni o'zgarmaydi.
  - `test_up_is_rerunnable` — `up()` ikki marta → nusxalar ko'paymaydi (Review Focus 3).
  - `test_down_restores_global_unique_names` — `up(); down()` → `organization_id` ustunlari yo'q, bir xil nomli nusxalar ` (ID n)` bilan farqlangan, `up()` yana ishlaydi.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Migratsiya — spec 7 algoritmi; qadamlar: (a) nullable ustunlar (`hasColumn`); (b) ma'lumot (tranzaksiya, faqat `organization_id IS NULL` yozuvlar): turlar → bazalar (bazaning "kerakli tashkilotlari" = uni tarkibida ishlatgan turlarning tashkilotlari ∪ uning savollari ishlatilgan sessiyalarning imtihon tashkilotlari; bo'sh bo'lsa — barcha tashkilotlar), har tashkilot uchun "asl savol → nusxa" xaritasi bilan `exam_session_questions` ni yo'naltirish; tashkilot umuman bo'lmasa egasiz tur/bazalar o'chiriladi (yangi o'rnatishda jadvallar bo'sh); (c) NOT NULL, FK, indekslar (`Schema::getIndexes`/`getForeignKeys` bilan qayta ishga tushirishga chidamli). `down()` — spec 7.5.
- [ ] **Step 4:** butun to'plam PASS (fixture'lar moslangan). `php artisan migrate` dev bazada DONE.
- [ ] **Step 5: Commit** — `feat(isolation): imtihon turlari va bazalar tashkilotga, mavjud ma'lumot ko'chirildi`.

---

### Task 3: Xodimlar, bo'limlar, lavozimlar, buyruqlar — ID bo'yicha ajratish

**Files:**
- Modify: `app/Http/Controllers/Api/{Employee,Department,Position,Order}Controller.php`
- Test: `backend/muhofaza/tests/Feature/Isolation/CoreRecordsIsolationTest.php`

**Interfaces:**
- Consumes: `OrgScope::authorize`, `resolveForCreate`, `assertSameOrganization` (Task 1).

- [ ] **Step 1: Failing tests** (A operatori, B yozuvlari):
  - `test_cannot_view_update_delete_other_org_records` — har resurs (`employees`, `departments`, `positions`, `orders`) uchun B yozuvi: GET/PUT/DELETE `/api/{res}/{id}` → 403; `employees/{id}/exam-history`, `employees/{id}/upcoming-exams` → 403; B yozuvi o'zgarmagan/o'chirilmagan.
  - `test_create_goes_to_own_org_and_rejects_foreign_org` — `organization_id` siz POST → A ga yoziladi; `organization_id: B` → 403.
  - `test_cannot_move_record_to_other_org` — o'z xodimiga PUT `organization_id: B` → 403, o'zgarmagan (Review Focus 2).
  - `test_employee_department_and_position_must_be_same_org` — A xodimi uchun B bo'limi → 422 `department_id` = `Bo'lim xodim tashkilotiga tegishli emas`; B lavozimi → `Lavozim xodim tashkilotiga tegishli emas`.
  - `test_admin_can_manage_any_org` — admin B yozuvini ko'radi/tahrirlaydi; admin `organization_id` siz POST → 422 `Tashkilotni tanlang`.
- [ ] **Step 2:** FAIL → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): xodim, bo'lim, lavozim, buyruqlar tashkilot bo'yicha`.

---

### Task 4: Davriy imtihonlar, natijalar, qayta topshirish, havolalar

**Files:**
- Modify: `app/Http/Controllers/Api/{PeriodicExam,ExamResult,Retake,ExamSession}Controller.php`
- Test: `backend/muhofaza/tests/Feature/Isolation/ExamRecordsIsolationTest.php`

- [ ] **Step 1: Failing tests:**
  - `test_periodic_exam_actions_are_scoped` — B imtihoni: GET/PUT/DELETE, `POST …/start`, `POST …/complete`, `GET …/employees` → 403.
  - `test_periodic_exam_references_must_be_same_org` — A imtihoniga B turi → 422 `exam_type_id` = `Imtihon turi imtihon tashkilotiga tegishli emas`; B buyrug'i → `Buyruq imtihon tashkilotiga tegishli emas`; `organization_id: B` bilan yaratish → 403.
  - `test_exam_result_actions_are_scoped` — B natijasi: GET/PUT → 403; B imtihoniga natija POST → 403; ommaviy (`bulk`) ro'yxatida B imtihoni → 403 va hech narsa yozilmagan.
  - `test_exam_result_employee_must_belong_to_exam_org` — A imtihoniga B xodimi → 422 `employee_id` = `Xodim imtihon tashkilotiga tegishli emas`.
  - `test_retake_and_session_delete_are_scoped` — B natijasiga `POST /api/retakes/{id}` → 403; B `pending` sessiyasini DELETE → 403.
- [ ] **Step 2:** FAIL → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): imtihon, natija, qayta topshirish va havolalar tashkilot bo'yicha`.

---

### Task 5: Imtihon turlari va test tarkibi tashkilotga

**Files:**
- Modify: `app/Http/Controllers/Api/ExamTypeController.php` (`index`, `show`, `store`, `update`, `destroy`, `byMonth`, `calendar`; admin uchun `?organization_id=` filtri; javobda `organization_id` va `organization.name`), `app/Http/Controllers/Api/ExamTypeQuestionBankController.php`, `routes/api.php` (tarkib PUT dan `role:admin` olib tashlanadi)
- Test: `backend/muhofaza/tests/Feature/Isolation/ExamTypeIsolationTest.php`

- [ ] **Step 1: Failing tests:**
  - `test_operator_sees_and_manages_only_own_types` — ro'yxat/kalendar/oy bo'yicha faqat A turlari; B turini GET/PUT/DELETE → 403; POST → A ga.
  - `test_admin_must_choose_org_and_can_filter` — admin `organization_id` siz POST → 422 `Tashkilotni tanlang`; `?organization_id=B` → faqat B turlari.
  - `test_operator_can_edit_own_composition` — A operatori A turi tarkibini PUT → 200 (avval 403 edi).
  - `test_composition_rejects_other_org_bank` — A turi tarkibiga B bazasi (admin ham) → 422 `banks.0.question_bank_id` = `Baza imtihon turi tashkilotiga tegishli emas` (Review Focus 4); B turi tarkibini A operatori GET/PUT → 403.
- [ ] **Step 2:** FAIL → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): imtihon turlari va test tarkibi tashkilotga`.

---

### Task 6: Savollar bazalari, savollar, import — tashkilotga va o'chirish himoyasi

**Files:**
- Modify: `app/Http/Controllers/Api/{QuestionBank,Question,QuestionImport}Controller.php`, `routes/api.php` (bazalar/savollar/import yozish `role:admin` guruhidan chiqariladi — doira tekshiruvi bilan; shablon yuklash hamma uchun)
- Test: `backend/muhofaza/tests/Feature/Isolation/QuestionBankIsolationTest.php`

- [ ] **Step 1: Failing tests:**
  - `test_operator_creates_and_manages_own_banks` — A operatori: POST baza → A ga; savol qo'shish, Excel import, tahrir, o'chirish → 200/201.
  - `test_other_org_banks_are_invisible_and_forbidden` — ro'yxatda B bazasi yo'q; B bazasi GET/PUT/DELETE, `GET /api/questions?question_bank_id=B` → 403; B bazasiga savol POST / import → 403; B savolini PUT/DELETE → 403.
  - `test_bank_names_unique_per_org` — A da "Elektr" ikki marta → 422 `Bu nomdagi baza allaqachon mavjud`; A va B da "Elektr" → ikkalasi 201.
  - `test_question_used_in_history_cannot_be_deleted` — sessiyada ishlatilgan savol DELETE → 422 `Bu savol o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi`; tahrir → 200; ishlatilmagan savol DELETE → 200.
  - `test_bank_with_history_cannot_be_deleted` — tarixda ishlatilgan savoli bor (tarkibda emas) baza DELETE → 422 `Bazadagi savollar o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi`.
  - `test_admin_must_choose_org_for_bank` — admin `organization_id` siz POST → 422 `Tashkilotni tanlang`; `?organization_id=B` filtri.
- [ ] **Step 2:** FAIL → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): savollar bazalari tashkilotga, operator yozadi, tarix himoyasi`.

---

### Task 7: Hisobotlar

**Files:**
- Modify: `app/Http/Controllers/Api/ReportController.php` (`annualPlan` — imtihon turlari `OrgScope::apply` va admin `organization_id` filtri bilan; `organizations` — Task 1 da doiralangan)
- Test: `backend/muhofaza/tests/Feature/Isolation/ReportsIsolationTest.php`

- [ ] **Step 1: Failing tests:** `test_organizations_report_shows_only_own_org_for_operator` (A operatori → `organizations` da faqat A; admin → 2); `test_annual_plan_lists_only_own_exam_types` (A operatori yillik rejasida faqat A turlari; admin `?organization_id=B` → faqat B turlari).
- [ ] **Step 2:** FAIL (yillik reja barcha turlarni ko'rsatadi) → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(isolation): hisobotlar tashkilot bo'yicha`.

---

### Task 8: Frontend

**Files:**
- Modify: `frontend/muhofaza/src/views/exams/ExamTypesView.vue` (admin: "Tashkilot" ustuni, filtr, formada tashkilot tanlovi majburiy; operator: maydon yo'q), `src/views/exams/QuestionBanksView.vue` (yozish tugmalari operatorga ham; admin: ustun, filtr, yaratishda tashkilot), `src/views/exams/QuestionsView.vue` (yozish operatorga ham), `src/components/exams/TestCompositionDialog.vue` (bazalar `GET /question-banks?organization_id={type.organization_id}`; operator tahrirlay oladi), `src/views/exams/PeriodicExamsView.vue` (tur ro'yxati `form.organization_id` bo'yicha filtrlanadi; tashkilot almashsa tanlangan tur tozalanadi), `src/views/reports/ReportsView.vue` ("Tashkilotlar" tabi faqat admin)

- [ ] **Step 1:** O'zgarishlar.
- [ ] **Step 2:** `npm run build` → `✓ built`.
- [ ] **Step 3: Qo'lda (Playwright, dev baza: seeder + vaqtinchalik ikkinchi tashkilot operatori):** A operatori — Imtihon turlari va Savollar bazalarida faqat A yozuvlari; baza yaratadi, savol qo'shadi, turga tarkib beradi (oynada faqat A bazalari), davriy imtihonda havola yaratadi; Hisobotlarda "Tashkilotlar" tabi yo'q; B xodimi manziliga (`/employees/{B id}`) o'tganda ma'lumot ko'rinmaydi (403 xabari). Admin — turlar/bazalarda "Tashkilot" ustuni; B turi tarkibi oynasida faqat B bazalari (Review Focus 4); tashkilotsiz yaratishga urinish → xato. Konsolda kutilmagan xato yo'q.
- [ ] **Step 4: Commit** — `feat(isolation): interfeys — tashkilot ustuni, operator bazalarni boshqaradi`.

---

### Task 9: Yakuniy tekshiruv va hujjat

**Files:**
- Modify: `README.md` ("Tashkilotlar va ma'lumotlarni ajratish" bo'limi: rollar doirasi, turlar/bazalar tashkilotga, migratsiya qoidasi va zaxira eslatmasi; "Savollar bazalari" bo'limidagi "faqat admin" gapi yangilanadi)

- [ ] **Step 1:** butun backend to'plami PASS; `npm run build` → `✓ built`.
- [ ] **Step 2: Commit** — `docs: tashkilotlarni ajratish`.
