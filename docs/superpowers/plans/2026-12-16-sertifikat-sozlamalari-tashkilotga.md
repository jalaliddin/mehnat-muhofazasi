# Sertifikat sozlamalari — har tashkilotga — amalga oshirish rejasi

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Har bir tashkilot o'z nomidan sertifikat beradi: sertifikat sozlamalari (muassasa, 3 imzolovchi, shahar) tashkilotga tegishli, raqam tashkilot ichida yagona.

**Architecture:** `certificate_settings.organization_id` (har tashkilotga bitta yozuv, mavjud global yozuv har tashkilotga nusxalanadi); `certificates.organization_id` va unique (`organization_id`, `number`). Ruxsat `App\Support\OrgScope` orqali. Vue'da sozlamalar sahifasi operatorga ochiladi.

**Tech Stack:** Laravel 13 / PHP 8.3, MySQL 8, Vue 3 + Vuetify 3.

**Spec:** `docs/superpowers/specs/2026-12-16-sertifikat-sozlamalari-tashkilotga-design.md`

## Global Constraints

- Branch `feature/sertifikat-sozlamalari`. Testlar Docker'da: `/tmp/claude-1000/s/015816331087/scratchpad/devenv/php.sh php artisan test --colors=never` (backend papkasidan). Har task oxirida butun to'plam yashil; frontend taskida `npm run build` → `✓ built`.
- Migratsiyalar qayta ishga tushirishga chidamli (`hasColumn`, `getIndexes`, `getForeignKeys`); DDL tranzaksiyadan tashqarida.
- Xabarlar (aynan): `Tashkilotni tanlang` · `Bu raqam boshqa sertifikatga berilgan` · `Sertifikat sozlamalari to'ldirilmagan`.
- Allaqachon chiqarilgan sertifikatlarning `data`, PDF va QR'i o'zgarmaydi.

## Review Focus

1. Admin `organization_id` siz sozlama so'rasa/yozsa → 422 `Tashkilotni tanlang`; operator boshqa tashkilot `organization_id` si bilan → 403 (Task 1 testi).
2. A va B bir xil raqam beradi — ikkalasi OK; ommaviy raqamlashda boshqa tashkilotdagi bir xil raqam xato bermaydi (Task 2 testi).
3. Migratsiya: global yozuv yo'q (yangi o'rnatish) yoki tashkilot yo'q bo'lsa ham yiqilmaydi; qayta ishga tushirish yozuvlarni ko'paytirmaydi (Task 1 testi).
4. Sertifikat qayta yaratilganda (imzolanmagan) yangi tashkilot sozlamasi olinadi; imzolangani o'zgarmaydi (mavjud testlar).
5. Tashkilotsiz operator sozlamalarga kira olmaydi (403) (Task 1 testi).

---

### Task 1: Sozlamalar tashkilotga (backend)

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_16_000003_scope_certificate_settings_to_organizations.php`
- Modify: `app/Models/CertificateSetting.php` (`current()` → `forOrganization(int $orgId): self`), `app/Http/Controllers/Api/CertificateSettingController.php`, `app/Services/CertificateService.php` (`buildData`, `missingFieldWarnings` — imtihon tashkiloti), `routes/api.php` (sozlamalar route'lari `role:admin` guruhidan chiqadi), mavjud testlar (`CertificateServiceTest`, `CertificateModelTest`, `CertificateSettingsApiTest`) `forOrganization` ga moslanadi.
- Test: `backend/muhofaza/tests/Feature/Isolation/CertificateSettingsIsolationTest.php`

**Interfaces:**
- Produces: `CertificateSetting::forOrganization(int $orgId): CertificateSetting`; API `GET /api/certificate-settings?organization_id=X`, `PUT /api/certificate-settings {organization_id?, ...FIELDS}` → yozuv (`organization_id` bilan).

- [ ] **Step 1: Failing tests:**
  - `test_certificate_uses_exam_organization_settings` — A va B sozlamalari har xil `institution_name`; A natijasi sertifikati `data.institution_name` = A niki, B niki = B.
  - `test_operator_reads_and_updates_only_own_settings` — A operatori: GET (paramsiz) → A yozuvi; PUT → A yangilanadi; `organization_id=B` bilan GET/PUT → 403, B o'zgarmaydi.
  - `test_admin_must_choose_organization` — admin GET/PUT `organization_id` siz → 422 `errors.organization_id.0` = `Tashkilotni tanlang`; `organization_id=B` → B yozuvi.
  - `test_operator_without_organization_is_forbidden` — GET/PUT → 403.
  - `test_missing_warning_uses_exam_organization` — A to'liq, B bo'sh: B imtihoni ogohlantirishida `Sertifikat sozlamalari to'ldirilmagan` bor, A da yo'q.
  - `CertificateSettingsMigrationTest::test_global_row_copied_to_every_org_and_rerunnable` (`DatabaseMigrations`): migratsiyani orqaga qaytarib, global yozuv + 2 tashkilot yaratib, `up()` → 2 yozuv, qiymatlar nusxa; `up()` yana → 2 yozuv; global yozuv/tashkilot yo'q holatda `up()` yiqilmaydi.
- [ ] **Step 2:** FAIL → **Step 3:** amalga oshirish → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(certificates): sertifikat sozlamalari har tashkilotga`.

### Task 2: Raqam tashkilot ichida yagona

**Files:**
- Create: `backend/muhofaza/database/migrations/2026_12_16_000004_scope_certificate_numbers_to_organizations.php` (`certificates.organization_id` qo'shiladi, `periodic_exams` dan to'ldiriladi, NOT NULL + FK cascade; unique `number` → unique(`organization_id`,`number`))
- Modify: `app/Models/Certificate.php` (fillable), `app/Services/CertificateService.php` (`createWithNumbers` org o'rnatadi; `setNumber` tekshiruvi org ichida), `app/Http/Controllers/Api/CertificateController.php` (`updateNumber` unique qoidasi va `updateNumbers` tekshiruvi org ichida), `tests/Concerns/CertificateFixtures.php` (`makeCertificate` org o'rnatadi), `CertificateServiceTest` (xom insert'ga `organization_id`).
- Test: `backend/muhofaza/tests/Feature/Isolation/CertificateNumberScopeTest.php`

- [ ] **Step 1: Failing tests:**
  - `test_same_number_allowed_in_different_organizations` — A va B sertifikatlariga `PUT /api/certificates/{id}/number {number: '0451'}` → ikkalasi 200.
  - `test_duplicate_number_rejected_within_organization` — A ichida ikkinchisiga `0451` → 422 `Bu raqam boshqa sertifikatga berilgan`.
  - `test_bulk_numbers_ignore_other_organizations` — B da `0451` bor; A ommaviy `items: [{id: A1, number: '0451'}]` → 200.
  - `test_issued_certificate_carries_exam_organization` — `issue()` → `organization_id` = imtihon tashkiloti.
- [ ] **Step 2:** FAIL → **Step 3** → **Step 4:** butun to'plam PASS.
- [ ] **Step 5: Commit** — `feat(certificates): sertifikat raqami tashkilot ichida yagona`.

### Task 3: Interfeys va hujjat

**Files:**
- Modify: `frontend/muhofaza/src/views/settings/CertificateSettingsView.vue` (admin: tashkilot tanlovi, sozlamalar shu tashkilot uchun yuklanadi/saqlanadi; operator: o'z tashkiloti, tanlovsiz; "Sertifikat turlari" bo'limi faqat admin), `src/components/layout/AppSidebar.vue` ("Sertifikat sozlamalari" operatorga ham), `README.md` (Sertifikatlar bo'limi: sozlamalar har tashkilotda, raqam tashkilot ichida).
- [ ] **Step 1:** O'zgarishlar. **Step 2:** `npm run build` → `✓ built`.
- [ ] **Step 3: Playwright:** operator — sidebar'da sahifa bor, o'z tashkiloti sozlamasini saqlaydi, turlar jadvali yo'q; admin — tashkilot tanlab boshqa tashkilot sozlamasini ko'radi/saqlaydi, tanlovsiz saqlash bloklangan. Vaqtinchalik o'zgarishlar qaytariladi.
- [ ] **Step 4: Commit** — `feat(certificates): sozlamalar sahifasi tashkilot bo'yicha`.
