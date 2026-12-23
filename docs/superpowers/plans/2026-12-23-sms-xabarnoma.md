# SMS xabarnoma Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Imzoli sertifikat birinchi marta yuklanganda, SMS yoqilgan tashkilot o'quvchisiga smsxabarnoma.uz orqali tabrik va qisqa yuklab olish havolasi bilan SMS yuborish; holatni ko'rsatish va qo'lda qayta yuborish.

**Architecture:** `sms_messages` jurnali + `SmsXabarnoma` HTTP mijozi + `CertificateSmsService` (telefon, matn, qisqa kod, navbatga qo'yish, yuborish). Yuborish `SendSmsMessage` job orqali `dispatchAfterResponse` bilan. Holatni webhook yangilaydi. `/s/{code}` qisqa havola imzoli faylga yo'naltiradi. Admin `organizations.sms_enabled` ni yoqadi.

**Tech Stack:** Laravel 11/12 (PHP 8.3), MySQL 8, `Http` facade; Vue 3 + Vuetify 3; `node:test`.

**Spec:** `docs/superpowers/specs/2026-12-23-sms-xabarnoma-design.md`

## Global Constraints

- Barcha UI/xato matnlari o'zbek lotinida, apostrof `'` (spec'dagi matnlar so'zma-so'z). "Urganchtransgaz" nomi ishlatilmaydi.
- SMS matni aniq: `Tabriklaymiz, {F.I.}! Imtihondan muvaffaqiyatli o'tdingiz, sertifikatingiz tayyor: {havola}`.
- Config: `services.smsxabarnoma.url` (default `https://smsxabarnoma.uz/api/v1`), `services.smsxabarnoma.key` (env `SMSXABARNOMA_API_KEY`).
- Backend testlari **alohida bazada** (boshqa sessiyalar `muhofaza_test` ni ishlatadi):
  `cd backend/muhofaza && docker run --rm -i --network muhofaza-dev --user $(id -u):$(id -g) -e HOME=/tmp -e DB_HOST=muhofaza-dev-mysql -e DB_USERNAME=root -e DB_PASSWORD=root -e DB_DATABASE=muhofaza_sms_test -v $PWD:/app -w /app muhofaza-dev-php php artisan test --filter=<Nomi>` (quyida `T <filter>` deb qisqartirilgan).
- Frontend util testlari: `cd frontend/muhofaza && node --test src/utils/`.
- Commit: `git add <aniq fayllar> && git commit -m "feat(sms): ..."` — xabar oxirida `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Yangi test fayllari `Tests\Concerns\CertificateFixtures` trait'idan foydalanadi (`makeOrganization`, `makeUser`, `makeExam`, `makeEmployee`, `makeResult`, `makeCertificate`, `issueNumbered`), `RefreshDatabase`, `Storage::fake('local')`.

## Review Focus

1. **Shlyuz ishlamayotganda yuklash** — `Http::fake` `ConnectionException` tashlasa ham imzoli yuklash 200 qaytaradi, SMS `failed` "SMS xizmatiga ulanib bo'lmadi" (Task 3 testi).
2. **Ism shakllari** — `Aliyev Vali G‘aniyevich` → `Aliyev Vali`; bitta so'zli `Vali` → `Vali`; `data.full_name` bo'sh bo'lsa xodimning `full_name` i (Task 3 testi).
3. **Ikki marta bosish** — oxirgi SMS `pending`/`queued` bo'lsa qo'lda yuborish 422 "SMS allaqachon yuborilgan" (Task 3 testi).
4. **Sertifikat o'chirilgandan keyin** — `sms_messages` qatori qoladi (`certificate_id` null), webhook baribir yangilaydi, qisqa havola 404 (Task 4 va Task 5 testlari).
5. **Formatlangan va qo'shaloq telefon** — `+998 (90) 123-45-67` → `998901234567`; `90 123 45 67, 91 234 56 78` → `skipped` "Telefon raqami noto'g'ri" (Task 3 testi).

---

### Task 1: Ma'lumotlar modeli va tashkilotda SMS yoqish (backend)

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_000010_create_sms_messages.php`
- Create: `backend/muhofaza/app/Models/SmsMessage.php`
- Modify: `backend/muhofaza/app/Models/Organization.php`, `app/Models/Certificate.php`, `app/Http/Controllers/Api/OrganizationController.php`
- Test: `backend/muhofaza/tests/Feature/Sms/OrganizationSmsToggleTest.php`

**Interfaces:**
- Produces: `organizations.sms_enabled` (bool, default false, cast `boolean`); `certificates.short_code` (string 16, nullable, unique; `$fillable`); jadval `sms_messages` (spec "Ma'lumotlar" bo'limidagi ustunlar aynan); `SmsMessage` modeli: `$fillable` = barcha ustunlar (id/timestamps'dan tashqari), casts `sent_at`, `delivered_at` → datetime, `parts` → integer, munosabatlar `certificate()`, `organization()`; `SmsMessage::FINAL = ['delivered','undelivered','failed','skipped']`; `Certificate::latestSms(): HasOne` (`hasOne(SmsMessage::class)->latestOfMany()`), `Certificate::smsMessages(): HasMany`.

- [ ] **Step 1: Failing test** — `OrganizationSmsToggleTest`:
  - `test_admin_enables_sms_for_organization`: admin `PUT /api/organizations/{id}` `{sms_enabled: true}` → 200, `assertJsonPath('sms_enabled', true)`, bazada `true`.
  - `test_new_organization_has_sms_disabled`: `POST /api/organizations` (`name`, `code`) → `sms_enabled` false; `GET /api/organizations` da `sms_enabled` maydoni bor.
  - `test_operator_cannot_toggle_sms`: o'z tashkiloti operatori `PUT` → 403, qiymat o'zgarmaydi.
  - `test_sms_message_survives_certificate_deletion`: `SmsMessage` yaratib, sertifikatni `->delete()` qilganda qator qoladi, `certificate_id` null; `Certificate::latestSms` eng oxirgi qatorni qaytaradi.
- [ ] **Step 2:** `T OrganizationSmsToggleTest` → FAIL (ustun/model yo'q).
- [ ] **Step 3:** Migratsiya (`up`: ikki ustun + jadval; `down`: teskari), model, `Organization` `$fillable`+`$casts`, `OrganizationController::store/update` da `'sms_enabled' => 'sometimes|boolean'`, `Certificate` munosabatlari va `short_code` `$fillable`.
- [ ] **Step 4:** `T OrganizationSmsToggleTest` → PASS.
- [ ] **Step 5:** Commit `feat(sms): tashkilotda SMS yoqish, sms_messages jurnali`.

### Task 2: smsxabarnoma.uz mijozi

**Files:**
- Create: `backend/muhofaza/app/Services/SmsXabarnoma.php`, `app/Services/SmsResult.php`
- Modify: `backend/muhofaza/config/services.php`, `.env.example`, `.env.docker` (`SMSXABARNOMA_API_KEY=` bo'sh)
- Test: `backend/muhofaza/tests/Feature/Sms/SmsXabarnomaTest.php`

**Interfaces:**
- Produces:
  - `final class SmsResult { public function __construct(public bool $ok, public ?string $providerId = null, public ?string $status = null, public ?int $parts = null, public ?string $error = null) }` — `status` bizning holat nomi.
  - `SmsXabarnoma::send(string $phone, string $text, string $idempotencyKey, string $externalId): SmsResult`
  - `SmsXabarnoma::mapStatus(?string $providerStatus): string` — `PENDING_REVIEW|QUEUED|ASSIGNED`→`queued`, `SENT`→`sent`, `DELIVERED`→`delivered`, `UNDELIVERED`→`undelivered`, `FAILED`→`failed`, boshqasi→`queued`.
  - `SmsXabarnoma::callbackToken(): string` — `substr(hash_hmac('sha256', 'smsxabarnoma-callback', config('app.key')), 0, 32)`.
  - `SmsXabarnoma::callbackUrl(): ?string` — `APP_URL` `https://` bilan boshlansa `{APP_URL}/api/public/sms/callback/{token}`, aks holda `null`.

- [ ] **Step 1: Failing test** — `SmsXabarnomaTest` (`Http::fake`, `config(['services.smsxabarnoma.key' => 'sk_test'])`):
  - `test_send_posts_expected_request`: javob `{"id":"abc","status":"QUEUED","parts":1}` → `ok` true, `providerId` `abc`, `status` `queued`, `parts` 1; `Http::assertSent`: URL `https://smsxabarnoma.uz/api/v1/sms/send`, sarlavhalar `X-API-Key: sk_test`, `Idempotency-Key: k-1`; tana `phone`, `text`, `externalId`; `app.url` = `https://mehnatmuhofazasi.uz` bo'lganda `callbackUrl` = `https://mehnatmuhofazasi.uz/api/public/sms/callback/{callbackToken()}`; `http://localhost` bo'lganda tanada `callbackUrl` yo'q.
  - `test_missing_key_fails_without_request`: kalit `''` → `ok` false, `error` "SMS API kaliti sozlanmagan", `Http::assertNothingSent()`.
  - `test_error_codes_are_translated`: data provider — `402 {"code":"INSUFFICIENT_BALANCE"}` → "SMS balansi yetarli emas"; `402 SUBSCRIPTION_UNPAID` → "SMS xizmati to'lovi o'tmagan"; `400 CONTENT_BLOCKED` → "SMS matni moderatsiyadan o'tmadi"; `403 ACCOUNT_BLOCKED` → "SMS hisobi bloklangan"; `401 {}` → "SMS API kaliti noto'g'ri"; `500 {}` → "SMS xizmati xatosi (HTTP 500)". Har birida `ok` false, `status` `failed`.
  - `test_connection_error_fails`: `Http::fake(fn () => throw new ConnectionException('x'))` → "SMS xizmatiga ulanib bo'lmadi".
  - `test_map_status`: jadvaldagi barcha juftlar.
- [ ] **Step 2:** `T SmsXabarnomaTest` → FAIL.
- [ ] **Step 3:** Implementatsiya: `Http::timeout(15)->acceptJson()->withHeaders([...])->post(url.'/sms/send', $body)`; xato kodini javob tanasining xom matnidan `str_contains` bilan qidirish (tartib: INSUFFICIENT_BALANCE, SUBSCRIPTION_UNPAID, CONTENT_BLOCKED, ACCOUNT_BLOCKED, keyin 401, keyin umumiy); `ConnectionException` ushlanadi; har xato `Log::warning('smsxabarnoma', [...])`.
- [ ] **Step 4:** `T SmsXabarnomaTest` → PASS.
- [ ] **Step 5:** Commit `feat(sms): smsxabarnoma.uz mijozi`.

### Task 3: Sertifikat SMS'i — avtomatik va qo'lda yuborish

**Files:**
- Create: `backend/muhofaza/app/Services/CertificateSmsService.php`, `app/Jobs/SendSmsMessage.php`
- Modify: `backend/muhofaza/app/Http/Controllers/Api/CertificateController.php` (`index`, `uploadSigned`, yangi `sendSms`), `routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Sms/CertificateSmsTest.php`

**Interfaces:**
- Consumes: Task 1 (`SmsMessage`, `latestSms`, `sms_enabled`, `short_code`), Task 2 (`SmsXabarnoma::send`, `SmsResult`).
- Produces:
  - `CertificateSmsService::normalizePhone(?string $raw): ?string` — 9 raqam → `998`+; 12 raqam `998…` → o'zi; boshqasi/bo'sh → `null`.
  - `CertificateSmsService::smsName(Certificate $c): string` — `data.full_name` (bo'sh bo'lsa `employee->full_name`) ning birinchi ikki so'zi, `‘ ’ ʻ ʼ` → `'`.
  - `CertificateSmsService::shortUrl(Certificate $c): string` — `short_code` yo'q bo'lsa `Str::random(8)` (unique bo'lguncha) saqlaydi; `rtrim(config('app.url'),'/').'/s/'.$code`.
  - `CertificateSmsService::text(Certificate $c): string` — Global Constraints'dagi matn.
  - `CertificateSmsService::isEnabledFor(Certificate $c): bool` — `Organization::find($c->periodicExam->organization_id)?->sms_enabled`.
  - `CertificateSmsService::queue(Certificate $c, ?User $by = null): SmsMessage` — qator yaratadi: telefon bo'sh → `skipped` "Telefon raqami yo'q"; noto'g'ri → `skipped` "Telefon raqami noto'g'ri"; aks holda `pending` va `SendSmsMessage::dispatchAfterResponse($sms->id)`. `organization_id`, `phone`, `text`, `sent_by` to'ldiriladi.
  - `CertificateSmsService::deliver(SmsMessage $sms): void` — faqat `pending` bo'lsa; `send($sms->phone, $sms->text, "muhofaza-sms-{$sms->id}", "sms-{$sms->id}")`; natijadan `provider_id`, `status`, `parts`, `error`, `sent_at` (ok bo'lsa `now()`).
  - `CertificateSmsService::manualSendError(Certificate $c): ?string` — spec'dagi 3 ta 422 matni yoki `null`; qayta yuborish mumkin bo'lgan holatlar `['failed','undelivered','skipped']` yoki SMS yo'q.
  - `SendSmsMessage` (`ShouldQueue` emas, `Dispatchable`): `__construct(public int $smsMessageId)`, `handle(CertificateSmsService $svc)` — qator topilmasa jim chiqadi; istisno → qator `failed` + `Log::error`, qayta tashlamaydi.
  - `POST /api/certificates/{id}/sms` → `CertificateController::sendSms` (`deny.auditor` guruhida, `authorizeExam`), javob: `$certificate->fresh(['employee.organization', 'periodicExam', 'latestSms'])`.
  - `GET /api/certificates` va `uploadSigned` javobi `latestSms` ni yuklaydi (JSON'da `latest_sms`).

- [ ] **Step 1: Failing test** — `CertificateSmsTest` (`Http::fake(['*/sms/send' => Http::response(['id' => 'p1', 'status' => 'QUEUED', 'parts' => 1])])`, kalit `sk_test`, `app.url` `https://mehnatmuhofazasi.uz`; yuklash: `post("/api/certificates/{id}/signed", ['file' => UploadedFile::fake()->image('scan.png')], ['Accept' => 'application/json'])`):
  - `test_first_signed_upload_sends_sms`: SMS yoqilgan org, xodim `phone` `90 123 45 67`, ism `Aliyev Vali G‘aniyevich` → 200, javobda `latest_sms.status` `pending` (job javobdan keyin ishlaydi), bazada keyin `queued`; `Http::assertSent` tana `phone` `998901234567`, `text` === `"Tabriklaymiz, Aliyev Vali! Imtihondan muvaffaqiyatli o'tdingiz, sertifikatingiz tayyor: https://mehnatmuhofazasi.uz/s/{short_code}"`, `short_code` 8 belgi; `sms_messages.provider_id` `p1`.
  - `test_no_sms_when_organization_disabled`: `sms_enabled` false → `Http::assertNothingSent()`, `sms_messages` bo'sh.
  - `test_replacing_signed_file_does_not_resend`: ikkinchi yuklashdan keyin `sms_messages` soni 1, `Http::assertSentCount(1)`.
  - `test_missing_or_invalid_phone_is_skipped`: `phone` null → `skipped` "Telefon raqami yo'q"; `90 123 45 67, 91 234 56 78` → `skipped` "Telefon raqami noto'g'ri"; `Http::assertNothingSent()`.
  - `test_normalize_phone`: `+998 (90) 123-45-67` → `998901234567`; `901234567` → `998901234567`; `12345` → null; `''` → null.
  - `test_sms_name_variants`: `Vali` → `Vali`; `data.full_name` bo'sh → xodim ismi.
  - `test_gateway_down_does_not_break_upload`: `Http::fake(fn () => throw new ConnectionException('x'))` → yuklash 200, bazadagi SMS `failed`, `error` "SMS xizmatiga ulanib bo'lmadi".
  - `test_manual_send_rules`: imzolanmagan → 422 "Sertifikat hali imzolanmagan"; SMS o'chiq → 422 "Bu tashkilot uchun SMS xizmati yoqilmagan"; oxirgisi `delivered` → 422 "SMS allaqachon yuborilgan"; oxirgisi `pending` → 422 shu matn; oxirgisi `failed` → 200, yangi qator, `sent_by` = foydalanuvchi; SMS'siz imzolangan (yoqishdan oldingi) → 200.
  - `test_manual_send_authorization`: boshqa tashkilot operatori → 403; auditor → 403.
  - `test_index_includes_latest_sms_and_org_flag`: `GET /api/certificates` → `data.0.latest_sms.status`, `data.0.employee.organization.sms_enabled`.
- [ ] **Step 2:** `T CertificateSmsTest` → FAIL.
- [ ] **Step 3:** Service, job, controller o'zgarishlari, marshrut. `uploadSigned`: `storeSigned` dan **oldin** `$wasSigned = (bool) $certificate->signed_path`; keyin `! $wasSigned && isEnabledFor` bo'lsa `queue($certificate)`.
- [ ] **Step 4:** `T CertificateSmsTest` → PASS; `T Certificate` (mavjud sertifikat testlari) → PASS.
- [ ] **Step 5:** Commit `feat(sms): imzoli sertifikat yuklanganda SMS, qo'lda yuborish`.

### Task 4: Holat webhook'i

**Files:**
- Create: `backend/muhofaza/app/Http/Controllers/Api/Public/SmsCallbackController.php`
- Modify: `backend/muhofaza/routes/api.php`
- Test: `backend/muhofaza/tests/Feature/Sms/SmsCallbackTest.php`

**Interfaces:**
- Consumes: `SmsXabarnoma::callbackToken()`, `SmsXabarnoma::mapStatus()`, `SmsMessage::FINAL`.
- Produces: `POST /api/public/sms/callback/{token}` (`throttle:120,1`), `SmsCallbackController::__invoke(Request $request, string $token)`.

- [ ] **Step 1: Failing test** — `SmsCallbackTest` (qator `provider_id` `p1`, `status` `queued`):
  - `test_valid_callback_updates_status`: `{"id":"p1","status":"DELIVERED","deliveredAt":"2026-12-23T10:15:09.000Z"}` → 200, `status` `delivered`, `delivered_at` to'ldirilgan.
  - `test_failed_callback_stores_error`: `{"id":"p1","status":"FAILED","error":"Raqam mavjud emas"}` → `failed`, `error` "Raqam mavjud emas".
  - `test_wrong_token_forbidden`: noto'g'ri token → 403, holat o'zgarmaydi.
  - `test_unknown_id_returns_ok`: `id` `zzz` → 200.
  - `test_final_status_is_not_downgraded`: `delivered` qatorga `SENT` → `delivered` qoladi; `queued` qatorga `SENT` → `sent`.
  - `test_callback_works_after_certificate_deleted`: `certificate_id` null qator ham yangilanadi.
- [ ] **Step 2:** `T SmsCallbackTest` → FAIL.
- [ ] **Step 3:** `hash_equals` bilan token; tartib `pending 0 < queued 1 < sent 2 < final 3`; yakuniy holatdagi qator o'zgarmaydi; yangi daraja ≥ joriy bo'lsa yangilanadi.
- [ ] **Step 4:** `T SmsCallbackTest` → PASS.
- [ ] **Step 5:** Commit `feat(sms): holat webhook'i`.

### Task 5: Qisqa havola `/s/{code}`

**Files:**
- Create: `backend/muhofaza/app/Http/Controllers/ShortLinkController.php`
- Modify: `backend/muhofaza/routes/web.php`, `nginx/default.conf`
- Test: `backend/muhofaza/tests/Feature/Sms/ShortLinkTest.php`

**Interfaces:**
- Consumes: `certificates.short_code`, `public_code`, `signed_path`.
- Produces: `GET /s/{code}` (`->withoutMiddleware('web')->middleware('throttle:60,1')`, `where('code', '[A-Za-z0-9]+')`).

- [ ] **Step 1: Failing test** — `ShortLinkTest`:
  - `test_signed_redirects_to_download`: → 302, `Location` `/api/public/certificates/{public_code}/download` bilan tugaydi.
  - `test_unsigned_redirects_to_verify_page`: → 302, `/sertifikat/{public_code}`.
  - `test_unknown_code_404`: → 404, matnda "Sertifikat topilmadi".
  - `test_no_session_cookie`: javobda `Set-Cookie` sarlavhasi yo'q.
- [ ] **Step 2:** `T ShortLinkTest` → FAIL.
- [ ] **Step 3:** Controller (nisbiy yo'lga `redirect()`), marshrut; nginx'da `/api` blokidan oldin `location ^~ /s/ { … }` — `/api` blokidagi `fastcgi_pass app:9000`, `SCRIPT_FILENAME`, `REQUEST_URI`, `DOCUMENT_ROOT`, `include fastcgi_params` bilan bir xil.
- [ ] **Step 4:** `T ShortLinkTest` → PASS; `docker run --rm -v $PWD/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro --add-host app:127.0.0.1 nginx:alpine nginx -t` → "syntax is ok" (obraz bo'lmasa — `muhofaza-nginx-landing-test` obrazida).
- [ ] **Step 5:** Commit `feat(sms): qisqa havola /s/{code}`.

### Task 6: Tashkilotlar sahifasida SMS tugmasi (frontend)

**Files:**
- Modify: `frontend/muhofaza/src/views/organizations/OrganizationsView.vue`

**Interfaces:**
- Consumes: `organizations[].sms_enabled`, `PUT/POST /api/organizations` `sms_enabled`.

- [ ] **Step 1:** Jadvalga "SMS" ustuni (`key: 'sms_enabled'`): `true` → `v-chip color="success" size="small" label` "Yoqilgan", aks holda `color="grey"` "O'chiq".
- [ ] **Step 2:** `form` ga `sms_enabled` (yangi — `false`, tahrir — `!!item.sms_enabled`); dialogda `authStore.isAdmin` bo'lsa `v-switch` label "SMS xabarnoma", `hint` "Imzoli sertifikat yuklanganda o'quvchiga SMS boradi", `persistent-hint`, `color="primary"`, `inset`.
- [ ] **Step 3:** `npx vite build` → xatosiz.
- [ ] **Step 4:** Commit `feat(sms): tashkilotlar sahifasida SMS yoqish`.

### Task 7: Sertifikatlar ro'yxatida SMS holati va yuborish (frontend)

**Files:**
- Create: `frontend/muhofaza/src/utils/smsStatus.js`, `src/utils/smsStatus.test.js`
- Modify: `frontend/muhofaza/src/views/certificates/CertificatesView.vue`

**Interfaces:**
- Consumes: `item.latest_sms` (`status`, `error`), `item.employee.organization.sms_enabled`, `POST /api/certificates/{id}/sms`.
- Produces: `smsBadge(sms): {label, color, tooltip} | null`; `canSendSms(item): boolean`; `uploadSmsNote(sms): string`.

- [ ] **Step 1: Failing test** — `smsStatus.test.js` (`node:test`):
  - `smsBadge(null)` → `null`; `{status:'delivered'}` → `{label:'Yetkazildi', color:'success'}`; `pending` → "Yuborilmoqda"/`info`; `queued` → "Navbatda"/`info`; `sent` → "Yuborildi"/`info`; `undelivered` → "Yetkazilmadi"/`error`; `{status:'failed', error:'SMS balansi yetarli emas'}` → "Xato"/`error`, `tooltip` = xato matni; `{status:'skipped', error:"Telefon raqami yo'q"}` → "Telefon yo'q"/`grey`; `skipped` + "Telefon raqami noto'g'ri" → "Telefon noto'g'ri".
  - `canSendSms`: imzolangan + `sms_enabled` + SMS yo'q → true; `failed`/`undelivered`/`skipped` → true; `delivered`/`pending`/`queued`/`sent` → false; imzolanmagan → false; `sms_enabled` false → false.
  - `uploadSmsNote(null)` → `''`; `pending`/`queued` → `", o'quvchiga SMS yuborilmoqda"`; `skipped` "Telefon raqami yo'q" → `", SMS yuborilmadi: telefon raqami yo'q"`; `failed` + xato → `", SMS yuborilmadi: {xato}"`.
- [ ] **Step 2:** `node --test src/utils/` → FAIL.
- [ ] **Step 3:** `smsStatus.js` ni yozish.
- [ ] **Step 4:** `node --test src/utils/` → PASS.
- [ ] **Step 5:** `CertificatesView.vue`: "Holat" dan keyin "SMS" ustuni (`key: 'sms'`) — `smsBadge` bo'lsa `v-chip` (`size="small" label variant="tonal"`, `v-tooltip` faqat `tooltip` bo'lsa), aks holda "—"; amallarda `canSendSms(item)` bo'lsa `v-btn icon="mdi-message-text" color="primary" title="SMS yuborish"` → `POST /certificates/{id}/sms` (`silent: true`), muvaffaqiyatda `notify('{F.I.O.} — SMS yuborilmoqda')` va `fetchItems()`, xatoda server xabari; `uploadSigned` muvaffaqiyat xabari `res.data.latest_sms` bilan: `` `${name} — imzoli nusxa yuklandi${uploadSmsNote(res.data.latest_sms)}` ``.
- [ ] **Step 6:** `npx vite build` → xatosiz.
- [ ] **Step 7:** Commit `feat(sms): sertifikatlar ro'yxatida SMS holati va yuborish`.

### Task 8: Yakuniy tekshiruv

- [ ] **Step 1:** To'liq backend test to'plami (`php artisan test`, `muhofaza_sms_test`) → hammasi PASS (bazaviy 233 + yangilari).
- [ ] **Step 2:** `node --test src/utils/` va `npx vite build` → PASS.
- [ ] **Step 3:** Brauzerda (alohida dev baza `muhofaza_sms_dev`, `muhofaza` dan nusxa; `SMSXABARNOMA_API_KEY` bo'sh): admin tashkilotda SMS'ni yoqadi → sertifikatga imzoli nusxa yuklaydi → ro'yxatda "Xato" (tooltip "SMS API kaliti sozlanmagan") va "SMS yuborish" tugmasi ko'rinadi; skrinshotlar.
