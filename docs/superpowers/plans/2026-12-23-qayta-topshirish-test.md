# Qayta topshirish — onlayn test orqali — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Qayta topshirish sahifasidan qoniqarsiz natija egasiga onlayn test havolasi berish; topshirilgan test eski natijani avtomatik yopadi, qo'lda baho zaxira bo'lib qoladi.

**Architecture:** `exam_sessions` ga `retake_of_result_id` (eski natijaga bog'lanish); asosiy havola yagonaligi virtual generated ustun + unique indeks bilan, qayta topshirish havolalari cheklanmaydi. `RetakeController` havola yaratadi/qaytaradi va ro'yxatga test holatini qo'shadi; ochiq test controller'i (`Public\ExamSessionController`) topshirishda eski natijani yopadi. Frontend: Qayta topshirish sahifasida "Test havolasi" + "Test holati", imtihon sahifasi va Monitoringda "Qayta" belgisi.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, Vue 3 + Vuetify 3, Docker (dev).

**Spec:** `docs/superpowers/specs/2026-12-23-qayta-topshirish-test-design.md`

## Global Constraints

- Branch `feature/qayta-topshirish-test` (UX tuzatishlari tugagach, uning ustidan). Repo: `/home/sdev/Projects/muhofaza.urtg.uz`.
- Backend testlari alohida bazada (boshqa sessiyalar `muhofaza_test` ni ishlatadi): `/tmp/claude-1000/s/408265087835/scratchpad/artisan-test.sh [--filter X]` → `DB_DATABASE=muhofaza_test_retake`. Frontend: `cd frontend/muhofaza && npm run build` → `✓ built`.
- Xabarlar aynan: "Bu natija bo'yicha qayta topshirish talab qilinmaydi" (havola yoki qo'lda baho yopilgan/o'tgan natijaga); "Bu havola endi amal qilmaydi" (start, eski natija yopilgan); "Xodim hozir testni topshirmoqda" (qo'lda baho, test davom etmoqda). Natija izohi: "Qayta topshirish — onlayn test".
- Frontend matnlari: tugma "Test havolasi", ustun "Test holati", holatlar: Havola yo'q / Kutilmoqda / Topshirilmoqda / Muddati o'tdi; belgi "Qayta"; nusxalanganda "Havola nusxalandi"; menyu bandi "Baho kirish (qo'lda)".
- Havola manzili: `${window.location.origin}/test/${token}` (imtihon sahifasidagi `copyLink` bilan bir xil).
- `effective_status`: `in_progress` va `started_at + duration_minutes` o'tgan → `expired`, aks holda `status`.

## Review Focus

1. Operator "Test havolasi" ni ikki marta tez bossa — bitta faol havola qoladi (eski natija qatori `lockForUpdate` bilan qulflangan tranzaksiyada tekshiriladi). Test bilan ushlab bo'lmaydi — kodni o'qib tekshiring.
2. Yangi havola berilgandan keyin xodim eski (muddati o'tgan) havolani ochsa — boshlay olmaydi (Task 3 testi).
3. Imtihon sahifasidan qoniqarsiz natija o'chirilsa — uning qayta topshirish havolasi ham yo'qoladi (Task 1 testi).
4. "Havolalarni yaratish" qayta topshirish havolalarini o'chirmaydi va xodimga ikkinchi asosiy havola yaratmaydi (Task 1 testi).
5. Brauzerda clipboard bo'lmasa (http) — havola baribir ko'rsatiladi (`window.prompt` zaxirasi, Task 4 brauzer tekshiruvi).

---

### Task 1: Sxema, modellar, "Havolalarni yaratish" faqat asosiy havolalarga

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_100000_add_retake_to_exam_sessions.php`
- Modify: `backend/muhofaza/app/Models/ExamSession.php`, `app/Models/ExamResult.php`, `app/Models/ExamType.php`, `app/Http/Controllers/Api/ExamSessionController.php`
- Test: `backend/muhofaza/tests/Feature/Retakes/RetakeSessionSchemaTest.php` (`CertificateFixtures`, `RefreshDatabase`)

**Interfaces:**
- Produces:
  - `exam_sessions.retake_of_result_id` (nullable FK → `exam_results`, `cascadeOnDelete`); `primary_slot` virtual `IF(retake_of_result_id IS NULL, 1, NULL)`; `unique(periodic_exam_id, employee_id, primary_slot)`.
  - `ExamSession`: fillable `retake_of_result_id`; `$hidden = ['primary_slot']`; `retakeOf(): BelongsTo` (ExamResult); `isPastDeadline(): bool`; `isActive(): bool` (pending yoki muddati o'tmagan in_progress); accessor `effective_status` (Global Constraints); `static newAttributes(PeriodicExam $exam): array` → `token` (48), `duration_minutes` (tur), `total_points` 0.
  - `ExamResult`: `retakeSessions(): HasMany` (ExamSession, `retake_of_result_id`), `retakeSession(): HasOne` (`latestOfMany()`).
  - `ExamType::ensureTestComposition(): void` — `generate()` dagi ikki 422 tekshiruvi aynan shu matnlar bilan shu yerga ko'chadi.

- [ ] **Step 0:** Test bazasi va skript: `docker exec muhofaza-dev-mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS muhofaza_test_retake"`; `artisan-test.sh` = dev PHP obrazida `php artisan test --colors=never "$@"`, `-e DB_DATABASE=muhofaza_test_retake` bilan (`project_muhofaza` xotirasidagi docker buyrug'i). To'liq to'plam hozir o'tishini tekshiring.
- [ ] **Step 1: Failing tests**
  - `test_database_rejects_second_primary_session`: `makeSession` ikki marta (bir imtihon, bir xodim) → `UniqueConstraintViolationException`.
  - `test_multiple_retake_sessions_allowed`: qoniqarsiz natija; shu imtihon+xodim uchun asosiy + 2 ta `retake_of_result_id` li sessiya → `ExamSession::count() === 3`.
  - `test_deleting_failed_result_deletes_its_retake_sessions`: natija o'chirilganda uning retake sessiyasi yo'q, asosiy sessiya qoladi.
  - `test_generate_keeps_retake_sessions_and_creates_primary`: xodim imtihon ishtirokchisi; unda pending retake sessiyasi bor; `POST /api/exam-sessions/generate` → asosiy sessiya yaratilgan (`whereNull('retake_of_result_id')` 1 ta), retake sessiyasi joyida.
  - `test_generate_does_not_delete_retake_sessions_of_non_participants`: xodim ishtirokchi emas, pending retake sessiyasi bor; boshqa ishtirokchi bilan generate → retake sessiyasi joyida.
  - `test_effective_status_reports_expired_after_deadline`: `in_progress`, `started_at = now()->subMinutes(31)`, 30 daqiqa → `effective_status === 'expired'`, `isActive() === false`; pending → `'pending'`, `isActive() === true`.
- [ ] **Step 2:** `artisan-test.sh --filter RetakeSessionSchemaTest` → FAIL (ustun yo'q).
- [ ] **Step 3: Implement.** Migratsiya `up` tartibi: `index('periodic_exam_id')` (FK eski unique'ga tayanadi), `dropUnique(['periodic_exam_id','employee_id'])`, FK ustun, `boolean('primary_slot')->nullable()->virtualAs(...)`, yangi unique. Stored emas — MySQL 1215. `down`: retake sessiyalarini o'chirish, keyin teskari tartibda. `generate()`: `firstOrCreate` atributlariga `'retake_of_result_id' => null`, eski havolalarni o'chirish so'roviga `whereNull('retake_of_result_id')`, yaratish atributlari `ExamSession::newAttributes($exam)`, tarkib tekshiruvi `$exam->examType->ensureTestComposition()`.
- [ ] **Step 4:** Filtr → PASS; to'liq to'plam → PASS (`ParticipantsTest`, `QuestionSelectionTest` ham).
- [ ] **Step 5: Commit** — `feat(retakes): sessiyani qoniqarsiz natijaga bog'lash sxemasi`.

### Task 2: Havola yaratish va ro'yxatda test holati

**Files:**
- Modify: `backend/muhofaza/app/Http/Controllers/Api/RetakeController.php`, `backend/muhofaza/routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Retakes/RetakeLinkTest.php`

**Interfaces:**
- Consumes: Task 1 (`newAttributes`, `isActive`, `isPastDeadline`, `effective_status`, `retakeSessions`, `retakeSession`, `ensureTestComposition`).
- Produces:
  - `POST /api/retakes/{result_id}/session` (`deny.auditor` guruhida) → yangi: 201, faol bor: 200; javob — sessiya JSON + `effective_status`. `RetakeController::createSession(Request $request, $resultId)`.
  - `GET /api/retakes` har bir elementida `retake_session`: `null` yoki eng oxirgi retake sessiyasi (`id`, `token`, `status`, `effective_status`, …).

- [ ] **Step 1: Failing tests** (operator o'z tashkilotida, `makeResult($exam, 'unsatisfactory')`):
  - `test_creates_link_for_failed_result`: 201; `retake_of_result_id` = natija, `periodic_exam_id` va `employee_id` natijaniki, `status` `pending`, `duration_minutes` = tur (30), `token` uzunligi 48.
  - `test_returns_existing_active_link`: ikkinchi chaqiriq 200, `id` bir xil, `ExamSession::count() === 1`.
  - `test_creates_new_link_after_previous_expired`: birinchisi `in_progress`, `started_at` 31 daqiqa oldin → 201, yangi `id`; eskisining bazadagi `status` `expired`.
  - `test_rejects_result_not_requiring_retake`: `good` natija → 422, `message` "Bu natija bo'yicha qayta topshirish talab qilinmaydi".
  - `test_rejects_other_organization`: boshqa tashkilot operatori → 403.
  - `test_rejects_when_test_composition_missing`: tur tarkibi `detach` qilingan → 422 (`ensureTestComposition` matni).
  - `test_index_includes_retake_session_status`: havolasiz natija → `retake_session` null; havola yaratilgach → `retake_session.effective_status` `pending`; muddati o'tgach → `expired`.
- [ ] **Step 2:** `--filter RetakeLinkTest` → FAIL (404 marshrut).
- [ ] **Step 3: Implement.** `createSession`: `OrgScope::authorize`; `retake_required && !is_passed` bo'lmasa 422; `ensureTestComposition()`; `DB::transaction` ichida natija qatori `lockForUpdate`, `retakeSessions` dan muddati o'tgan `in_progress` lar `expired` qilinadi, faoli bo'lsa 200 bilan qaytadi, aks holda `ExamSession::create(newAttributes + periodic_exam_id, employee_id, retake_of_result_id)` → 201. `index`: `with('retakeSession')`, har biriga `append('effective_status')`.
- [ ] **Step 4:** Filtr → PASS; to'liq to'plam → PASS.
- [ ] **Step 5: Commit** — `feat(retakes): qayta topshirish uchun test havolasi`.

### Task 3: Topshirish eski natijani yopadi; qo'lda baho va Monitoring

**Files:**
- Modify: `backend/muhofaza/app/Http/Controllers/Api/Public/ExamSessionController.php` (`start`, `submit`), `app/Http/Controllers/Api/RetakeController.php` (`store`), `app/Http/Controllers/Api/MonitoringController.php` (`active`, `finished`)
- Test: `backend/muhofaza/tests/Feature/Retakes/RetakeSubmissionTest.php`

**Interfaces:**
- Consumes: Task 2 marshruti (testlarda havola API orqali yaratiladi), Task 1 `retakeOf`, `isActive`.
- Produces: Monitoring `active` va `finished` elementlarida `is_retake: bool`.

- [ ] **Step 1: Failing tests** (`takeTest` yordamchisi — `OnlineTestCertificateTest` dagidek; `Storage::fake('local')`):
  - `test_passing_retake_closes_old_result_and_issues_certificate`: yangi natija `is_passed` true, `notes` "Qayta topshirish — onlayn test"; eski natija `retake_required` false, `retake_exam_id` = imtihon; `GET /api/retakes` bo'sh; `Certificate::count() === 1`.
  - `test_failing_retake_puts_new_result_in_list`: `GET /api/retakes` da bitta element, `id` = yangi natija; eskisi yopilgan.
  - `test_start_rejected_when_old_result_closed`: havola yaratilgach eski natija `retake_required=false` qilinadi → start 422 "Bu havola endi amal qilmaydi".
  - `test_old_expired_link_cannot_start_after_new_link`: birinchi havola muddati o'tgan, ikkinchisi yaratilgan → birinchisiga start 422.
  - `test_manual_grade_deletes_pending_retake_link`: pending havola; `POST /api/retakes/{id}` (qo'lda, `satisfactory`) → 201, havola yo'q.
  - `test_manual_grade_rejected_while_retake_in_progress`: havola boshlangan → 422 "Xodim hozir testni topshirmoqda", yangi natija yo'q.
  - `test_manual_grade_rejected_for_closed_result`: yopilgan natijaga qo'lda baho → 422 "Bu natija bo'yicha qayta topshirish talab qilinmaydi".
  - `test_monitoring_marks_retake_sessions`: boshlangan retake sessiyasi `GET /api/monitoring/active` da `is_retake` true, asosiysi false; topshirilgach `finished` da `is_retake` true.
- [ ] **Step 2:** `--filter RetakeSubmissionTest` → FAIL.
- [ ] **Step 3: Implement.** `start`: retake sessiyasi va `retakeOf` yo'q yoki `retake_required` false → 422. `submit`: retake sessiyasida izoh yuqoridagi matn; natija yaratilgach eski natija hali `retake_required` bo'lsa → `retake_required=false`, `retake_exam_id=periodic_exam_id`. `store`: avval yopilgan natija tekshiruvi, keyin faol `in_progress` retake sessiyasi bo'lsa 422, pending'lari o'chiriladi.
- [ ] **Step 4:** Filtr → PASS; to'liq to'plam → PASS (`OnlineTestCertificateTest`, `MonitoringApiTest`, `AnswerAutosaveTest` ham).
- [ ] **Step 5: Commit** — `feat(retakes): onlayn qayta topshirish natijani yopadi, qo'lda baho zaxira`.

### Task 4: Frontend — Qayta topshirish sahifasi, "Qayta" belgisi, brauzer tekshiruvi

**Files:**
- Modify: `frontend/muhofaza/src/views/exams/RetakesView.vue`, `src/views/exams/ExamDetailView.vue` (havolalar jadvali), `src/views/monitoring/MonitoringView.vue` (faol va tugagan ro'yxatlar)

**Interfaces:**
- Consumes: Task 2 `POST /retakes/{id}/session`, `retake_session.effective_status`; Task 3 `is_retake`; sessiya JSON'idagi `retake_of_result_id`; UX branchidagi `notify(text, color)` (`src/services/notify.js`) — POST xatolarini interceptor o'zi ko'rsatadi.

- [ ] **Step 1: Implement RetakesView.** Ustun "Test holati" (`retake_session?.effective_status` → chip: yo'q — grey "Havola yo'q", `pending` — orange "Kutilmoqda", `in_progress` — blue "Topshirilmoqda", `expired` — grey "Muddati o'tdi"). Amallar: asosiy tugma "Test havolasi" (`mdi-link-variant`, qatorga `loading`) → POST → `${origin}/test/${token}` clipboard'ga → `notify('Havola nusxalandi', 'success')` → ro'yxat qayta yuklanadi; clipboard xato bersa `window.prompt('Havolani nusxalang', url)`. Yonida `⋮` `v-menu`: "Baho kirish (qo'lda)" → mavjud dialog. `saveRetakeGrade` dagi `console.error` olib tashlanadi (xatoni interceptor ko'rsatadi).
- [ ] **Step 2: Implement belgilar.** ExamDetailView havolalar jadvalida xodim ismi yonida `retake_of_result_id` bo'lsa, MonitoringView faol kartalar va tugaganlar jadvalida `is_retake` bo'lsa: `<v-chip size="x-small" color="warning" label class="ml-1">Qayta</v-chip>`.
- [ ] **Step 3:** `npm run build` → `✓ built`.
- [ ] **Step 4: Brauzer** (Playwright, `channel: 'chrome'`, operator `urgench_op`, 1400px va 390px): qoniqarsiz natijali xodim ro'yxatda "Havola yo'q" → "Test havolasi" → "Havola nusxalandi", holat "Kutilmoqda"; havolani yangi sahifada ochib yiqiladigan javoblar bilan topshirish → ro'yxatda yangi natija "Havola yo'q" bilan; yana havola → to'g'ri javoblar → ro'yxatdan chiqadi, imtihon sahifasida yangi natija va sertifikat, havolalar jadvalida "Qayta"; Monitoring tugaganlarda "Qayta"; `⋮` → "Baho kirish (qo'lda)" dialogi ochiladi; clipboard ruxsati yo'q kontekstda prompt chiqadi; konsolda xato yo'q. Vaqtinchalik ma'lumot tozalanadi.
- [ ] **Step 5: Commit** — `feat(retakes): Qayta topshirish sahifasida test havolasi va holati`.
