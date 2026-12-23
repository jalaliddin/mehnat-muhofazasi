# Guvohnoma — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Guruh (davriy imtihon) sertifikat o'rniga guvohnoma bera oladigan bo'lsin: kasb, razryad, nazariy/amaliy soat va baho, bayonnoma, ixtiyoriy o'quvchi rasmi, QR — o'zbek lotinida, A4 albom, namunadagi ikki betli joylashuvda.

**Architecture:** Mavjud `certificates` jadvaliga `kind` (`certificate` | `guvohnoma`); guruh turi `periodic_exams.document_kind`. Raqam, imzo, fayllar, ro'yxat, QR va onlayn test bog'lanishi umumiy qoladi; `CertificateService` turga qarab ma'lumot surati, berish qoidasi va ogohlantirishlarni, `CertificatePdf` shablon va qog'ozni tanlaydi. Turga bog'liq matnlar `App\Support\DocumentKind` (backend) va `src/utils/documentKind.js` (frontend) da. Rasm — `App\Services\EmployeePhoto` (GD, 3:4, 600×800 JPEG, yopiq disk).

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8.4, dompdf, chillerlan/php-qrcode, GD; Vue 3 + Vuetify 3.

**Spec:** `docs/superpowers/specs/2026-12-23-guvohnoma-design.md` (namuna: `docs/superpowers/specs/assets/2026-12-23-guvohnoma-namuna.jpg`)

## Global Constraints

- **Qachon boshlanadi:** `feature/ux-tuzatishlar` main'ga qo'shilgandan keyin. Avval `git rebase main` (worktree `.claude/worktrees/guvohnoma`, branch `feature/guvohnoma`). Agar `feature/royxatdan-otkazuvchi` oldin qo'shilgan bo'lsa, uning ustiga rebase qilinadi va Task 5'da rasm marshrutlari ro'yxatdan o'tkazuvchining ruxsat ro'yxatiga qo'shiladi (spec 5.6).
- **Asosiy papkaga tegilmaydi** — u yerda boshqa sessiya ishlaydi. Hamma buyruq worktree ichida.
- **Test bazasi alohida:** `muhofaza_test_guvohnoma` (boshqa sessiyalar `muhofaza_test` ni ishlatadi). Bir marta: `docker exec muhofaza-dev-mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS muhofaza_test_guvohnoma"`.
- **Backend buyrug'i** (`B=/home/sdev/Projects/muhofaza.urtg.uz/.claude/worktrees/guvohnoma/backend/muhofaza`):
  `docker run --rm -i --network muhofaza-dev --user $(id -u):$(id -g) -e HOME=/tmp -e DB_HOST=muhofaza-dev-mysql -e DB_USERNAME=root -e DB_PASSWORD=root -e DB_DATABASE=muhofaza_test_guvohnoma -v $B:/app -w /app muhofaza-dev-php php artisan test --colors=never [--filter X]`
  Worktree'da `vendor/` yo'q — Task 1 boshida shu obraz bilan `composer install`.
- **Frontend:** worktree'da `npm ci`; tekshiruv `npm run build` → `✓ built`; util testlari `node --test src/utils/*.test.js`.
- **Qiymatlar:** `kind`/`document_kind` — `certificate` | `guvohnoma` (standart `certificate`). `practical_grade` — `excellent|good|satisfactory|unsatisfactory` yoki null. Soatlar 1–2000. `qualification_rank` ≤ 50, `protocol_number` ≤ 50, `profession` ≤ 255.
- **Xabarlar aynan** (`:noun` = `sertifikat`|`guvohnoma`, `:Noun` — bosh harf bilan):
  - `:Noun raqamini kiriting` · `Bu raqam boshqa :nounga berilgan` · `Imzolangan :noun raqamini o'zgartirib bo'lmaydi` · `Avval :noun raqamini kiriting` · `:Noun hali imzolanmagan` · `Chop etish uchun raqamlangan, imzolanmagan :noun yo'q`
  - `Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi`
  - `Amaliy baho qoniqarsiz — guvohnoma berilmaydi`
  - `Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring`
  - `Hujjat topilmadi` (ochiq endpoint, noma'lum kod)
  - Ogohlantirishlar (guvohnoma guruhi, shu tartibda): `Kurs sanalari kiritilmagan`, `Kasb kiritilmagan`, `Razryad kiritilmagan`, `Nazariy yoki amaliy soat kiritilmagan`, `Bayonnoma raqami yoki sanasi kiritilmagan`, `Amaliy baho kiritilmagan: {N} ta o'quvchi`, `Muassasa nomi kiritilmagan (Sertifikat sozlamalari)`, keyin mavjud APP_URL ogohlantirishi.
- **Fayl nomlari:** `guvohnoma-{fileLabel}.pdf`, `guvohnoma-{fileLabel}-imzoli.{ext}`, `guvohnomalar-{examId}.pdf` (sertifikatniki o'zgarmaydi).
- **Baho matnlari:** `excellent` → `A'lo`, `good` → `Yaxshi`, `satisfactory` → `Qoniqarli`, `unsatisfactory` → `Qoniqarsiz`.
- **PDF matni** — spec 5.5 dagi so'zlar aynan; sana `d.m.Y`; F.I.O. va kasb `mb_strtoupper`. Blade `{{ }}` apostrofni `&#039;` qiladi — HTML testlarida `e("A'lo")` bilan solishtiriladi.
- **Rasm:** `required|image|mimes:jpg,jpeg,png|max:5120`; markazdan 3:4 kesiladi, 600×800, JPEG; yo'l `employees/photos/{employeeId}-{Str::random(8)}.jpg`, `local` disk.
- Mavjud sertifikat xatti-harakati, raqamlari, PDF'lari, QR manzili (`/sertifikat/{code}`) o'zgarmaydi.

## Review Focus

1. **Onlayn test → keyin amaliy baho** (eng ko'p uchraydigan yo'l): test paytida guvohnoma raqamsiz yaratiladi, operator keyin amaliy bahoni kiritadi — guvohnoma `data`'si yangilanadi, raqam berilganda PDF yangi baho bilan chiqadi; "qoniqarsiz" bo'lsa imzolanmagani yo'qoladi. Test: Task 3 `test_online_then_practical_grade_flow`.
2. **Guruh turi tur tanlanmasdan oldin yaratilgan hujjatlar bilan almashtiriladi**: raqamli imzolanmagan hujjatning eski PDF'i diskda qolmasligi va yangi turdagi raqam to'qnashmasligi kerak. Test: Task 2 `test_switching_kind_converts_unsigned_documents`.
3. **Bir guruhda tur almashgandan keyin ommaviy chop etish**: faqat guruh turidagi hujjatlar, to'g'ri shablon va fayl nomi. Test: Task 4 `test_print_uses_group_kind_template`.
4. **Katta yoki burilgan telefon rasmi** (4000×3000 JPEG): yuklash sekin bo'lmasin, PDF'ga 600×800 tushsin; PNG shaffof fon qora bo'lib qolmasin (oq fon). Test: Task 5 `test_large_png_is_flattened_and_resized`.
5. **Boshqa tashkilot ma'lumoti**: operator boshqa tashkilot xodimi rasmi, guvohnomasi yoki guruh turini o'zgartira olmaydi; auditor rasmni ko'rmaydi. Testlar: Task 2 `test_operator_cannot_switch_other_org_exam_kind`, Task 5 `test_photo_access_rules`.

---

### Task 1: Backend — sxema, modellar, `DocumentKind`

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_23_100001_add_guvohnoma_fields.php`, `app/Support/DocumentKind.php`
- Modify: `app/Models/{PeriodicExam,ExamResult,Employee,Certificate}.php`
- Test: `tests/Feature/Guvohnoma/GuvohnomaSchemaTest.php`

**Interfaces:**
- Produces:
  - `DocumentKind::CERTIFICATE = 'certificate'`, `DocumentKind::GUVOHNOMA = 'guvohnoma'`, `DocumentKind::ALL`
  - `DocumentKind::noun(string $kind): string` (`sertifikat`|`guvohnoma`), `DocumentKind::message(string $kind, string $template): string` (`:noun`/`:Noun` almashtiradi), `DocumentKind::filePrefix(string $kind, bool $plural = false): string` (`sertifikat`/`sertifikatlar`/`guvohnoma`/`guvohnomalar`)
  - `PeriodicExam::isGuvohnoma(): bool`; fillable + `protocol_date` date cast; yangi ustunlar (spec 4.1)
  - `ExamResult::qualifiesForDocument(): bool` — `is_passed && !(guruh guvohnoma && practical_grade === 'unsatisfactory')`; fillable `practical_grade`
  - `Employee`: fillable `photo_path`; `deleting` hodisasi rasm faylini `local` diskdan o'chiradi
  - `Certificate`: fillable `kind`; `publicSummary()` ga `kind`

- [ ] **Step 0:** `git rebase main` (Global Constraints), `composer install`, test bazasini yaratish; to'liq suite yashil ekanini tekshirish (boshlang'ich holat).
- [ ] **Step 1: Failing testlar** (`DatabaseMigrations` — mavjud `CertificateNumberMigrationTest` naqshi):
  - `test_existing_certificates_become_certificate_kind_and_rerun_is_safe` — migratsiya `down()`/`up()`/`up()`; mavjud sertifikat `kind === 'certificate'`; `periodic_exams.document_kind` standarti `certificate`.
  - `test_same_number_allowed_across_kinds_not_within` — bir tashkilotda `certificate` `0001` va `guvohnoma` `0001` saqlanadi; ikkinchi `guvohnoma` `0001` → `UniqueConstraintViolationException`.
  - `test_qualifies_for_document` — sertifikat guruhida `good` + practical `unsatisfactory` → true; guvohnoma guruhida → false; practical null → true; `unsatisfactory` nazariy → false.
  - `test_deleting_employee_deletes_photo` — `Storage::fake('local')`, fayl qo'yiladi, xodim o'chiriladi → fayl yo'q.
  - `test_document_kind_messages` — `message('guvohnoma', 'Bu raqam boshqa :nounga berilgan')` → `Bu raqam boshqa guvohnomaga berilgan`; `message('certificate', ':Noun hali imzolanmagan')` → `Sertifikat hali imzolanmagan`.
- [ ] **Step 2:** Run `--filter GuvohnomaSchemaTest` → FAIL.
- [ ] **Step 3:** Migratsiya (spec 4.1–4.4; qayta ishga tushirishga chidamli: `hasColumn`, `Schema::getIndexes` bo'yicha `certificates_organization_id_number_unique` → `certificates_organization_id_kind_number_unique`; `down()` teskarisi). Modellar va `DocumentKind`.
- [ ] **Step 4:** Run → PASS; to'liq suite yashil.
- [ ] **Step 5: Commit** — `feat(guvohnoma): sxema, hujjat turi va modellar`.

### Task 2: Backend — guruhda hujjat turi va guvohnoma maydonlari

**Files:**
- Modify: `app/Http/Controllers/Api/PeriodicExamController.php`, `app/Services/CertificateService.php`
- Test: `tests/Feature/Guvohnoma/ExamDocumentKindTest.php`

**Interfaces:**
- Consumes: Task 1 (`DocumentKind`, `PeriodicExam` ustunlari).
- Produces:
  - `POST/PUT /periodic-exams` qabul qiladi: `document_kind` (`sometimes|in:certificate,guvohnoma`), `profession`, `qualification_rank`, `theory_hours`, `practical_hours`, `protocol_number`, `protocol_date` (Global Constraints chegaralari).
  - `GET /periodic-exams` har yozuvda `numbered_certificates_count` (`number` bor hujjatlar soni).
  - `CertificateService::switchKind(PeriodicExam $exam): void` — tranzaksiyada guruhning imzolanmagan hujjatlari: `kind` = guruh turi, `number` = null, `generated_path` faylini o'chirib null, `data` = `buildData()`.

- [ ] **Step 1: Failing testlar:**
  - `test_store_and_update_guvohnoma_fields` — admin `POST` `document_kind=guvohnoma`, `profession='Slesar-remontchi'`, `qualification_rank='II'`, `theory_hours=100`, `practical_hours=60`, `protocol_number='45'`, `protocol_date='2026-12-23'` → 201, hammasi javobda; `PUT` bilan `theory_hours=120` → saqlanadi.
  - `test_guvohnoma_field_validation` — `document_kind='x'`, `theory_hours=0`, `practical_hours=2001`, `qualification_rank` 51 belgi → 422, shu kalitlar `errors` da.
  - `test_switching_kind_converts_unsigned_documents` — `Storage::fake('local')`; sertifikat guruhida 2 natija, biri `issueNumbered` (PDF bor), biri raqamsiz; `PUT document_kind=guvohnoma` → 200; ikkalasi `kind='guvohnoma'`, `number` null, `generated_path` null, eski PDF fayli yo'q; `data` da `profession` kaliti bor.
  - `test_cannot_switch_kind_with_signed_documents` — bitta hujjatda `signed_path` → 422 `message` = `Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi`; guruh turi va hujjatlar o'zgarmagan.
  - `test_same_kind_update_does_not_touch_documents` — `PUT title=...` (tur o'sha) → raqamli hujjat raqami va PDF'i joyida.
  - `test_operator_cannot_switch_other_org_exam_kind` — boshqa tashkilot operatori → 403.
  - `test_index_has_numbered_certificates_count`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement. Tur o'zgarishi: validatsiyadan keyin, `update` dan oldin imzolangan hujjat tekshiruvi; `update` va `switchKind` bitta tranzaksiyada; fayllar tranzaksiya muvaffaqiyatli tugagach o'chiriladi.
- [ ] **Step 4:** Run → PASS; suite yashil.
- [ ] **Step 5: Commit** — `feat(guvohnoma): guruhda hujjat turi va guvohnoma maydonlari`.

### Task 3: Backend — guvohnoma berish, ma'lumot surati, amaliy baho, raqamlar

**Files:**
- Modify: `app/Services/CertificateService.php`, `app/Http/Controllers/Api/CertificateController.php`, `app/Http/Controllers/Api/ExamResultController.php`
- Test: `tests/Feature/Guvohnoma/GuvohnomaIssueTest.php`, `tests/Feature/Guvohnoma/PracticalGradeTest.php`, `tests/Feature/Guvohnoma/GuvohnomaNumberTest.php`

**Interfaces:**
- Consumes: Task 1, Task 2 (`switchKind`).
- Produces:
  - `CertificateService::buildData(ExamResult $result): array` — guvohnoma guruhida spec 4.5 kalitlari aynan (`full_name`, `institution_name`, `course_start_date`, `course_end_date`, `profession`, `qualification_rank`, `theory_hours`, `practical_hours`, `theory_grade`, `practical_grade`, `protocol_number`, `protocol_date`, `issue_date`, `photo_path`); `issue_date` = `protocol_date` ?? natija sanasi. Sertifikat guruhida — avvalgidek.
  - `issue()`: `qualifiesForDocument()` emas va sababi amaliy baho bo'lsa → `CertificateException('Amaliy baho qoniqarsiz — guvohnoma berilmaydi')`; yangi hujjatga `kind` = guruh turi.
  - `CertificateService::syncForResult(ExamResult $result): ?string` — guvohnoma guruhida: amaliy baho `unsatisfactory` bo'lsa imzolanmaganini o'chiradi (null qaytaradi) yoki imzolangani bo'lsa `Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring` qaytaradi; aks holda natija `qualifiesForDocument()` bo'lsa va imzolanmagan hujjati bo'lsa `issue()` (data yangilanadi, raqamli bo'lsa PDF qayta chiziladi); nazariy baho qoniqarsiz bo'lsa hujjatga tegmaydi (avvalgi qoida). Sertifikat guruhida hech narsa qilmaydi. Hech qachon istisno tashlamaydi.
  - `missingFieldWarnings()` — guvohnoma guruhida Global Constraints ro'yxati (`Sertifikat turi tanlanmagan` yo'q).
  - `setNumber`/`setNumbers` va controller tekshiruvlari: yagonalik `(organization_id, kind, number)`, xabarlar `DocumentKind::message` bilan.
  - `GET /certificates?kind=guvohnoma` filtri; `POST /certificates/generate` guvohnoma guruhida `is_passed` va (`practical_grade` null yoki ≠ `unsatisfactory`) natijalarni oladi; `download` fayl nomi `DocumentKind::filePrefix`.
  - `exam-results` store/update/bulk: `practical_grade` `nullable|in:excellent,good,satisfactory,unsatisfactory`; `practical_grade` yoki `grade` kelganda `syncForResult`; `PUT` javobi natija + `warning` (string|null). Bulk javobi o'zgarmaydi.

- [ ] **Step 1: Failing testlar — `GuvohnomaIssueTest`:**
  - `test_build_data_for_guvohnoma` — guruh: kurs 2026-11-01..2026-11-20, `Slesar-remontchi`, `II`, 100/60, `45`, `2026-12-23`; natija `excellent`, practical `good`; sozlamada `institution_name` → `buildData` aynan spec 4.5 qiymatlari (`issue_date` `2026-12-23`, `photo_path` null).
  - `test_issue_date_falls_back_to_result_date` — `protocol_date` null → `issue_date` natija `created_at` sanasi.
  - `test_generate_follows_guvohnoma_rule` — A (`good`, practical null), B (`good`, practical `unsatisfactory`), C (`unsatisfactory`) → `created` = 1, A hujjati `kind='guvohnoma'`; `warnings` ichida `Amaliy baho kiritilmagan: 1 ta o'quvchi`.
  - `test_regenerate_rejects_unsatisfactory_practical` — hujjat yaratilgach natijada practical `unsatisfactory` (to'g'ridan-to'g'ri DB) → `POST regenerate` 422 `Amaliy baho qoniqarsiz — guvohnoma berilmaydi`.
  - `test_guvohnoma_warnings` — bo'sh guvohnoma guruhi (kurs sanalari, kasb, razryad, soat, bayonnoma, muassasa yo'q; 1 o'tgan natija practical null) → ro'yxat Global Constraints tartibida aynan, `Sertifikat turi tanlanmagan` yo'q.
  - `test_index_filters_by_kind`.
  - `test_download_filename_uses_kind` — raqamli guvohnoma `download` → `Content-Disposition` da `guvohnoma-`; raqamsiz → 422 `Avval guvohnoma raqamini kiriting`.
- [ ] **Step 2: Failing testlar — `PracticalGradeTest`:**
  - `test_practical_grade_saved_and_validated` — `PUT /exam-results/{id}` `practical_grade=good` → saqlanadi, `GET /exam-results?periodic_exam_id=` da bor; `practical_grade=bad` → 422.
  - `test_unsatisfactory_practical_deletes_unsigned_guvohnoma` — raqamli guvohnoma (PDF bor) → `PUT practical_grade=unsatisfactory` → hujjat va PDF yo'q, `warning` null.
  - `test_unsatisfactory_practical_keeps_signed_guvohnoma` — imzolangan → qoladi, `warning` = `Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring`.
  - `test_practical_grade_change_refreshes_data` — `PUT practical_grade=excellent` → `certificate.data.practical_grade === 'excellent'`.
  - `test_certificate_groups_ignore_practical_grade` — sertifikat guruhida `unsatisfactory` practical → sertifikat qoladi.
  - `test_theory_unsatisfactory_keeps_guvohnoma` — guvohnoma guruhida `PUT grade=unsatisfactory` → 200, imzolanmagan guvohnoma joyida (500 emas).
  - `test_online_then_practical_grade_flow` — guvohnoma guruhida onlayn testdan o'tish (mavjud `OnlineTestCertificateTest::takeTest` naqshi) → raqamsiz guvohnoma; `PUT practical_grade=good` → `data.practical_grade='good'`; `PUT /certificates/{id}/number` → PDF bor; `PUT practical_grade=unsatisfactory` → hujjat yo'q.
- [ ] **Step 3: Failing testlar — `GuvohnomaNumberTest`:**
  - `test_numbers_unique_per_kind` — bir tashkilotda sertifikat `0001`, guvohnoma `0001` → ikkalasi 200; ikkinchi guvohnoma `0001` → 422 `errors.number.0` = `Bu raqam boshqa guvohnomaga berilgan`; `number` bo'sh → `Guvohnoma raqamini kiriting`.
  - `test_bulk_numbers_unique_per_kind` — `PUT /certificates/numbers` tashqi band guvohnoma raqami → 422 `items.0.number` = `Bu raqam boshqa guvohnomaga berilgan`; sertifikat raqami bilan bir xil → 200.
  - `test_signed_guvohnoma_number_locked` → 422 `Imzolangan guvohnoma raqamini o'zgartirib bo'lmaydi`.
- [ ] **Step 4:** Run → FAIL.
- [ ] **Step 5:** Implement.
- [ ] **Step 6:** Run → PASS; suite yashil (mavjud sertifikat raqami testlari o'zgarmasdan o'tadi).
- [ ] **Step 7: Commit** — `feat(guvohnoma): berish qoidasi, amaliy baho, raqamlar tur bo'yicha`.

### Task 4: Backend — guvohnoma PDF shabloni

**Files:**
- Create: `backend/muhofaza/resources/views/certificates/guvohnoma.blade.php`
- Modify: `app/Services/CertificatePdf.php`, `app/Http/Controllers/Api/CertificateController.php` (`print`)
- Test: `tests/Feature/Guvohnoma/GuvohnomaPdfTest.php`

**Interfaces:**
- Consumes: Task 3 (`data` kalitlari).
- Produces: `CertificatePdf::render(iterable $certificates): string` va `html(...)` — birinchi hujjat `kind` bo'yicha shablon va qog'oz (`guvohnoma` → `a4`, `landscape`); `CertificatePdf::gradeLabel(?string $grade): ?string`; rasm `data.photo_path` fayli mavjud bo'lsa `data:image/jpeg;base64,...`. `GET /certificates/print` faqat guruh turidagi raqamli imzolanmagan hujjatlar, fayl nomi `guvohnomalar-{id}.pdf`, 404 xabari `DocumentKind::message`.

- [ ] **Step 1: Failing testlar** (`makeCertificate(..., ['kind' => 'guvohnoma', 'number' => '0000052', 'data' => [...spec 4.5 qiymatlari, full_name 'Jurayev Elyor Baxtiyorovich']])`):
  - `test_guvohnoma_html_contains_sample_texts` — `html()` da: `GUVOHNOMA`, `№ 0000052`, `JURAYEV ELYOR BAXTIYOROVICH`, `01.11.2026 dan`, `20.11.2026 gacha`, `SLESAR-REMONTCHI`, `kasbi bo`, `II-razryad`, `100 soat`, `60 soat`, `e("A'lo")`, `Yaxshi`, `№ 45`, `23.12.2026`, `Komissiya raisi`, `Ta` + `lim muassasasi rahbari`, `Davlat texnik inspektori`, `Berilgan sana`; imzolovchi familiyalari yo'q.
  - `test_guvohnoma_is_one_landscape_page` — `render()` `%PDF` bilan boshlanadi, 1 sahifa, `/MediaBox` regex `#/MediaBox\s*\[0(\.0+)? 0(\.0+)? 841\.89\d* 595\.28\d*\]#`.
  - `test_photo_embedded_when_present_blank_frame_otherwise` — `Storage::fake('local')` + 600×800 JPEG `photo_path` → `data:image/jpeg;base64,`; yo'q yoki fayl topilmasa → `3×4` matni, `data:image/jpeg` yo'q.
  - `test_blank_fields_render_as_lines_on_one_page` — faqat `full_name` → 1 sahifa, `______` bor.
  - `test_long_texts_stay_on_one_page` — F.I.O. 120, muassasa 150, kasb 120 belgi → 1 sahifa.
  - `test_print_uses_group_kind_template` — guvohnoma guruhida 2 raqamli hujjat → `GET /certificates/print` 200, `guvohnomalar-{id}.pdf`, 2 sahifa; raqamli yo'q → 404 `Chop etish uchun raqamlangan, imzolanmagan guvohnoma yo'q`.
  - Mavjud `CertificatePdfTest` o'zgarmasdan yashil (sertifikat — portret).
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Shablon spec 5.5 bo'yicha (ikki `width: 50%` ustun, o'rtada `border-left: dashed`, har betda qo'sh ramka `#1F5E63`, DejaVu Serif, `$fit` uzunlikka qarab). Shrift o'lchamlarini `docs/superpowers/specs/assets/2026-12-23-guvohnoma-namuna.jpg` ga qarab moslash.
- [ ] **Step 4:** Run → PASS; suite yashil.
- [ ] **Step 5:** Namuna guvohnomani `storage/app/` ga render qilib, PNG'ga aylantirib (`pdftoppm` yo'q bo'lsa Playwright bilan PDF'ni ochib skrinshot), namuna rasm bilan ko'z bilan solishtirish; farqlarni tuzatish.
- [ ] **Step 6: Commit** — `feat(guvohnoma): PDF shabloni (A4 albom, ikki bet)`.

### Task 5: Backend — o'quvchi rasmi

**Files:**
- Create: `backend/muhofaza/app/Services/EmployeePhoto.php`
- Modify: `app/Http/Controllers/Api/EmployeeController.php`, `routes/api.php` (`deny.auditor` guruhi ichida, `apiResource('employees')` dan oldin), `app/Services/CertificateService.php`
- Test: `tests/Feature/Guvohnoma/EmployeePhotoTest.php`

**Interfaces:**
- Consumes: Task 1 (`photo_path`), Task 3 (`issue`).
- Produces:
  - `EmployeePhoto::store(Employee $employee, UploadedFile $file): void`, `EmployeePhoto::delete(Employee $employee): void` (eski faylni o'chiradi, `photo_path` yangilaydi, keyin `CertificateService::refreshForEmployee`).
  - `CertificateService::refreshForEmployee(Employee $employee): void` — xodimning imzolanmagan guvohnomalariga `issue()`.
  - `GET /api/employees/{id}/photo` (stream `image/jpeg`, yo'q bo'lsa 404 `Rasm yo'q`), `POST /api/employees/{id}/photo` (multipart `photo`; javob — xodim), `DELETE /api/employees/{id}/photo`. Ruxsat — `OrgScope::authorize`.

- [ ] **Step 1: Failing testlar** (`Storage::fake('local')`):
  - `test_upload_crops_to_3x4_jpeg` — `UploadedFile::fake()->image('p.png', 1000, 1000)` → 200; fayl `employees/photos/{id}-` bilan boshlanadi, `.jpg`; `getimagesizefromstring` → 600×800, `image/jpeg`.
  - `test_large_png_is_flattened_and_resized` — 4000×3000 shaffof PNG (GD bilan yaratilgan) → 600×800 JPEG, burchak piksel oq (`imagecolorat` ≈ 255,255,255).
  - `test_rejects_wrong_type_and_size` — `fake()->create('a.pdf', 10, 'application/pdf')` → 422 `errors.photo`; `fake()->image('b.jpg')->size(6000)` → 422.
  - `test_replacing_deletes_old_file` va `test_delete_removes_file_and_path`.
  - `test_get_streams_photo_or_404`.
  - `test_photo_access_rules` — boshqa tashkilot operatori GET/POST/DELETE → 403; auditor → 403; mehmon → 401; o'z tashkiloti operatori → 200.
  - `test_upload_refreshes_numbered_unsigned_guvohnoma` — raqamli guvohnoma; yuklash → `certificate.data.photo_path === employee.photo_path`, `generated_path` fayli mavjud; imzolangan guvohnoma `data`'si o'zgarmaydi.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Implement (GD: `imagecreatefromstring`, oq fonli truecolor kanvas, markazdan 3:4 kesish, `imagecopyresampled` 600×800, `imagejpeg` 85; `exif_read_data` mavjud bo'lsa JPEG burilishini tuzatish, yo'q bo'lsa — README'da eslatma).
- [ ] **Step 4:** Run → PASS; suite yashil.
- [ ] **Step 5: Commit** — `feat(guvohnoma): o'quvchi rasmi`.

### Task 6: Backend — ochiq sahifa va onlayn test javobi

**Files:**
- Modify: `app/Http/Controllers/Api/Public/CertificateController.php`
- Test: `tests/Feature/Guvohnoma/PublicGuvohnomaTest.php`; `tests/Feature/Certificates/PublicCertificateApiTest.php` (74, 77-qatorlar: `Hujjat topilmadi`)

**Interfaces:**
- Produces: `GET /public/certificates/{code}` — mavjud maydonlar + `kind`; guvohnomada `profession`, `qualification_rank`, `theory_hours`, `practical_hours`. Yuklab olish xabari va fayl nomi turga qarab. `certificate.kind` onlayn test `show`/`submit` javoblarida (`publicSummary`, Task 1).

- [ ] **Step 1: Failing testlar:**
  - `test_show_guvohnoma` — `kind='guvohnoma'`, `profession`, `qualification_rank`, `theory_hours`, `practical_hours` qaytadi.
  - `test_unsigned_guvohnoma_download_404` — `message` = `Guvohnoma hali imzolanmagan`; imzolangan → 200, `Content-Disposition` da `guvohnoma-`.
  - `test_unknown_code_404` — `Hujjat topilmadi`.
  - `test_online_submit_returns_kind` — guvohnoma guruhida o'tgan test → `certificate.kind = 'guvohnoma'`; qayta `GET` sessiya → ham.
- [ ] **Step 2:** FAIL. **Step 3:** Implement. **Step 4:** PASS; suite yashil.
- [ ] **Step 5: Commit** — `feat(guvohnoma): ochiq tekshiruv va onlayn test javobi`.

### Task 7: Frontend — guruh shakli va imtihon sahifasi

**Files:**
- Create: `frontend/muhofaza/src/utils/documentKind.js`, `src/utils/documentKind.test.js`
- Modify: `src/views/exams/PeriodicExamsView.vue`, `src/views/exams/ExamDetailView.vue`

**Interfaces:**
- Produces: `KIND_OPTIONS` (`[{value:'certificate', title:'Sertifikat'}, {value:'guvohnoma', title:'Guvohnoma'}]`), `kindNoun(kind)` → `sertifikat`|`guvohnoma`, `kindTitle(kind)` → `Sertifikat`|`Guvohnoma`, `kindFilePrefix(kind, plural=false)`, `GRADE_OPTIONS` (4 baho, o'zbekcha). Noma'lum/bo'sh `kind` → sertifikat.

- [ ] **Step 1: Failing test** — `documentKind.test.js`: `kindNoun('guvohnoma') === 'guvohnoma'`, `kindNoun(undefined) === 'sertifikat'`, `kindTitle('certificate') === 'Sertifikat'`, `kindFilePrefix('guvohnoma', true) === 'guvohnomalar'`.
- [ ] **Step 2:** `node --test src/utils/documentKind.test.js` → FAIL. **Step 3:** Implement util.
- [ ] **Step 4:** `PeriodicExamsView`: "Hujjat turi" `v-select`; `certificate` → "Sertifikat turi" (avvalgidek); `guvohnoma` → Kasb, Razryad, Nazariy soat, Amaliy soat, Bayonnoma raqami, Bayonnoma sanasi (`type="date"`, `slice(0,10)`); tahrirlashda tur o'zgargan va `numbered_certificates_count > 0` bo'lsa `ConfirmDialog`: `{N} ta hujjatning raqami o'chadi. Davom etasizmi?`; 422 xabari umumiy snackbar orqali.
- [ ] **Step 5:** `ExamDetailView`: kartada guvohnoma guruhida Kasb, Razryad, Bayonnoma (`№ 45, 23.12.2026`); tugma `Guvohnoma yaratish`/`Sertifikat yaratish`; ogohlantirish sarlavhasi `Hujjatlarda ba'zi ma'lumotlar bo'sh qoldi:`; natijalar jadvalida "Amaliy baho" ustuni (faqat guvohnoma, `GradeBadge`, bo'sh → `—`); hujjat ustuni sarlavhasi `kindTitle`; natija oynasida "Amaliy baho" (faqat guvohnoma, `clearable`); `PUT` javobidagi `warning` → snackbar (warning rangi).
- [ ] **Step 6:** `npm run build` → `✓ built`; util testi PASS.
- [ ] **Step 7: Commit** — `feat(guvohnoma): guruh shakli va imtihon sahifasi`.

### Task 8: Frontend — ro'yxat, oynalar, ochiq sahifalar

**Files:**
- Modify: `src/views/certificates/CertificatesView.vue`, `src/components/certificates/CertificateNumberDialog.vue`, `src/components/certificates/BulkPrintDialog.vue`, `src/components/layout/AppSidebar.vue`, `src/router/index.js` (UX'dan kelgan `meta.title` bo'lsa), `src/views/public/CertificateVerifyView.vue`, `src/views/public/TestSessionView.vue`, `src/views/settings/CertificateSettingsView.vue`

**Interfaces:**
- Consumes: Task 7 util; Task 3/6 API (`kind`).

- [ ] **Step 1:** `CertificatesView`: sarlavha `Sertifikat va guvohnomalar`; "Turi" filtri (`kind` so'rov parametri) va ustuni (chip `kindTitle`); o'chirish tasdig'i `№ X {kindNoun}i va uning fayllari o'chiriladi.`; tugma sarlavhalari turga qarab (`Avval guvohnoma raqamini kiriting`).
- [ ] **Step 2:** `CertificateNumberDialog`: sarlavha va maydon `{kindTitle} raqami`, fayl `{kindFilePrefix}-{raqam}.pdf`. `BulkPrintDialog`: fayl `{kindFilePrefix(kind, true)}-{examId}.pdf`, bo'sh holat `Imzolanmagan {kindNoun} yo'q`.
- [ ] **Step 3:** Sidebar va route sarlavhasi `Sertifikat va guvohnomalar` (sig'masa — `Sertifikat/guvohnoma`). `CertificateSettingsView`: "Muassasa nomi" ostida `Guvohnomada ham ishlatiladi`.
- [ ] **Step 4:** `CertificateVerifyView`: `{kindTitle} haqiqiy`, `{kindTitle} topilmadi`; guvohnomada qatorlar: F.I.O., №, Kasb, Razryad, Kurs muddati, Muassasa, Berilgan sana; tugma `Imzolangan {kindNoun}ni yuklab olish`. `TestSessionView`: `Guvohnomangiz yaratildi. Mas'ul shaxslar raqam berib imzolagandan so'ng shu havolada yuklab olishingiz mumkin.`, `Guvohnoma tayyorlanmoqda — imzo kutilmoqda`, `Guvohnoma № X — imzo kutilmoqda`, `Guvohnomani yuklab olish` (sertifikat matnlari o'zgarmaydi).
- [ ] **Step 5:** `npm run build` → `✓ built`.
- [ ] **Step 6: Commit** — `feat(guvohnoma): ro'yxat, raqam oynalari va ochiq sahifalar`.

### Task 9: Frontend — o'quvchi rasmi, README, yakuniy brauzer tekshiruvi

**Files:**
- Create: `frontend/muhofaza/src/components/employees/EmployeePhoto.vue`
- Modify: `src/views/employees/EmployeesView.vue`, `src/views/employees/EmployeeDetailView.vue`, `README.md`

**Interfaces:**
- Consumes: Task 5 API.
- Produces: `<EmployeePhoto :employee-id="id|null" :has-photo="bool" editable v-model:pending-file="file" @changed />` — mavjud xodimda rasmni `api.get(..., {responseType:'blob'})` bilan ko'rsatadi, yuklaydi/o'chiradi; `employeeId` null bo'lsa faylni `pendingFile` ga saqlaydi (oldindan ko'rish `URL.createObjectURL`). Qabul: `.jpg,.jpeg,.png`.

- [ ] **Step 1:** Komponent; `EmployeesView` oynasida (yangi xodim saqlangach `pendingFile` → `POST /employees/{id}/photo`; rasm yuklanmasa xodim saqlangan qoladi, xato snackbar'da); `EmployeeDetailView` da avatar o'rniga rasm, "Rasm yuklash"/"O'chirish". `GET /employees` javobida `photo_path` bor (rasm bor-yo'qligi uchun).
- [ ] **Step 2:** README: "Guvohnoma" bo'limi (guruhda tur, amaliy baho, raqam, rasm; EXIF eslatmasi kerak bo'lsa).
- [ ] **Step 3:** `npm run build` → `✓ built`.
- [ ] **Step 4: Brauzer tekshiruvi** (Playwright, `channel: 'chrome'`; dev API va Vite worktree'dan, `muhofaza` bazasida vaqtinchalik ma'lumot — oxirida o'chiriladi): admin va operator, 1400 va 375 px:
  - guruh yaratish → turi Guvohnoma → maydonlar almashadi; tur almashganda raqamli hujjat bo'lsa tasdiq chiqadi;
  - natijaga amaliy baho → "Guvohnoma yaratish" → ogohlantirishlar;
  - raqam berish → PDF yuklanadi; ommaviy chop etish `0000052` → `0000053`;
  - Sertifikatlar sahifasida tur filtri; QR sahifasi `Guvohnoma haqiqiy`; onlayn test sahifasi xabari;
  - xodim rasmini yuklash → PDF'da rasm; konsolda xato yo'q.
- [ ] **Step 5: Commit** — `feat(guvohnoma): o'quvchi rasmi, README`.
