# SMS xabarnoma — imzolangan sertifikat haqida (qisqa dizayn)

**Sana:** 2026-12-23 · **Holat:** foydalanuvchi tasdiqlagan ("hammaga bir xil matn, boshlayver")

## Maqsad va sabab

O'quvchi sertifikati uchun ofisga kelmasin: imzolangan nusxa tizimga yuklanishi bilan unga SMS boradi — tabrik va sertifikatni yuklab olish uchun qisqa havola. SMS smsxabarnoma.uz orqali yuboriladi. Xizmatni har tashkilot uchun **admin** yoqadi (platforma tashkilotlarga qo'shimcha xizmat sifatida beradi). Barcha SMS bitta platforma hisobidan (bitta API kalit) ketadi.

**Maqsadlar**
- Imzoli nusxa birinchi marta yuklanganda, SMS yoqilgan tashkilotda, telefoni bor o'quvchiga avtomatik SMS.
- Qisqa havola imzolangan sertifikatni telefonda ochadi/yuklaydi.
- Operator har sertifikatning SMS holatini ko'radi va xato bo'lsa qayta yuboradi.
- Admin tashkilotlar sahifasida SMS'ni yoqadi/o'chiradi.

**Maqsad emas:** tashkilot o'z matnini yozishi (foydalanuvchi qarori: hammaga bir xil matn); har tashkilotning o'z API kaliti; SMS balansini tizimda ko'rsatish; tashkilotlarga SMS uchun hisob-kitob hisoboti (jurnalda `organization_id` bor — keyin qo'shish mumkin); test havolasini SMS bilan yuborish.

**Anti-maqsad:** imzoli nusxa yuklash SMS xizmati sababli sekinlashishi yoki buzilishi; bir o'quvchiga bir sertifikat uchun bilmasdan ikki marta pul to'lab SMS ketishi; imzolanmagan sertifikat qisqa havola orqali chiqib ketishi.

## smsxabarnoma.uz API (sayt hujjatidan, 2026-12-23)

- `POST https://smsxabarnoma.uz/api/v1/sms/send`, sarlavha `X-API-Key: sk_...`, JSON `{"phone":"998901234567","text":"...","externalId":"...","callbackUrl":"..."}`, ixtiyoriy `Idempotency-Key` sarlavhasi (takroriy so'rovda yangi SMS yaratilmaydi, pul yechilmaydi).
- Javob: `{"id","phone","parts","cost","status":"QUEUED",...}`. Holatlar: `PENDING_REVIEW`, `QUEUED`, `ASSIGNED`, `SENT`, `DELIVERED`, `UNDELIVERED`, `FAILED` (FAILED da pul qaytariladi).
- Xatolar: `400` (noto'g'ri so'rov, `CONTENT_BLOCKED`), `401` (kalit yaroqsiz), `402` (`INSUFFICIENT_BALANCE`, `SUBSCRIPTION_UNPAID`), `403` (`ACCOUNT_BLOCKED`).
- Webhook: holat o'zgarganda `callbackUrl` ga POST `{"id","externalId","phone","status","parts","cost","error","sentAt","deliveredAt","failedAt"}` (3 martagacha urinish). Imzo yo'q.
- Lotin: 160 belgi = 1 SMS (uzunida 153/qism). `o‘`, `g‘` dagi belgilar avtomatik `'` ga almashtiriladi.

## Yondashuvlar

- **Yuborish vaqti.** (A, tanlandi) Javobdan keyin, shu so'rov jarayonida (`dispatch()->afterResponse()`): qo'shimcha konteyner kerak emas, yuklash kutmaydi, SMS bir zumda ketadi. (B) Navbat va worker konteyneri: ishonchliroq qayta urinish, lekin yangi xizmat va deploy sozlamasi. (C) Scheduler har daqiqada "kutilayotgan"larni yuboradi: 1 daqiqagacha kechikish. A da vaqtinchalik xato "Xato" holatida qoladi va operator qayta yuboradi — bu yetarli.
- **Holat qayerda saqlanadi.** (A, tanlandi) Alohida `sms_messages` jurnali: qayta yuborishlar tarixi, webhook uchun provider `id` bo'yicha qidirish, keyin tashkilot bo'yicha SMS sonini hisoblash mumkin. (B) `certificates` ga ustunlar: oddiyroq, lekin tarix yo'qoladi va SMS sertifikatga qattiq bog'lanadi.
- **Qisqa havola.** (A, tanlandi) `certificates.short_code` (8 belgi) va `/s/{code}` → imzoli faylga yo'naltirish. (B) Mavjud 32 belgili QR kodini ishlatish: havola ~70 belgi, SMS 2 qismga chiqadi.
- **API kaliti.** (A, tanlandi) Bitta kalit serverda (`.env`). (B) Har tashkilot o'z kaliti — foydalanuvchi so'zidan ("admin qaysi tashkilot uchun yoqishni tanlasin") platforma to'laydi degan o'qish; B kerak emas.

## Qarorlar

### Ma'lumotlar
- `organizations.sms_enabled` — boolean, default `false`. `Organization` `$fillable`/`$casts`; `OrganizationController` `store`/`update` da `sms_enabled => sometimes|boolean` (bu marshrutlar allaqachon faqat admin).
- `certificates.short_code` — `string(16)`, nullable, unique. SMS tayyorlanayotganda (yo'q bo'lsa) yaratiladi: `Str::random(8)` (harf+raqam), to'qnashuvda qayta urinish.
- `sms_messages` (yangi):
  `id`, `organization_id` (FK cascadeOnDelete), `certificate_id` (FK nullable, **nullOnDelete** — jurnal qoladi), `phone` (string 20, nullable), `text` (text), `status` (string 20), `error` (string, nullable), `provider_id` (string 64, nullable, index), `parts` (unsignedTinyInteger, nullable), `sent_by` (FK users nullable nullOnDelete — qo'lda yuborganda), `sent_at`, `delivered_at` (nullable timestamp), timestamps.
- `Certificate::latestSms()` — `hasOne(SmsMessage)->latestOfMany()`.

### Holatlar (bizniki)
| status | Ma'nosi | Ro'yxatdagi yorliq |
|---|---|---|
| `pending` | Yaratildi, fonda yuborilmoqda | Yuborilmoqda |
| `queued` | Provider qabul qildi (`PENDING_REVIEW`, `QUEUED`, `ASSIGNED`) | Navbatda |
| `sent` | `SENT` | Yuborildi |
| `delivered` | `DELIVERED` | Yetkazildi |
| `undelivered` | `UNDELIVERED` | Yetkazilmadi |
| `failed` | `FAILED`, HTTP xato, kalit yo'q, tarmoq xatosi | Xato (sababi `error` da) |
| `skipped` | Telefon yo'q yoki noto'g'ri — provayderga yuborilmadi | Telefon yo'q / noto'g'ri |

Webhook holatni faqat oldinga suradi: yakuniy holat (`delivered`, `undelivered`, `failed`) `queued`/`sent` ga qaytmaydi.

### Matn (hammaga bir xil)
`Tabriklaymiz, {F.I.}! Imtihondan muvaffaqiyatli o'tdingiz, sertifikatingiz tayyor: {havola}`
- `{F.I.}` — sertifikatdagi `full_name` ning birinchi ikki so'zi (familiya va ism; otasining ismi tushiriladi — 1 SMS ichida qolish uchun). `‘ ’ ʻ ʼ` → `'`.
- `{havola}` — `{APP_URL}/s/{short_code}`, masalan `https://mehnatmuhofazasi.uz/s/Ab3dE9K2`. Umumiy uzunlik odatda ~125–135 belgi.

### Telefon
Raqamdan faqat raqamlar olinadi; 9 xonali bo'lsa oldiga `998` qo'shiladi; natija 12 xonali va `998` bilan boshlanmasa — `skipped`, xato "Telefon raqami noto'g'ri". Bo'sh bo'lsa — `skipped`, "Telefon raqami yo'q".

### Qachon yuboriladi
- **Avtomatik:** `uploadSigned` da, sertifikat **oldin imzolanmagan** bo'lsa (birinchi yuklash) va imtihon tashkilotida `sms_enabled = true` bo'lsa. Imzoli fayl almashtirilsa — yuborilmaydi. SMS yoqilishidan oldin imzolanganlarga avtomatik ketmaydi.
- **Qo'lda:** `POST /api/certificates/{id}/sms` (admin yoki o'z tashkilotining operatori; auditor — yo'q, `deny.auditor` guruhi). Shartlar: sertifikat imzolangan (aks holda 422 "Sertifikat hali imzolanmagan"), tashkilotda SMS yoqilgan (422 "Bu tashkilot uchun SMS xizmati yoqilmagan"), oxirgi SMS yo'q yoki `failed`/`undelivered`/`skipped` (aks holda 422 "SMS allaqachon yuborilgan"). Bu SMS yoqilishidan oldin imzolanganlarga ham yuborish imkonini beradi.
- Har ikkala holatda: `sms_messages` qatori yaratiladi (`pending` yoki `skipped`), so'ng `pending` uchun yuborish ishi javobdan keyin bajariladi.

### Yuborish (`App\Services\SmsXabarnoma` + `SendCertificateSms` job)
- Config: `services.smsxabarnoma.url` (default `https://smsxabarnoma.uz/api/v1`), `services.smsxabarnoma.key` (`SMSXABARNOMA_API_KEY`). `.env.example` va `.env.docker` ga bo'sh qiymat bilan qo'shiladi.
- Kalit bo'sh → `failed`, "SMS API kaliti sozlanmagan" (HTTP so'rov yuborilmaydi).
- So'rov: `Http::timeout(15)`, `X-API-Key`, `Idempotency-Key: muhofaza-sms-{sms_message_id}`, `externalId: sms-{id}`, `callbackUrl` faqat `APP_URL` `https://` bilan boshlansa.
- Muvaffaqiyat → `provider_id`, `parts`, `status` (xaritalab), `sent_at = now()`.
- Xato → `failed`, `error` o'zbekcha: `INSUFFICIENT_BALANCE` → "SMS balansi yetarli emas"; `SUBSCRIPTION_UNPAID` → "SMS xizmati to'lovi o'tmagan"; `CONTENT_BLOCKED` → "SMS matni moderatsiyadan o'tmadi"; `ACCOUNT_BLOCKED` → "SMS hisobi bloklangan"; 401 → "SMS API kaliti noto'g'ri"; tarmoq/timeout → "SMS xizmatiga ulanib bo'lmadi"; boshqasi → "SMS xizmati xatosi (HTTP {kod})". Xato javob tanasi aniq hujjatlanmagan — kodlar tanadan matn sifatida qidiriladi (mening qarorim). Xato `Log::warning` ga ham yoziladi.
- Job ichidagi istisno hech qachon yuklash javobini buzmaydi (javob allaqachon ketgan).

### Webhook
- `POST /api/public/sms/callback/{token}`, auth yo'q, `throttle:120,1`. `token` = `hash_hmac('sha256', 'smsxabarnoma-callback', APP_KEY)` ning birinchi 32 belgisi; noto'g'ri → 403. Provider imzo bermagani uchun shu maxfiy yo'l himoya qiladi (mening qarorim).
- `id` bo'yicha `sms_messages.provider_id` topiladi; topilmasa 200 (provayder qayta urinmasin). Holat xaritalanadi va faqat oldinga suriladi; `deliveredAt` → `delivered_at`; `error` → `error` (FAILED/UNDELIVERED da).

### Qisqa havola
- `GET /s/{code}` (`routes/web.php`, `web` middleware guruhisiz — sessiya yaratilmasin, `throttle:60,1`).
- Topildi va imzolangan → 302 `/api/public/certificates/{public_code}/download` (mavjud ochiq endpoint, imzoli faylni `inline` beradi).
- Topildi, imzolanmagan (masalan, keyin o'chirib qayta yaratilgan) → 302 `/sertifikat/{public_code}` (tekshirish sahifasi).
- Topilmadi → 404, oddiy matn "Sertifikat topilmadi".
- Nginx: `location ^~ /s/` → php-fpm (`/api` bloki kabi).

### Interfeys
- **Tashkilotlar** (admin): jadvalda "SMS" ustuni (Yoqilgan / O'chiq chip); tahrirlash oynasida `v-switch` "SMS xabarnoma" va izoh "Imzoli sertifikat yuklanganda o'quvchiga SMS boradi".
- **Sertifikatlar:** "SMS" ustuni — `latest_sms` holati chip bilan (rang: delivered — yashil, queued/sent/pending — ko'k, failed/undelivered — qizil, skipped — kulrang), `error` tooltip'da; SMS yoqilmagan tashkilot va SMS yo'q bo'lsa "—". "SMS yuborish" tugmasi (`mdi-message-text`) qo'lda yuborish shartlari bajarilganda ko'rinadi. Imzoli nusxa yuklanganda, SMS yaratilgan bo'lsa xabar: "… imzoli nusxa yuklandi, o'quvchiga SMS yuborilmoqda" (skipped bo'lsa: "… SMS yuborilmadi: telefon raqami yo'q").
- `GET /api/certificates` har sertifikat bilan `latest_sms` (`status`, `error`, `sent_at`, `delivered_at`) va `employee.organization.sms_enabled` ni qaytaradi; `uploadSigned` va qo'lda yuborish javobi ham `latest_sms` bilan.

## Quruvchiga qoldirilgan
Fayl/metod nomlarining ichki tafsilotlari, chip ranglari va tugma joylashuvining mayda tafsilotlari.

## Testlar
`Http::fake` bilan: birinchi yuklashda SMS ketadi (to'g'ri telefon, matn, havola, sarlavhalar); SMS o'chiq tashkilotda ketmaydi; qayta yuklashda ketmaydi; telefon yo'q/noto'g'ri → `skipped`, HTTP so'rov yo'q; 9 xonali raqamga 998 qo'shiladi; kalit yo'q → `failed`; 402 `INSUFFICIENT_BALANCE` → o'zbekcha xato; tarmoq xatosi → `failed`, yuklash 200; qo'lda yuborish shartlari (imzolanmagan, o'chiq, delivered → 422; failed → yuboradi; boshqa tashkilot operatori → 403; auditor → 403); webhook (to'g'ri token holatni yangilaydi, noto'g'ri → 403, noma'lum id → 200, yakuniy holat orqaga qaytmaydi); qisqa havola (imzolangan → yuklab olishga, imzolanmagan → tekshirish sahifasiga, yo'q → 404); admin `sms_enabled` ni o'zgartiradi, operator — yo'q; mavjud testlar yashil.
