# Test nazorati — ID bilan kirish, kamera va ekran kuzatuvi — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** O'quvchi umumiy `/imtihon` sahifasida ID yozib testga kiradi. Nazorat yoqilgan imtihonda test kamera, selfi, butun ekranni ulashish va to'liq ekran tekshiruvidan keyin boshlanadi. Test davomida hodisalar va suratlar yig'iladi, Monitoring ularni ko'rsatadi. Operator bitta sessiyada nazoratni pasaytira oladi.

**Architecture:**
- **ID:** tokenga almashtiriladi, mavjud `/test/{token}` sahifasi va ochiq API'lar o'zgarmaydi.
- **Server:** yangi `exam_session_events` va `exam_session_snapshots` jadvallari, `exam_types.proctoring` darajasi, sessiyaga ko'chiriladigan amaldagi daraja.
- **Brauzer:** sof JS modullari (navbatlar, yuz va fokus kuzatuvchilari) `node:test` bilan tekshiriladi. Media qatlami va `useProctoring` composable'i ularni test sahifasiga ulaydi.
- **Yuz aniqlash:** MediaPipe brauzerda, fayllar o'z domenimizdan.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, Vue 3 + Vuetify 3, `@mediapipe/tasks-vision`, Docker (dev).

**Spec:** `docs/superpowers/specs/2026-12-23-test-nazorati-design.md`

## Global Constraints

- **Ish joyi va asos:**
  - Worktree: `/home/sdev/Projects/muhofaza.urtg.uz/.claude/worktrees/test-nazorati`.
  - Branch `feature/test-nazorati`, `feature/ux-tuzatishlar` (594698a) ustida. `main` ga u tarmoqdan keyin qo'shiladi.
- **Backend testlari alohida bazada** (boshqa worktree'lar `muhofaza_test` ni ishlatadi):
  - `/tmp/claude-1000/s/333392787456/scratchpad/artisan-test.sh [--filter X]` → `DB_DATABASE=muhofaza_test_nazorati`.
  - Skript va baza Task 1, Step 0 da yaratiladi.
  - Har task oxirida **butun** to'plam yashil bo'lishi shart.
- **Frontend:** `cd frontend/muhofaza && npm test` (`node --test`) va `npm run build` → `✓ built`.
- **Migratsiya nomlari:** `2026_12_23_2000NN_*` (boshqa tarmoqlardagi `2026_12_23_*` bilan to'qnashmasin).
- **Darajalar:** `none` < `screen` < `screen_camera`.
  - Ekran nomlari: "Yo'q", "Ekran", "Ekran va kamera".
  - Sozlama nomi: "Test nazorati".
- **ID:**
  - Alifbo `ABCDEFGHJKMNPQRSTUVWXYZ23456789`, 8 belgi.
  - Ko'rsatish shakli `XXXX-XXXX`.
  - Normallashtirish: katta harf, bo'shliq va `-` olib tashlanadi.
- **Cheklovlar:**
  - Noto'g'ri ID: `{ip}|{X-Device-Id}` bo'yicha 60 s da 5 ta, `{ip}` bo'yicha 600 s da 50 ta. Faqat 404 sanaladi.
  - Suratlar: token bo'yicha 20 so'rov/daqiqa.
  - Hodisalar: token bo'yicha 60 so'rov/daqiqa.
  - Surat ≤ 400 KB, faqat jpeg. Hodisalar so'rovda ≤ 50 ta, `age_ms` 0…600000 ga qisiladi.
- **Server xabarlari (aynan):**
  - "ID topilmadi. Tekshirib, qayta yozing" (404)
  - "Ko'p marta noto'g'ri yozildi. 1 daqiqadan keyin urinib ko'ring" (429)
  - "Avval kamera orqali suratga tushing"
  - "Bu testda nazorat yoqilmagan"
  - "Bu testda kamera nazorati yoqilmagan"
  - "Selfi faqat test boshlanishidan oldin olinadi"
  - "Test boshlanmagan yoki yakunlangan" (mavjud)
  - "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi"
  - "Nazoratni faqat pasaytirish mumkin"
  - "Rasm yo'q"
- **Hodisa turlari:**
  - Mijozdan keladi (`Proctoring::CLIENT_EVENT_TYPES`): `tab_hidden`, `window_blur`, `fullscreen_exit`, `screen_share_ended`, `camera_ended`, `face_missing`, `multiple_faces`, `second_monitor`, `copy_attempt`, `detector_unavailable`.
  - Faqat server yozadi: `resumed`, `device_changed`, `ip_changed`, `proctoring_lowered`.
  - Qoidabuzarlik (`Proctoring::VIOLATION_TYPES`): hammasi, `detector_unavailable`, `resumed` va `proctoring_lowered` dan tashqari.
- **Suratlar:**
  - Saqlanadi: `local` disk, `proctoring/{session_id}/{kind}-{ulid}.jpg`.
  - Muddat: `config('proctoring.retention_days')` ← `PROCTORING_RETENTION_DAYS`, standart 90.
- **Mijoz parametrlari:**
  - Kamera 480×360, 5 kadr/s.
  - Kamera surati tasodifiy 45–60 s da bir. Ekran surati 60 s da bir va fokus yo'qolgandan 1000 ms keyin.
  - Ekran surati eni ≤ 1280, JPEG sifati 0.6.
  - Yuz tekshiruvi 2000 ms da bir. `face_missing` 6000 ms dan, `multiple_faces` 2000 ms dan.
  - Hodisalar 5000 ms da bir to'planib yuboriladi. Daraja so'rovi 5000 ms da bir.
- **`X-Device-Id`:** `localStorage['mm_device_id']` dagi `crypto.randomUUID()`, barcha ochiq so'rovlarga qo'shiladi.
- **Commit:** `feat(test-nazorati): …` / `docs(test-nazorati): …`, oxirida `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Fayllar yo'li bilan qo'shiladi (`git add -- <fayllar>`).

## Review Focus

1. **Butun sinf bitta IP orqali chiqadi.** Bir o'quvchining xatosi yoki suratlari boshqalarni 429 ga tushirmasligi kerak.
   - Task 2: muvaffaqiyatli urinishlar sanalmaydi, IP cheklovi 50 ta.
   - Task 4: suratlar cheklovi token bo'yicha.
2. **Test o'rtasida sahifa yangilansa yoki kompyuter almashsa,** o'quvchi davom eta oladi. Server bloklamaydi, faqat qayd qiladi.
   - Task 5: `questions` testlari.
   - Task 15: qo'lda tekshiruv.
3. **Nazorat xatosi (tarmoq, 500) javob saqlash va topshirishni buzmasligi kerak.**
   - Task 11: `uploadQueue` va `eventQueue` rad etilgan so'rovni tashqariga otmaydi, `drain` va `flush` doim tugaydi.
4. **Operator pasaytirgandan keyin yo'lda qolgan kamera surati** 422 oladi. Mijoz uni jim tashlab yuborishi kerak: qayta urinmaydi, parda va xabar chiqarmaydi.
   - Task 4: server 422.
   - Task 11: 422 qayta urinilmaydi.
5. **Sinf kompyuterlarida soat noto'g'ri bo'lishi mumkin.** Hodisa vaqti mijoz soatiga emas, `age_ms` ga tayanadi.
   - Task 5: server qisishi.
   - Task 11: `age_ms` yuborish paytida hisoblanadi.

---

### Task 1: ID — sxema va yaratish

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_200001_add_access_code_to_exam_sessions.php`
- Modify: `backend/muhofaza/app/Models/ExamSession.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/AccessCodeTest.php` (`CertificateFixtures`, `RefreshDatabase`), `backend/muhofaza/tests/Feature/Proctoring/AccessCodeMigrationTest.php` (`DatabaseMigrations`, `ScopeMigrationTest` naqshi: migratsiyani `require`, `down()`, `up()`)

**Interfaces:**
- Produces:
  - `exam_sessions.access_code` `char(8)`, unique, NOT NULL.
  - `ExamSession::ACCESS_CODE_ALPHABET`.
  - `ExamSession::newAccessCode(): string` (bazada band bo'lmagan kod).
  - `ExamSession::normalizeAccessCode(string $input): string`.
  - `booted()` → `creating`: `access_code ??= newAccessCode()`. Shu sababli **har qanday** sessiya yaratish yo'li kod oladi, jumladan qayta topshirish tarmog'idagi `newAttributes()` ham.

- [ ] **Step 0: Muhit**
  - `docker exec muhofaza-dev-mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS muhofaza_test_nazorati"`.
  - `artisan-test.sh` skripti: `docker run --rm -i --network muhofaza-dev --user $(id -u):$(id -g) -e HOME=/tmp -e DB_HOST=muhofaza-dev-mysql -e DB_USERNAME=root -e DB_PASSWORD=root -e DB_DATABASE=muhofaza_test_nazorati -v <worktree>/backend/muhofaza:/app -w /app muhofaza-dev-php php artisan test --colors=never "$@"`.
  - Worktree'da xuddi shu obraz bilan `composer install`.
  - `cd frontend/muhofaza && npm ci`.
  - To'liq backend to'plami hozir o'tishini tekshiring va natijani qayd eting.
- [ ] **Step 1: Failing tests**
  - `test_new_session_gets_access_code`: `makeSession` → `access_code` `/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/` ga mos.
  - `test_generate_returns_unique_access_codes`: 3 ishtirokchi, admin `POST /api/exam-sessions/generate` → har elementda `access_code`, 3 tasi har xil. `GET /api/exam-sessions?periodic_exam_id=` ham `access_code` qaytaradi.
  - `test_normalize_access_code`: `' k7m4-qp2x '` → `'K7M4QP2X'`.
  - `AccessCodeMigrationTest::test_up_backfills_existing_sessions`: 2 sessiya yaratiladi, `down()`, `up()` → ikkalasida yaroqli va har xil kod. `INSERT` da `access_code = NULL` → `QueryException`.
- [ ] **Step 2:** `artisan-test.sh --filter AccessCode` → FAIL.
- [ ] **Step 3: Implement.**
  - Migratsiya `up`: ustun `nullable()->after('token')` → har qatorga `ExamSession::newAccessCode()` → `unique` → `nullable(false)->change()`.
  - `down`: unique'ni olib tashlash, ustunni o'chirish.
  - `newAccessCode`: `random_int` bilan 8 belgi, `where('access_code', …)->exists()` bo'lsa qayta.
- [ ] **Step 4:** filtr → PASS; to'liq to'plam → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): sessiyalarga 8 belgili ID`.

### Task 2: `POST /api/public/exam-access`

**Files:**
- Create: `backend/muhofaza/app/Http/Controllers/Api/Public/ExamAccessController.php`
- Modify: `backend/muhofaza/routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ExamAccessTest.php`

**Interfaces:**
- Consumes: `ExamSession::normalizeAccessCode`.
- Produces:
  - `POST /api/public/exam-access` `{code}`.
  - Javoblar: `200 {token}`, `404 {message}`, `429 {message}`, `422` (`code` yo'q).

- [ ] **Step 1: Failing tests** (`X-Device-Id` sarlavhasi bilan)
  - `test_valid_code_returns_token`: kod kichik harf va `-` bilan yuboriladi (`strtolower(substr($c,0,4)).'-'.strtolower(substr($c,4))`) → 200, `token` sessiyaniki.
  - `test_completed_session_still_returns_token`: `status = completed` → 200.
  - `test_unknown_code_returns_404`: 404, `message` aynan Global Constraints'dagidek.
  - `test_five_failures_from_same_browser_are_limited`:
    - `dev-a` dan 5 ta noto'g'ri → 404.
    - 6-chi so'rov (to'g'ri kod bilan ham) → 429, aynan xabar.
    - `dev-b`, xuddi shu IP, to'g'ri kod → 200.
  - `test_successful_attempts_are_not_counted`: `dev-a` dan 10 ta to'g'ri → hammasi 200.
  - `test_ip_limit_counts_failures_across_browsers`: har birida yangi `X-Device-Id` bilan 50 ta noto'g'ri → 51-chi (yangi qurilma, to'g'ri kod) → 429.
  - `test_browser_limit_expires_after_a_minute`: 5 ta noto'g'ri, `$this->travel(61)->seconds()` → to'g'ri kod 200.
- [ ] **Step 2:** `artisan-test.sh --filter ExamAccessTest` → FAIL.
- [ ] **Step 3: Implement** `ExamAccessController::store(Request $request): JsonResponse`.
  - `RateLimiter::tooManyAttempts` avval ikkala kalit uchun tekshiriladi: `exam-access:device:{ip}|{device}` (5) va `exam-access:ip:{ip}` (50).
  - Topilmasa: `hit($deviceKey, 60)` va `hit($ipKey, 600)`.
  - `device` = sarlavhaning dastlabki 64 belgisi.
  - Marshrut ochiq guruhda, `public/leads` yonida.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): ID bo'yicha testga kirish API`.

### Task 3: Nazorat sxemasi, modellar, imtihon turi sozlamasi

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_200002_add_proctoring.php`, `backend/muhofaza/app/Support/Proctoring.php`, `backend/muhofaza/app/Models/ExamSessionEvent.php`, `backend/muhofaza/app/Models/ExamSessionSnapshot.php`
- Modify: `backend/muhofaza/app/Models/ExamSession.php`, `app/Models/ExamType.php`, `app/Http/Controllers/Api/ExamTypeController.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ProctoringSettingTest.php`

**Interfaces:**
- Produces:
  - **Sxema:**
    - `exam_types.proctoring` enum `none|screen|screen_camera`, standart `none`.
    - `exam_sessions`: `proctoring` (nullable, xuddi shu enum), `start_ip` `string(45)`, `start_user_agent` `string(255)`, `device_id` `string(64)` (hammasi nullable).
    - `exam_session_events` va `exam_session_snapshots` (spec 7.1; snapshots'da `index(exam_session_id, kind)`). Ikkalasida faqat `created_at` bor (`UPDATED_AT = null`).
  - **`App\Support\Proctoring`:**
    - `LEVELS = ['none' => 0, 'screen' => 1, 'screen_camera' => 2]`;
    - `CLIENT_EVENT_TYPES`, `VIOLATION_TYPES` (Global Constraints);
    - `rank(string $level): int`.
  - **`ExamSession`:**
    - `events(): HasMany` (`occurred_at` bo'yicha), `snapshots(): HasMany`;
    - `effectiveProctoring(): string` — `proctoring ?? periodicExam->examType->proctoring ?? 'none'`;
    - `effective_proctoring` accessor (global `$appends` ga **qo'shilmaydi**);
    - `logEvent(string $type, array $meta = []): ExamSessionEvent` (`occurred_at = now()`);
    - `remainingSeconds(): int` (boshlanmagan bo'lsa 0);
    - `isRunning(): bool` — `in_progress` va `remainingSeconds() > 0`.
    - `Public\ExamSessionController` va `MonitoringController` dagi xususiy `remainingSeconds` shu metodga o'tadi.
  - **`ExamSessionEvent`:** casts `meta` array, `occurred_at` datetime.
  - **`ExamSessionSnapshot`:** casts `taken_at` datetime.
  - **`ExamTypeController` store/update:** `'proctoring' => 'sometimes|in:none,screen,screen_camera'`.

- [ ] **Step 1: Failing tests**
  - `test_exam_type_defaults_to_none`: `POST /api/exam-types` `proctoring` siz → `ExamType::find(id)->proctoring === 'none'`.
  - `test_exam_type_saves_level`: store `screen_camera` → saqlangan. Update `screen` → saqlangan. `GET /api/exam-types` qatorida `proctoring` bor.
  - `test_exam_type_rejects_unknown_level`: `'camera'` → 422, `errors.proctoring`.
  - `test_effective_level_prefers_session_value`: tur `screen_camera`. Sessiyada `null` → `screen_camera`, `screen` → `screen`.
  - `test_remaining_seconds_and_is_running`: boshlanmagan → 0 / false. `started_at = now()->subMinutes(10)`, 30 daqiqa, `in_progress` → 1200 / true. 31 daqiqa → 0 / false.
- [ ] **Step 2:** `--filter ProctoringSettingTest` → FAIL.
- [ ] **Step 3: Implement** (Interfaces bo'yicha). Mavjud `AnswerAutosaveTest` va `MonitoringApiTest` refaktordan keyin ham o'tishi shart.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): nazorat darajasi, hodisa va surat jadvallari`.

### Task 4: Suratlar API, `show` qo'shimchalari, `start` qoidalari

**Files:**
- Create: `backend/muhofaza/app/Http/Controllers/Api/Public/ProctoringController.php`
- Modify: `backend/muhofaza/app/Http/Controllers/Api/Public/ExamSessionController.php`, `backend/muhofaza/routes/api.php`, `backend/muhofaza/app/Providers/AppServiceProvider.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ProctoringSnapshotTest.php`, `backend/muhofaza/tests/Feature/Proctoring/ProctoringStartTest.php` (`Storage::fake('local')`)

**Interfaces:**
- Consumes: Task 3 (`effectiveProctoring`, `isRunning`, `snapshots`).
- Produces:
  - **Suratlar:** `POST /api/public/exam-sessions/{token}/snapshots`, multipart `kind`, `trigger`, `image` → `201 {id}`. `ProctoringController::snapshot(Request $request, string $token)`.
  - **Cheklovchilar:** `RateLimiter::for('proctoring-snapshots', …)` — `Limit::perMinute(20)->by('snap:'.$request->route('token'))`. `proctoring-events` (Task 5 uchun) — 60, `'ev:'.token`. Marshrutda `throttle:proctoring-snapshots`.
  - **`GET …/{token}`** javobiga: `proctoring` (amaldagi), `employee_position`, `client_organization_name`, `has_selfie`.
  - **`start(Request $request, $token)`:**
    - `screen_camera` va selfi yo'q bo'lsa → 422 "Avval kamera orqali suratga tushing". Savollar tanlanishidan **oldin** tekshiriladi.
    - Yangilashga qo'shiladi: `proctoring = $session->proctoring ?? $level`, `start_ip`, `start_user_agent` (255), `device_id` (`X-Device-Id`, 64, bo'sh bo'lsa `null`).

- [ ] **Step 1: Failing tests**
  - `ProctoringSnapshotTest`:
    - `test_selfie_before_start_replaces_previous`: `screen_camera`, 2 ta selfi → 1 qator, birinchi fayl yo'q, ikkinchisi bor; `show` → `has_selfie: true`.
    - `test_selfie_rejected_after_start` → 422 "Selfi faqat test boshlanishidan oldin olinadi".
    - `test_camera_kinds_rejected_when_level_is_screen` → 422 "Bu testda kamera nazorati yoqilmagan".
    - `test_snapshots_rejected_when_level_is_none` → 422 "Bu testda nazorat yoqilmagan".
    - `test_screen_snapshot_saved_while_running` → 201, fayl `proctoring/{id}/screen-` bilan boshlanadi, `size_bytes > 0`.
    - `test_snapshot_rejected_after_deadline` (`travel(31)->minutes()`) → 422 "Test boshlanmagan yoki yakunlangan".
    - `test_image_over_400kb_rejected`: `UploadedFile::fake()->image('a.jpg')->size(401)` → 422. Png → 422.
    - `test_snapshot_limit_is_per_token`: bitta tokenga 20 ta → 201, 21-chi → 429. Boshqa sessiya tokeni, shu IP → 201.
  - `ProctoringStartTest`:
    - `test_start_requires_selfie_for_camera_level`: selfisiz → 422 aynan xabar, savollar yaratilmagan. Selfidan keyin → 200.
    - `test_start_copies_level_and_records_client`: tur `screen`, sarlavhalar `X-Device-Id: dev-1`, `User-Agent: UA-test` → `proctoring 'screen'`, `device_id 'dev-1'`, `start_user_agent 'UA-test'`, `start_ip '127.0.0.1'`.
    - `test_start_keeps_level_lowered_before_start`: tur `screen_camera`, sessiya `proctoring = 'screen'` → selfisiz 200, `proctoring` `screen` qoladi.
    - `test_type_change_does_not_affect_started_session`: boshlangach tur `none` ga o'zgartiriladi → `show.proctoring === 'screen'`.
    - `test_show_returns_proctoring_fields`: `employee_position 'Muhandis'` (fixture), `client_organization_name null`, `has_selfie false`.
- [ ] **Step 2:** `--filter 'ProctoringSnapshotTest|ProctoringStartTest'` → FAIL.
- [ ] **Step 3: Implement.**
  - **Tartib:** daraja `none` → kamera turi va daraja → holat (`selfie` faqat `pending`, `camera` va `screen` faqat `isRunning()`).
  - **Validatsiya:** `kind in:selfie,camera,screen`, `trigger in:selfie,periodic,event,blur`, `image required|file|mimes:jpg,jpeg|max:400`.
  - **Saqlash:** `Storage::disk('local')->putFileAs("proctoring/{$id}", $file, "{$kind}-".Str::ulid().'.jpg')`. Yangi selfida eskisining fayli va qatori o'chiriladi.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): suratlar API, selfi talabi va boshlash ma'lumotlari`.

### Task 5: Hodisalar API va qayta ochilishdagi server hodisalari

**Files:**
- Modify: `backend/muhofaza/app/Http/Controllers/Api/Public/ProctoringController.php`, `app/Http/Controllers/Api/Public/ExamSessionController.php` (`questions`), `routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ProctoringEventsTest.php`

**Interfaces:**
- Consumes: Task 3 (`Proctoring::CLIENT_EVENT_TYPES`, `logEvent`, `isRunning`), Task 4 (`proctoring-events` cheklovchisi).
- Produces:
  - **Hodisalar:** `POST /api/public/exam-sessions/{token}/events` `{events: [{type, age_ms, meta?}]}` → `200 {saved: int, proctoring: string}`. `ProctoringController::events(Request $request, string $token)`.
  - **`questions($token)`** (faqat `in_progress` va amaldagi daraja `none` bo'lmasa):
    - doim `resumed {ip, user_agent}`;
    - `device_id` bor va sarlavhadagidan farq qilsa — `device_changed {ip, user_agent}`;
    - IP `start_ip` dan farq qilsa — `ip_changed {ip, user_agent}`.

- [ ] **Step 1: Failing tests** (`Carbon::setTestNow('2026-12-23 10:00:00')`)
  - `test_events_saved_with_server_time_minus_age`: `{type: tab_hidden, age_ms: 5000, meta: {duration_ms: 3000}}` → `occurred_at` `09:59:55`, `meta.duration_ms 3000`, javob `{saved: 1, proctoring: 'screen'}`.
  - `test_age_is_clamped_to_ten_minutes`: `age_ms 3600000` → `09:50:00`. `age_ms -5` → 422.
  - `test_server_only_types_rejected`: `device_changed` → 422.
  - `test_more_than_50_events_rejected`: 51 ta → 422.
  - `test_meta_over_1kb_rejected`: `meta` JSON 1024 baytdan katta → 422.
  - `test_events_rejected_when_not_running_or_none`: `pending` → 422 "Test boshlanmagan yoki yakunlangan". `none` → 422 "Bu testda nazorat yoqilmagan".
  - `test_response_reports_current_level`: sessiya `screen_camera` → `screen` ga o'zgartiriladi → javob `proctoring: 'screen'`.
  - `test_resume_from_other_device_and_ip_logs_events`: `X-Device-Id: dev-1` bilan start; `GET questions` `dev-2` va `withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])` bilan → `resumed`, `device_changed`, `ip_changed` bor, `meta.ip === '10.0.0.9'`. Javob 200 (bloklanmaydi).
  - `test_resume_same_device_logs_only_resumed`.
  - `test_resume_without_proctoring_logs_nothing`: daraja `none` → hodisa yo'q.
- [ ] **Step 2:** `--filter ProctoringEventsTest` → FAIL.
- [ ] **Step 3: Implement.**
  - **Validatsiya:** `events required|array|max:50`, `events.*.type in:` + `CLIENT_EVENT_TYPES`, `events.*.age_ms required|integer|min:0`, `events.*.meta nullable|array`. Meta hajmi `strlen(json_encode)` bilan tekshiriladi.
  - **Vaqt:** `occurred_at = now()->subMilliseconds(min(age_ms, 600000))`.
  - **Yozish:** bitta `insert`.
  - **Marshrut:** `throttle:proctoring-events`.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): hodisalar API, qayta ochilish va qurilma almashuvi`.

### Task 6: Operator nazoratni pasaytiradi

**Files:**
- Modify: `backend/muhofaza/app/Http/Controllers/Api/ExamSessionController.php`, `backend/muhofaza/routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/LowerProctoringTest.php`

**Interfaces:**
- Consumes: Task 3 (`Proctoring::rank`, `effectiveProctoring`, `isRunning`, `logEvent`).
- Produces:
  - `POST /api/exam-sessions/{id}/proctoring` `{level}` → `200 {id, proctoring}`. Marshrut `deny.auditor` guruhida, `ExamSessionController::lowerProctoring(Request $request, $id)`.
  - `GET /api/exam-sessions` har elementida `effective_proctoring` (`with('employee', 'periodicExam.examType')` va `append`).

- [ ] **Step 1: Failing tests**
  - `test_operator_lowers_running_session`:
    - operator, o'z tashkiloti, `screen_camera`, boshlangan sessiya, `screen` → 200;
    - `proctoring 'screen'`;
    - hodisa `proctoring_lowered`, `meta = {from: 'screen_camera', to: 'screen', user_id, user_name}`.
  - `test_lowering_pending_session`: `pending`, `screen` → `none` → 200, `proctoring 'none'`.
  - `test_cannot_raise_or_keep_level`: `screen` → `screen_camera` va `screen` → `screen`: ikkalasi 422 "Nazoratni faqat pasaytirish mumkin".
  - `test_rejected_for_finished_session`: `completed` va muddati o'tgan `in_progress` → 422 "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi".
  - `test_auditor_and_foreign_operator_forbidden`: auditor → 403. Boshqa tashkilot operatori → 403.
  - `test_index_includes_effective_level_and_code`: `GET /api/exam-sessions` → `effective_proctoring`, `access_code`.
- [ ] **Step 2:** `--filter LowerProctoringTest` → FAIL.
- [ ] **Step 3: Implement.** Tartib:
  - `OrgScope::authorize`;
  - `level in:none,screen,screen_camera`;
  - holat: `pending` yoki `isRunning()`;
  - `rank(level) < rank(effective)`;
  - yangilash va hodisa.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): operator bitta sessiyada nazoratni pasaytiradi`.

### Task 7: Monitoring API qo'shimchalari

**Files:**
- Modify: `backend/muhofaza/app/Http/Controllers/Api/MonitoringController.php`, `backend/muhofaza/routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ProctoringMonitoringTest.php` (`MonitoringApiTest` naqshi)

**Interfaces:**
- Consumes: Task 3 (`events`, `snapshots`, `VIOLATION_TYPES`, `effectiveProctoring`).
- Produces:
  - **`active`:** har qatorda `proctoring`, `violations` (int), `screen_stale` (bool).
    - `screen_stale` = daraja `none` emas va `max(snapshots kind=screen taken_at) ?? started_at` 3 daqiqadan eski.
    - Agregat qiymat mavjud `isoUtc` dagidek `Carbon::parse($v, config('app.timezone'))` bilan o'qiladi.
  - **`finished`:** `proctoring`, `violations`.
  - **`show`:** `proctoring`, `start_ip`, `start_user_agent`, `events: [{type, occurred_at, meta}]`, `snapshots: [{id, kind, trigger, taken_at}]`, `has_employee_photo`.
    - `has_employee_photo` = `photo_path` atributi bor va fayl `local` diskda mavjud. Ustun hali yo'q tarmoqda `getAttribute` `null` qaytaradi.
  - **`GET monitoring/sessions/{id}/snapshots/{snapshotId}`** → `image/jpeg`, `Cache-Control: private, max-age=86400`. Boshqa sessiyaning surati yoki fayl yo'q bo'lsa — 404.
  - **`GET monitoring/sessions/{id}/employee-photo`** → rasm, yo'q bo'lsa 404 "Rasm yo'q".
  - Ikkalasi `MonitoringController` da, mavjud `authorizeSession` bilan.

- [ ] **Step 1: Failing tests**
  - `test_active_reports_level_and_violations`: `tab_hidden` ×2, `resumed`, `proctoring_lowered`, `detector_unavailable` → `violations 2`, `proctoring 'screen'`.
  - `test_screen_stale`:
    - `screen`, boshlangan 4 daqiqa oldin, ekran surati yo'q → `true`;
    - 1 daqiqa oldingi ekran surati qo'shilgach → `false`;
    - 2 daqiqa oldin boshlangan, surat yo'q → `false`;
    - daraja `none` → `false`.
  - `test_finished_includes_violations`.
  - `test_show_includes_events_snapshots_and_client`: hodisalar vaqt tartibida. `start_ip '127.0.0.1'`. `has_employee_photo false`.
  - `test_snapshot_image_access`:
    - shu tashkilot auditori → 200, `Content-Type image/jpeg`;
    - boshqa tashkilot auditori → 403;
    - boshqa sessiya surati shu sessiya URL'i bilan → 404.
  - `test_employee_photo_404_when_absent` → 404 "Rasm yo'q".
- [ ] **Step 2:** `--filter ProctoringMonitoringTest` → FAIL.
- [ ] **Step 3: Implement.**
  - `withCount(['events as violations' => fn ($q) => $q->whereIn('type', Proctoring::VIOLATION_TYPES)])`.
  - `withMax(['snapshots as last_screen_at' => fn ($q) => $q->where('kind', 'screen')], 'taken_at')`.
  - `with('periodicExam.examType')`.
  - Fayl `Storage::disk('local')->response(...)` bilan beriladi.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS (`MonitoringApiTest` ham).
- [ ] **Step 5: Commit** — `feat(test-nazorati): Monitoring API — qoidabuzarliklar, hodisalar, suratlar`.

### Task 8: Fayllarni tozalash va saqlash muddati

**Files:**
- Create: `backend/muhofaza/app/Console/Commands/PruneProctoringSnapshots.php`, `backend/muhofaza/config/proctoring.php`
- Modify: `backend/muhofaza/app/Models/ExamSession.php`, `backend/muhofaza/routes/console.php`, `backend/muhofaza/.env.example`
- Test: `backend/muhofaza/tests/Feature/Proctoring/ProctoringPruneTest.php`

**Interfaces:**
- Produces:
  - **Konfiguratsiya:** `config('proctoring.retention_days')` = `(int) env('PROCTORING_RETENTION_DAYS', 90)`.
  - **Buyruq `proctoring:prune`** (chiqishi: `O'chirildi: N surat`) quyidagilarni o'chiradi:
    - `taken_at` muddatdan eski suratlar (fayl va qator);
    - fayli yo'q qatorlar;
    - mavjud sessiya papkasidagi qatori yo'q fayllar;
    - sessiyasi yo'q `proctoring/{id}` papkalari. `generate()` dagi ommaviy `delete()` model hodisasini chaqirmaydi, shuning uchun bu kerak.
  - **`ExamSession` `deleting` hook:** `deleteDirectory("proctoring/{$id}")`.
  - **Jadval:** `Schedule::command('proctoring:prune')->dailyAt('03:00')->timezone('Asia/Tashkent')`.

- [ ] **Step 1: Failing tests** (`Storage::fake('local')`)
  - `test_prunes_snapshots_older_than_retention`: 91 kunlik surat → qator va fayl yo'q. 89 kunlik → qoladi.
  - `test_uses_configured_days`: `config(['proctoring.retention_days' => 30])`, 31 kunlik → o'chadi.
  - `test_removes_orphans`: fayli yo'q qator, qatori yo'q fayl, o'chirilgan sessiya papkasi → hammasi yo'q. Tirik sessiyaning fayli qoladi.
  - `test_destroying_pending_session_deletes_files`: selfi bilan `DELETE /api/exam-sessions/{id}` → `proctoring/{id}` yo'q.
  - `test_prune_is_scheduled_daily`: `exams:check-notifications` jadval testi (`tests/Feature/Notifications/ScheduleTest.php`) naqshi bilan `0 3 * * *` va `Asia/Tashkent`.
- [ ] **Step 2:** `--filter ProctoringPruneTest` → FAIL.
- [ ] **Step 3: Implement** (Interfaces bo'yicha). Qatorlar 200 talab bo'laklarda (`chunkById(200)`) o'chiriladi.
- [ ] **Step 4:** filtr → PASS; to'liq → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): suratlarni 90 kundan keyin o'chirish`.

### Task 9: O'quvchi: `/imtihon` sahifasi va kirish ekrani

**Files:**
- Create: `frontend/muhofaza/src/utils/accessCode.js` (+ `accessCode.test.js`), `frontend/muhofaza/src/utils/deviceId.js` (+ `deviceId.test.js`), `frontend/muhofaza/src/services/publicApi.js`, `frontend/muhofaza/src/views/public/ExamAccessView.vue`
- Modify: `frontend/muhofaza/src/router/index.js`, `frontend/muhofaza/src/views/public/TestSessionView.vue`, `frontend/muhofaza/package.json` (`"test": "node --test"`)

**Interfaces:**
- Consumes: Task 2 (`POST /public/exam-access`), Task 4 (`show` maydonlari).
- Produces:
  - **`accessCode.js`:**
    - `ACCESS_CODE_ALPHABET`;
    - `normalizeAccessCode(input: string): string`;
    - `formatAccessCode(code: string): string` (`'K7M4QP2X'` → `'K7M4-QP2X'`; 4 belgigacha chiziqsiz);
    - `isCompleteAccessCode(input: string): boolean`.
  - **`deviceId.js`:** `getDeviceId(storage = globalThis.localStorage): string` (kalit `mm_device_id`).
  - **`publicApi.js`:**
    - default `publicApi` axios instance (`baseURL` hozir `TestSessionView` dagidek);
    - request interceptor `X-Device-Id` qo'shadi;
    - `publicBaseUrl` eksporti (sertifikat havolasi uchun).

- [ ] **Step 1: Failing tests** (`node:test`)
  - `normalizeAccessCode(' k7m4-qp2x ') === 'K7M4QP2X'`.
  - `formatAccessCode('K7M4QP2X') === 'K7M4-QP2X'`, `formatAccessCode('K7M') === 'K7M'`.
  - `isCompleteAccessCode('k7m4-qp2x') === true`. `'K7M4QP2'` → false. `'K7M4QP20'` → false (`0` alifboda yo'q).
  - `getDeviceId(fakeStorage)` ikki marta → bir xil qiymat. Yangi `fakeStorage` → boshqa qiymat.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3: Implement.**
  - **`ExamAccessView`** (marshrut `/imtihon`, loginsiz):
    - sarlavha "Imtihonga kirish";
    - maydon "Imtihon ID si", yozilganda `formatAccessCode` bilan ko'rsatiladi;
    - "Davom etish" tugmasi faqat `isCompleteAccessCode` bo'lsa faol;
    - xato bo'lsa server `message` i `v-alert` da chiqadi (ochiq API'da global ushlagich yo'q);
    - muvaffaqiyatda `router.push('/test/' + token)`.
  - **`TestSessionView`:**
    - `publicApi` ga o'tadi;
    - kirish ekranida `employee_position` va `client_organization_name` qatorlari (bor bo'lsa).
- [ ] **Step 4:** `npm test` → PASS; `npm run build` → `✓ built`.
- [ ] **Step 5: Commit** — `feat(test-nazorati): /imtihon sahifasi, qurilma ID si`.

### Task 10: Operator: sozlama, ID ustuni, chop etish, pasaytirish tugmasi

**Files:**
- Create: `frontend/muhofaza/src/proctoring/levels.js` (+ `levels.test.js`), `frontend/muhofaza/src/components/proctoring/LowerProctoringButton.vue`, `frontend/muhofaza/src/components/exams/AccessCodePrintSheet.vue`
- Modify: `frontend/muhofaza/src/views/exams/ExamTypesView.vue`, `frontend/muhofaza/src/views/exams/ExamDetailView.vue`

**Interfaces:**
- Consumes: Task 3 (`exam_types.proctoring`), Task 6 (`POST /exam-sessions/{id}/proctoring`, `effective_proctoring`), Task 9 (`formatAccessCode`).
- Produces:
  - **`levels.js`:**
    - `LEVELS = ['none','screen','screen_camera']`;
    - `LEVEL_LABELS`;
    - `lowerLevels(level): string[]`;
    - `needsScreen(level): boolean`, `needsCamera(level): boolean`.
  - **`LowerProctoringButton.vue`:**
    - props `sessionId: number`, `level: string`, `employeeName: string`; emit `lowered(level)`;
    - menyu `lowerLevels`, keyin tasdiqlash: "{employeeName} uchun nazorat «{label}» ga pasaytiriladi. Bu hodisalarda qayd etiladi.";
    - muvaffaqiyatda `notify('Nazorat pasaytirildi', 'success')`.
  - **`AccessCodePrintSheet.vue`:** props `sessions`, `examTitle`. Faqat `@media print` da ko'rinadi.

- [ ] **Step 1: Failing tests:**
  - `lowerLevels('screen_camera')` → `['screen','none']`, `lowerLevels('screen')` → `['none']`, `lowerLevels('none')` → `[]`;
  - `needsCamera('screen') === false`, `needsScreen('screen') === true`.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3: Implement.**
  - **`ExamTypesView`:** formada "Test nazorati" `v-select` (`LEVEL_LABELS`), standart `none`, tahrirda mavjud qiymat.
  - **`ExamDetailView`, "Onlayn test havolalari":**
    - "ID" ustuni: `formatAccessCode`, monoshrift, nusxalash → `notify('ID nusxalandi', 'success')`;
    - "Nazorat" ustuni: `LEVEL_LABELS[effective_proctoring]` chipi, `pending`/`in_progress` va daraja `none` bo'lmasa `LowerProctoringButton`; `lowered` → `fetchSessions()`;
    - sarlavhada "ID larni chop etish" tugmasi → `window.print()`.
  - **Chop etish varag'i:**
    - har o'quvchiga kesish chizig'i (`dashed`) bilan bo'lak: F.I.Sh., ID (katta), imtihon nomi, `${location.host}/imtihon`;
    - ilovaning qolgan qismi `@media print` da yashiriladi.
- [ ] **Step 4:** `npm test` → PASS; `npm run build` → `✓ built`.
- [ ] **Step 5: Commit** — `feat(test-nazorati): operator — nazorat sozlamasi, ID lar va pasaytirish`.

### Task 11: Nazorat yadrosi (sof JS)

**Files:**
- Create (har biriga `*.test.js`): `frontend/muhofaza/src/proctoring/eventQueue.js`, `frontend/muhofaza/src/proctoring/uploadQueue.js`, `frontend/muhofaza/src/proctoring/faceTracker.js`, `frontend/muhofaza/src/proctoring/focusTracker.js`

**Interfaces:**
- Produces (brauzer API'siz, vaqt parametr orqali beriladi):
  - **`createEventQueue({ send, onLevel = () => {}, now = Date.now, flushMs = 5000, maxQueued = 500 })` → `{ push(type, meta = {}, { at, urgent = false } = {}), flush(): Promise<void>, start(), stop(): Promise<void> }`.**
    - `send(body)` → `Promise<{ saved, proctoring }>`, `body = { events: [{ type, age_ms: now() - at, meta }] }`, ≤ 50 ta.
    - Rad etilsa, hodisalar navbat boshiga qaytadi. `maxQueued` dan oshsa, eng eskisi tashlanadi.
    - `flush` hech qachon reject qilmaydi.
  - **`createUploadQueue({ upload, maxRetries = 3, maxPending = 10, wait = ms => new Promise(r => setTimeout(r, ms)) })` → `{ add(item), drain(): Promise<void> }`.**
    - Ketma-ket yuklaydi, xatoda 3 martagacha qayta urinadi, keyin tashlab yuboradi.
    - `error.response?.status === 422` qayta urinilmaydi.
    - `maxPending` dan oshsa, eng eskisi tashlanadi.
    - `drain` hech qachon reject qilmaydi.
  - **`createFaceTracker({ onStart(type, meta), onEnd(type, meta, startedAt) })` → `{ update(faceCount, nowMs), finish(nowMs) }`.**
    - `face_missing`: 0 yuz uzluksiz ≥ 6000 ms bo'lsa `onStart`. Yuz qaytganda `onEnd(..., {duration_ms}, startedAt)`, davomiylik birinchi yuzsiz kadrdan hisoblanadi.
    - `multiple_faces`: ≥ 2 yuz ≥ 2000 ms bo'lsa `onStart(..., {count})`, `onEnd` da `{count: max, duration_ms}`.
    - Har epizodga bitta juft. `finish` ochiq epizodlarni yopadi.
  - **`createFocusTracker({ onEvent(type, meta, at), onBlurStart() })` → `{ hidden(now), visible(now), blur(now), focus(now) }`.**
    - `visible` da `tab_hidden {duration_ms}`.
    - `focus` da `window_blur {duration_ms}`, agar oraliqda `hidden` bo'lmagan bo'lsa.
    - `blur` da `onBlurStart()`.

- [ ] **Step 1: Failing tests** (soxta `now`, `send`, `upload`)
  - **eventQueue:**
    - 120 ta `push` → `flush` 3 ta `send` (50, 50, 20);
    - `push` `now=1000` da, `flush` `now=6000` da → `age_ms 5000`;
    - `at: 500` berilsa → `age_ms 5500`;
    - `send` reject → `flush` resolve bo'ladi, keyingi `flush` o'sha hodisalarni yuboradi;
    - `urgent` → `flush` kutmasdan `send`;
    - javob `{proctoring: 'screen'}` → `onLevel('screen')`;
    - 501-chi `push` eng eskisini tashlaydi.
  - **uploadQueue:**
    - 2 marta 500, keyin muvaffaqiyat → `upload` 3 marta chaqirilgan;
    - doim 500 → 4 chaqiriq (1 + 3), `drain` resolve;
    - 422 → 1 chaqiriq;
    - 11 ta kutayotgan → birinchisi tashlangan.
  - **faceTracker:**
    - 0 yuz 5000 ms → hech narsa;
    - 6000 ms → `onStart('face_missing')` bir marta;
    - 10000 ms da yuz → `onEnd('face_missing', {duration_ms: 10000}, 0)`;
    - 4 s yuzsiz, 1 kadr yuz, 4 s yuzsiz → hodisa yo'q;
    - 2 yuz 2000 ms → `onStart('multiple_faces', {count: 2})`;
    - ochiq epizod → `finish` `onEnd` ni chaqiradi.
  - **focusTracker:**
    - `hidden(0)`, `visible(3000)` → `tab_hidden {duration_ms: 3000}`, `at 0`;
    - `blur(0)`, `focus(2000)` → `window_blur {duration_ms: 2000}`;
    - `blur`, `hidden`, `visible`, `focus` → faqat `tab_hidden`;
    - `blur` → `onBlurStart` chaqirilgan.
- [ ] **Step 2:** `npm test` → FAIL.
- [ ] **Step 3: Implement** (Interfaces bo'yicha).
- [ ] **Step 4:** `npm test` → PASS.
- [ ] **Step 5: Commit** — `feat(test-nazorati): hodisa va surat navbatlari, yuz va fokus kuzatuvchilari`.

### Task 12: Media qatlami, MediaPipe va tekshiruv ekrani

**Files:**
- Create: `frontend/muhofaza/src/proctoring/media.js`, `frontend/muhofaza/src/proctoring/faceDetector.js`, `frontend/muhofaza/src/components/proctoring/ProctorCheck.vue`, `frontend/muhofaza/scripts/copy-mediapipe.mjs`, `frontend/muhofaza/public/mediapipe/blaze_face_short_range.tflite`
- Modify: `frontend/muhofaza/package.json`, `frontend/muhofaza/.gitignore` (`public/mediapipe/wasm/`), `frontend/muhofaza/src/views/public/TestSessionView.vue`, `nginx/default.conf` (`gzip_types` ga `application/wasm`)

**Interfaces:**
- Consumes: Task 4 (selfi yuklash, `has_selfie`, `proctoring`), Task 9 (`publicApi`), Task 10 (`needsCamera`, `needsScreen`).
- Produces:
  - **`media.js`:**
    - `supportsScreenCapture(): boolean`;
    - `openCamera(): Promise<MediaStream>` (480×360, 5 fps, ovozsiz);
    - `openScreen(): Promise<MediaStream>` (spec 5-bo'lim parametrlari; `displaySurface !== 'monitor'` bo'lsa treklarni to'xtatib `Error('NOT_MONITOR')`);
    - `hasSecondMonitor(): boolean | null`;
    - `captureFrame(video, { maxWidth, quality = 0.6 }): Promise<Blob>`;
    - `enterFullscreen(): Promise<void>`, `isFullscreen(): boolean`.
  - **`faceDetector.js`:** `loadFaceDetector(): Promise<{ count(video, nowMs): number, close() }>`. Birinchi chaqiriqdagi va'da modul ichida saqlanadi: keyingi chaqiriqlar o'shani qaytaradi. Rad etilsa saqlanmaydi, keyingi chaqiriq qayta urinadi.
    - `@mediapipe/tasks-vision` dinamik import qilinadi.
    - `FilesetResolver.forVisionTasks('/mediapipe/wasm')`, `FaceDetector.createFromOptions(..., { baseOptions: { modelAssetPath: '/mediapipe/blaze_face_short_range.tflite', delegate: 'CPU' }, runningMode: 'VIDEO' })`.
  - **`ProctorCheck.vue`:** props `level`, `token`, `hasSelfie`.
    - emit `start({ camera: MediaStream | null, screen: MediaStream })` — "Testni boshlash" bosilganda, `enterFullscreen()` dan keyin.
    - `screen_camera` da ochilishi bilan `loadFaceDetector()` ni chaqiradi (oldindan yuklash, natijasi kutilmaydi).

- [ ] **Step 1: Bog'liqlik va fayllar.**
  - `npm install @mediapipe/tasks-vision` (aniq versiya qotiriladi).
  - `copy-mediapipe.mjs` `node_modules/@mediapipe/tasks-vision/wasm/*` → `public/mediapipe/wasm/`. `predev` va `prebuild` shuni chaqiradi.
  - Model faylini yuklab olib commit qiling: `curl -fL -o public/mediapipe/blaze_face_short_range.tflite https://storage.googleapis.com/mediapipe-models/face_detector/blaze_face_short_range/float16/1/blaze_face_short_range.tflite`. Hajmi > 100 KB bo'lishi kerak.
- [ ] **Step 2: Tekshiruv ekrani.** `TestSessionView` `pending` da: `proctoring !== 'none'` bo'lsa, oddiy tugma o'rniga `ProctorCheck` chiqadi. Qadamlar va matnlar (spec 5-bo'lim) aynan:
  - rozilik: "Test davomida kamera va ekraningiz suratga olinadi. Suratlar 90 kun saqlanadi. Roziman.";
  - kamera: "Suratga tushish" / "Qayta olish";
  - xatolar:
    - "Kamera topilmadi. Nazoratchiga murojaat qiling" (`NotFoundError`);
    - "Kameraga ruxsat berilmadi. Ruxsat bermasangiz test boshlanmaydi" (`NotAllowedError`);
    - "Butun ekranni tanlang" (`NOT_MONITOR`);
    - "Ekranni ulashishga ruxsat berilmadi. Ruxsat bermasangiz test boshlanmaydi";
    - "Bu imtihonni Chrome yoki Edge brauzerida oching";
    - "Ikkinchi monitor ulangan — uzing" + "Qayta tekshirish".
  - "Testni boshlash" faqat hammasi ✓ bo'lganda faol.
  - Tekshiruv ekrani ochiq turganda sahifa har 5000 ms `GET show` qiladi. `proctoring` o'zgarsa, qadamlar qayta hisoblanadi (operator pasaytirishi, spec 6.1).
  - Server 422 "Avval kamera orqali suratga tushing" qaytarsa, xabar ko'rsatiladi.
- [ ] **Step 3: Tekshirish.**
  - `npm run build` → `✓ built`, `dist/mediapipe/wasm/` va `dist/mediapipe/blaze_face_short_range.tflite` mavjud.
  - `npm test` → PASS.
- [ ] **Step 4: Commit** — `feat(test-nazorati): tekshiruv ekrani, kamera, ekran va MediaPipe`.

### Task 13: Test davomida nazorat

**Files:**
- Create: `frontend/muhofaza/src/proctoring/useProctoring.js`
- Modify: `frontend/muhofaza/src/views/public/TestSessionView.vue`

**Interfaces:**
- Consumes: Task 11 (to'rtala modul), Task 12 (`media.js`, `loadFaceDetector`), Task 4/5 (snapshots, events API).
- Produces: `useProctoring({ token, level })` (`level` — `Ref<string>`) → `{ curtain, attach({ camera, screen }), restore(), stop() }`.
  - `curtain`: `Ref<null | { reasons: Array<'camera'|'screen'|'fullscreen'> }>`.
  - `attach(...)`: start yoki `restore` dan keyin chaqiriladi.
  - `restore()`: `Promise<void>` — foydalanuvchi bosishi bilan yo'q oqimlarni va to'liq ekranni qayta ochadi.
  - `stop()`: `Promise<void>` — hodisalarni 2000 ms gacha kutib yuboradi, trackerlarni `finish` qiladi, treklarni to'xtatadi, to'liq ekrandan chiqadi.

- [ ] **Step 1: Composable.**
  - **Tinglovchilar** (faqat `needsScreen(level)`):
    - `visibilitychange`, `blur`/`focus` → `focusTracker`;
    - `fullscreenchange` → `fullscreen_exit` va parda;
    - test maydonida `copy`/`cut`/`paste`/`contextmenu`/`selectstart` → `preventDefault`, `copy_attempt {action}`;
    - `screen.addEventListener('change')` → `isExtended` bo'lsa `second_monitor`.
  - **Treklar:** `onended` → `screen_share_ended` / `camera_ended` (`urgent`) va parda sababi.
  - **Ekran surati:** 60 s da bir. `onBlurStart` dan 1000 ms keyin `trigger: 'blur'`.
  - **Kamera:**
    - surat tasodifiy 45–60 s da bir;
    - yuz tekshiruvi 2000 ms da bir, `document.hidden` da o'tkazib yuboriladi;
    - `faceTracker.onStart` → darhol `camera` surati `trigger: 'event'`;
    - `onEnd` → `eventQueue.push(type, meta, { at: startedAt })`;
    - detektor yuklanmasa → `detector_unavailable {reason}`, suratlar davom etadi.
  - **Daraja o'zgarishi** (`onLevel` yoki `show` so'rovi):
    - `screen` → kamera va detektor to'xtaydi, kamera parda sababi olib tashlanadi;
    - `none` → hammasi to'xtaydi, tinglovchilar olinadi, `curtain = null`.
- [ ] **Step 2: Sahifaga ulash.**
  - **`ProctorCheck` `start`:** `POST start` → `attach(streams)`.
  - **Qayta ochilganda** (`in_progress`, daraja `none` emas): savollar o'rniga parda "Nazoratni qayta yoqing", sabablar `camera` (kerak bo'lsa), `screen`, `fullscreen`.
  - **Parda matnlari:**
    - "Kamera uzildi", "Ekranni ulashish to'xtadi", "To'liq ekrandan chiqildi";
    - tugma "Qayta yoqish";
    - "Qayta yoqib bo'lmasa, nazoratchiga murojaat qiling".
  - Taymer chipi ko'rinib turadi.
  - Parda ochiq turganda har 5000 ms `GET show` → `level` yangilanadi.
  - `submitTest` → `stop()` (topshirishni kutib turmaydi, `stop` xatosi yutiladi).
- [ ] **Step 3: Tekshirish.** `npm run build` → `✓ built`; `npm test` → PASS. Brauzerdagi tekshiruv Task 15 da.
- [ ] **Step 4: Commit** — `feat(test-nazorati): test davomida hodisalar, suratlar, yuz aniqlash va parda`.

### Task 14: Monitoring sahifasi

**Files:**
- Create: `frontend/muhofaza/src/components/monitoring/ProctoringSection.vue`, `frontend/muhofaza/src/proctoring/labels.js`
- Modify: `frontend/muhofaza/src/views/monitoring/MonitoringView.vue`, `frontend/muhofaza/src/components/monitoring/SessionDetailDrawer.vue`

**Interfaces:**
- Consumes: Task 7 (monitoring maydonlari va rasm endpoint'lari), Task 10 (`LowerProctoringButton`, `LEVEL_LABELS`).
- Produces:
  - **`labels.js`:** `EVENT_LABELS`:
    - `tab_hidden` "Boshqa tabga o'tdi", `window_blur` "Boshqa oynaga o'tdi", `fullscreen_exit` "To'liq ekrandan chiqdi";
    - `screen_share_ended` "Ekranni ulashish to'xtadi", `camera_ended` "Kamera uzildi";
    - `face_missing` "Yuz ko'rinmadi", `multiple_faces` "Bir nechta yuz";
    - `second_monitor` "Ikkinchi monitor ulandi", `copy_attempt` "Nusxalashga urinish", `detector_unavailable` "Yuz aniqlash ishlamadi";
    - `resumed` "Sahifa qayta ochildi", `device_changed` "Boshqa kompyuter", `ip_changed` "IP o'zgardi", `proctoring_lowered` "Nazorat pasaytirildi".
  - **`ProctoringSection.vue`:** props `detail`; emit `lowered`.

- [ ] **Step 1: Ro'yxatlar.** Faol va yakunlangan jadvallarda "Nazorat" ustuni:
  - `violations > 0` bo'lsa `⚠ {n}` (warning chip);
  - `screen_stale` bo'lsa "Ekran kelmayapti" (error chip).
- [ ] **Step 2: Batafsil oyna.** Savollardan yuqorida `ProctoringSection` (`proctoring !== 'none'` yoki hodisa bor bo'lsa):
  - selfi va xodim rasmi yonma-yon (`has_employee_photo` false → "Rasm yo'q");
  - `IP: … · Brauzer: …`;
  - hodisalar ketma-ketligi: `HH:MM:SS`, `EVENT_LABELS`, `duration_ms` bo'lsa "N s";
  - "Kamera" va "Ekran" bo'limlarida kichik rasmlar, bosilganda `v-dialog` da katta.
  - Rasmlar `api.get(url, { responseType: 'blob' })` bilan olinadi, `Map<id, objectURL>` keshida saqlanadi, oyna yopilganda `revokeObjectURL`. 3 s polling'da qayta yuklanmaydi.
  - `LowerProctoringButton` faqat `!authStore.isAuditor`, `status === 'in_progress'` va `proctoring !== 'none'` bo'lsa. `lowered` → `load()`.
- [ ] **Step 3: Tekshirish.** `npm run build` → `✓ built`.
- [ ] **Step 4: Commit** — `feat(test-nazorati): Monitoring — qoidabuzarliklar, suratlar va pasaytirish`.

### Task 15: To'liq tekshiruv brauzerda

**Files:** yangi kod yo'q. Topilgan xatolar tegishli fayllarda tuzatiladi.

- [ ] **Step 1: Ishga tushirish.**
  - Dev API konteyneri, worktree backend'i bilan (`php -S 0.0.0.0:8000 -t /app/public …/server.php`, `project_muhofaza` xotirasidagi buyruq), `muhofaza` bazasida `php artisan migrate`.
  - Frontend: `npx vite --port 5173`.
  - Brauzer: npx keshidagi Playwright, `channel: 'chrome'`, argumentlar `--use-fake-ui-for-media-stream`, `--use-fake-device-for-media-stream`, `--auto-select-desktop-capture-source=Entire screen`.
  - Skript scratchpad'da turadi, repoga qo'shilmaydi.
- [ ] **Step 2: Ssenariy** (admin `admin/admin123`):
  1. Imtihon turida "Ekran va kamera" → imtihon → havolalar yaratiladi → ID ustuni va chop etish ko'rinishi.
  2. `/imtihon`: 5 ta noto'g'ri ID → 429 xabari. Boshqa kontekstda to'g'ri ID → test sahifasi.
  3. Tekshiruv: rozilik, selfi, ekran, boshlash → savollar.
  4. Ikkinchi tab ochib qaytish → bir necha soniyada Monitoring oynasida "Boshqa tabga o'tdi". Ekran surati keladi.
  5. `page.evaluate` bilan ekran treki to'xtatiladi → parda. Operator kontekstida "Ekran" ga, keyin "Yo'q" ga pasaytiriladi → 5 s ichida parda yopiladi.
  6. Sahifa yangilanadi → (daraja `none` bo'lsa) savollar to'g'ridan-to'g'ri chiqadi. Daraja `screen` da qilingan alohida sinovda "Nazoratni qayta yoqing" chiqadi.
  7. Topshirish → natija. Yakunlanganlar ro'yxatida `⚠` soni, oynada selfi, suratlar va hodisalar.
  8. "Yo'q" darajali imtihon: ID bilan kirish, tekshiruv ekrani yo'q, test hozirgidek ishlaydi.
- [ ] **Step 3: To'liq to'plamlar.**
  - `artisan-test.sh` → PASS;
  - `npm test` → PASS;
  - `npm run build` → `✓ built`.
- [ ] **Step 4: Commit** (tuzatishlar bo'lsa) — `fix(test-nazorati): brauzer tekshiruvi tuzatishlari`.
