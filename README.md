# Mehnat Muhofazasi Tizimi

Mehnat muhofazasi va sanoat xavfsizligi bo'yicha davriy imtihonlarni boshqarish tizimi — [mehnatmuhofazasi.uz](https://mehnatmuhofazasi.uz).

## Texnologiyalar

| Qism | Texnologiya |
|------|-------------|
| Backend | Laravel 13 (PHP 8.3) |
| Frontend | Vue 3 + Vuetify 3 + Pinia |
| Ma'lumotlar bazasi | MySQL 8.0 |
| Web-server | Nginx |
| Konteyner | Docker + Docker Compose |

---

## Tezkor ishga tushirish (Docker)

### Talablar

- [Docker](https://docs.docker.com/get-docker/) 24+
- [Docker Compose](https://docs.docker.com/compose/) v2+

### 1. Loyihani yuklab oling

```bash
git clone <repo-url> mehnatmuhofazasi.uz
cd mehnatmuhofazasi.uz
```

### 2. `.env` faylini tayyorlang

```bash
cp .env.example .env
```

`.env` ichida kerakli qiymatlarni o'zgartiring:

```env
APP_PORT=80          # Sayt porti (http://localhost)
DB_DATABASE=muhofaza
DB_PASSWORD=secret   # MySQL root paroli
DB_PORT=3306
```

### 3. Backend `.env.docker` ni sozlang

```bash
# backend/muhofaza/.env.docker faylida APP_KEY ni o'zgartiring
# Yangi kalit generatsiya qilish uchun:
# docker run --rm php:8.3-alpine php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

### 4. Konteynerlarni yarating va ishga tushiring

```bash
docker compose up -d --build
```

> Birinchi marta build **5–10 daqiqa** olishi mumkin (npm install + composer install).

### 5. Tayyor!

| Manzil | Tavsif |
|--------|--------|
| http://localhost | Dastur (Vue SPA) |
| http://localhost/api | Backend API |
| http://localhost/health | Nginx holati |

---

## Login ma'lumotlari (default)

> Seeder ishga tushirilgandan keyin:

```
Admin:    admin      / admin123   (barcha tashkilotlar)
Operator: urgench_op / pass123    (Markaziy Apparat)
Operator: xiva_op    / pass123    (Xiva GTS)
```

Agar seeder ishlamagan bo'lsa, qo'lda ishga tushiring:

```bash
docker compose exec app php artisan db:seed
```

---

## Sertifikatlar

Testdan o'tgan o'quvchiga tizim sertifikatni PDF ko'rinishida, QR kod bilan yaratadi. Sertifikat **turi** davriy imtihonda tanlanadi va soat, sarlavha hamda kurs matnini belgilaydi. Boshlang'ich turlar: 36 soatlik malaka oshirish, 36 soatlik o'qish, 72 soatlik malaka oshirish, 288 soatlik qayta tayyorlov — ularni admin "Sertifikat sozlamalari"da tahrirlaydi va yangisini qo'shadi.

**Jarayon:**

1. O'quvchi onlayn testdan o'tadi (baho "qoniqarsiz" emas) va sertifikat avtomatik yaratiladi — hali **raqamsiz**. Qo'lda kiritilgan natijalar uchun imtihon sahifasidagi **"Sertifikat yaratish"** tugmasi ishlatiladi. Ro'yxatdan o'tish raqami avtomatik beriladi.
2. Admin yoki operator sertifikat **raqamini (№) qo'lda kiritadi** va PDF ni yuklab oladi:
   - bittasi — **Sertifikatlar** sahifasidagi 📄 tugmasi (raqam so'raladi);
   - imtihon bo'yicha hammasi — **"Imzolash uchun chop etish (PDF)"**: ro'yxatda har biriga raqam, "Birinchi raqam" + **"Ketma-ket to'ldirish"** bo'sh kataklarni to'ldiradi (raqamning oxirgi soni oshiriladi: `MM-0451` → `MM-0452`).

   Raqamsiz PDF yuklab olinmaydi. Raqam **tashkilot ichida** takrorlanmaydi (ikki tashkilot bir xil raqam bera oladi); imzolangan sertifikat raqami o'zgarmaydi. Chop etilgach mas'ul shaxslar imzolaydi va muhr bosiladi.
3. Skanerlangan imzoli nusxa (PDF/JPG/PNG, 10 MB gacha) **Sertifikatlar** sahifasida ⬆️ tugmasi orqali yuklanadi.
4. O'quvchi test havolasini qayta ochib sertifikatni yuklab oladi. QR kod `https://mehnatmuhofazasi.uz/sertifikat/{kod}` tekshirish sahifasini ochadi va u yerdan imzoli nusxani yuklab olish mumkin.

**Birinchi deploydan keyin to'ldiring:**

- **Sertifikat sozlamalari** — har tashkilotning o'ziniki (sertifikat shu tashkilot nomidan chiqadi): ta'lim muassasasi nomi, 3 imzolovchining F.I.O., shahar. Operator o'z tashkilotinikini, admin tashkilotni tanlab istalganinikini tahrirlaydi. Yangilashda oldingi umumiy sozlama barcha mavjud tashkilotlarga nusxalanadi; yangi tashkilot bo'sh sozlama bilan boshlanadi.
- **Imtihon turlari:** "Dastur nomi".
- **Davriy imtihonlar:** "Kurs boshlanishi", "Kurs tugashi" va **"Sertifikat turi"**. Yangilashda eski "Soat hajmi" 36/72/288 bo'lgan imtihonlarga tur avtomatik qo'yiladi (36 → "36 soatlik malaka oshirish"); qolganlarida turni qo'lda tanlang.

To'ldirilmagan maydonlar sertifikatda `____` bo'lib chiqadi. To'ldirgandan keyin imzolanmagan sertifikatlarni "Sertifikat yaratish" tugmasi bilan qayta yaratish mumkin (raqam va QR o'zgarmaydi). Oldin berilgan avtomatik raqamlar (`2026-0001` kabi) saqlanadi.

> **Muhim:** QR havolasi `APP_URL` dan olinadi. Productionda `backend/muhofaza/.env.docker` ichida `APP_URL=https://mehnatmuhofazasi.uz` bo'lishi shart. Fayllar `storage/app/private/certificates/` da saqlanadi (Docker'da `app_storage` volume).

## Guvohnoma

Davriy imtihon sertifikat o'rniga **guvohnoma** bera oladi (ishchi kasblari bo'yicha qayta tayyorlov, malaka oshirish). Guvohnoma — A4 albom, ikki betli, o'zbek lotinida, QR kod bilan.

1. **Guruhda tur.** Davriy imtihon shaklida **"Hujjat turi" → Guvohnoma** tanlanadi va "Sertifikat turi" o'rniga Kasb, Razryad, Nazariy soat, Amaliy soat, Bayonnoma raqami va sanasi kiritiladi (kurs sanalari ikkala turda ham bor). Raqamli, imzolanmagan hujjati bor guruhda tur almashtirilsa, tizim tasdiq so'raydi; imzolangan hujjat bo'lsa turni o'zgartirib bo'lmaydi.
2. **Amaliy baho.** Onlayn test faqat nazariy bahoni beradi. Amaliy bahoni imtihon sahifasida natijani tahrirlab kiritasiz. "Qoniqarsiz" bo'lsa guvohnoma berilmaydi (imzolanmagani o'chiriladi). Keyin **"Guvohnoma yaratish"** tugmasi yetishmayotgan ma'lumotlarni ogohlantirish qilib ko'rsatadi.
3. **Raqam.** Sertifikatdagi kabi qo'lda kiritiladi (bittalab yoki ommaviy chop etishda ketma-ket to'ldirib). Sertifikat va guvohnoma raqamlari alohida hisoblanadi: tashkilot ichida har turda takrorlanmaydi. Ro'yxat — **Sertifikat va guvohnomalar** sahifasi ("Turi" filtri). QR sahifasi manzili o'zgarmagan (`/sertifikat/{kod}`) va "Guvohnoma haqiqiy" deydi.
4. **O'quvchi rasmi (ixtiyoriy).** Xodim qo'shish/tahrirlash oynasida yoki xodim sahifasida "Rasm yuklash" (JPG/PNG, 5 MB gacha). Rasm markazdan 3:4 nisbatda kesilib 600×800 qilinadi va guvohnomaga tushadi; imzolanmagan guvohnomalar avtomatik yangilanadi. Rasmni admin, operator va ro'yxatdan o'tkazuvchi (o'z tashkiloti) boshqaradi; auditor ko'rmaydi.

> **Telefon rasmi burilib qolsa:** serverda EXIF burilishi faqat PHP `exif` kengaytmasi bo'lsa tuzatiladi (productiondagi Docker image'da bor). Kengaytmasiz muhitda tik olingan rasm yonboshlab chiqishi mumkin — bunda rasmni oldindan to'g'rilab yuklang.

## SMS xabarnoma

Imzoli sertifikat **birinchi marta** yuklanganda o'quvchiga [smsxabarnoma.uz](https://smsxabarnoma.uz) orqali SMS boradi: *"Tabriklaymiz, Aliyev Vali! Imtihondan muvaffaqiyatli o'tdingiz, sertifikatingiz tayyor: https://mehnatmuhofazasi.uz/s/Ab3dE9K2"*. Guvohnomada ham xuddi shunday, faqat matnda *"guvohnomangiz tayyor"* deyiladi. Qisqa havola (`/s/{kod}`) imzoli faylni ochadi.

- **Yoqish:** admin **Tashkilotlar** sahifasida tashkilotni tahrirlab "SMS xabarnoma" ni yoqadi. Barcha SMS bitta platforma hisobidan ketadi.
- **Holat:** **Sertifikatlar** ro'yxatidagi "SMS" ustuni (Yuborilmoqda / Navbatda / Yuborildi / Yetkazildi / Yetkazilmadi / Xato / Telefon yo'q). Xato bo'lsa yoki SMS yoqilishidan oldin imzolangan bo'lsa — "SMS yuborish" tugmasi. Natijasi noma'lum urinish (timeout) qayta yuborilganda o'sha `Idempotency-Key` ishlatiladi — pul ikki marta yechilmaydi.
- **Telefon** xodim kartasidan olinadi (`90 123 45 67`, `+998 90 123-45-67` — hammasi bo'ladi); yo'q yoki noto'g'ri bo'lsa SMS yuborilmaydi va "Telefon yo'q" ko'rinadi.
- **Productionga chiqarish:**
  1. `backend/muhofaza/.env.docker` → `SMSXABARNOMA_API_KEY=sk_...` (faqat serverdagi nusxada; git'ga commit qilmang). `APP_URL=https://mehnatmuhofazasi.uz` bo'lishi shart — qisqa havola va webhook shundan quriladi.
  2. `docker compose up -d --build app nginx` — migratsiya (`sms_messages`) va nginx'dagi `location ^~ /s/` uchun.
  3. Tekshirish: `curl -sI https://mehnatmuhofazasi.uz/s/<kod>` → `302`, `Location: https://mehnatmuhofazasi.uz/api/public/certificates/.../download`.
- **Holat webhook'i:** `POST /api/public/sms/callback/{token}` (token `APP_KEY` dan olinadi; `APP_KEY` o'zgarsa yo'lda kutilayotgan SMS holatlari kelmay qoladi). Lokal muhitda (`APP_URL` `https://` emas) webhook yuborilmaydi.

## Savollar bazalari

Savollar imtihon turidan mustaqil **bazalarda** saqlanadi (masalan, "Elektr xavfsizligi" — 200 savol). Bazalar ham, imtihon turlari ham **tashkilotga tegishli** (pastdagi "Tashkilotlar va ma'lumotlarni ajratish" bo'limiga qarang). Har bir imtihon turida **test tarkibi** belgilanadi: o'sha tashkilotning qaysi bazasidan nechta savol olinadi.

```
"Mehnat muhofazasi" testi:
  Elektr xavfsizligi      → 10 ta
  Yong'in xavfsizligi     → 10 ta
  Birinchi tibbiy yordam  →  5 ta   (jami 25 ta savol)
```

- **Savollar bazalari** sahifasida baza yaratiladi, savollar qo'lda qo'shiladi yoki Excel shablon orqali import qilinadi.
- **Imtihon turlari** → "Test tarkibi" tugmasi: bazalar, har biridan nechta savol, test vaqti va o'tish balli.
- Test boshlanganda har bir o'quvchiga har bazadan belgilangan sondagi savol **tasodifiy** tanlanadi va hammasi aralashtiriladi. Ball foizi tushgan savollar bo'yicha hisoblanadi.
- Bazada savol yetmasa yoki tarkib bo'sh bo'lsa, test havolalari yaratilmaydi va sababi aniq aytiladi.
- Bazalar, savollar va tarkibni **operator o'z tashkiloti uchun** boshqaradi; admin istalgan tashkilotnikini. Testda ishlatilayotgan bazani o'chirib bo'lmaydi. O'tgan testlarda ishlatilgan savolni yoki shunday savoli bor bazani ham o'chirib bo'lmaydi (tahrirlash mumkin) — aks holda test tarixi buzilardi.
- Yangilashda mavjud savollar avtomatik ravishda imtihon turi nomli bazaga ko'chadi va tarkibga "hamma savol" yoziladi — mavjud testlar avvalgidek ishlaydi.
- **Bu versiyani deploy qilishdan oldin bazadan zaxira oling** (`docker compose exec mysql mysqldump -uroot -p muhofaza > backup.sql`). Migratsiya yarim yo'lda to'xtasa, `migrate` qayta ishga tushganda qolgan joyidan davom etadi.

## Rollar

Tizimda to'rt rol bor. Foydalanuvchilar "Sozlamalar → Foydalanuvchilar" sahifasida yaratiladi.

| Rol | Nimani ko'radi |
|---|---|
| Administrator | hamma narsa, barcha tashkilotlar; barcha rollardagi foydalanuvchilarni boshqaradi |
| Operator | o'z tashkilotining barcha bo'limlari; "Foydalanuvchilar"da o'z tashkiloti ro'yxatdan o'tkazuvchilarini boshqaradi |
| Auditor | faqat Monitoring (biriktirilgan tashkilot yoki hammasi) |
| Ro'yxatdan o'tkazuvchi | faqat "Xodimlar Ro'yxati" (o'quvchilar) — o'z tashkiloti o'quvchilarini ro'yxatga oladi |

- **Operator ro'yxatdan o'tkazuvchini o'zi yaratadi:** "Foydalanuvchilar → Yangi Foydalanuvchi"da ism, login va parol kiritiladi (email ixtiyoriy). Rol va tashkilot avtomatik — "Ro'yxatdan o'tkazuvchi" va operatorning tashkiloti; operator boshqa rol yarata olmaydi va boshqa tashkilot foydalanuvchisini ko'rmaydi.
- Admin ro'yxatdan o'tkazuvchi yaratganda tashkilotni tanlashi shart.
- Ro'yxatdan o'tkazuvchi tizimga kirgach to'g'ridan-to'g'ri "Xodimlar" sahifasiga (menyuda "Xodimlar Ro'yxati") tushadi, menyuda faqat shu band bor; boshqa sahifa va API'lar unga yopiq (**403**). Lavozim va o'quvchi tashkilotini o'quvchi formasi ichidan qo'sha oladi.
- Foydalanuvchi faolsizlantirilsa yoki paroli o'zgartirilsa, uning ochiq sessiyalari yopiladi — keyingi so'rovda login sahifasiga chiqadi.

## Tashkilotlar va ma'lumotlarni ajratish

Har bir tashkilot faqat o'z ma'lumotini ko'radi va o'zgartiradi — ro'yxatlarda ham, manzil orqali to'g'ridan-to'g'ri ochganda ham.

| Rol | Ko'radi va boshqaradi |
|---|---|
| Admin | barcha tashkilotlar |
| Operator (tashkiloti bor) | faqat o'z tashkiloti |
| Operator (tashkilotsiz) | hech narsa — avval unga tashkilot biriktiring |
| Ro'yxatdan o'tkazuvchi (tashkiloti bor) | faqat o'z tashkiloti o'quvchilari, lavozimlari, o'quvchi tashkilotlari va bo'limlar ro'yxati |
| Ro'yxatdan o'tkazuvchi (tashkilotsiz) | hech narsa |
| Auditor | Monitoring: biriktirilgan tashkilot yoki (biriktirilmasa) hammasi |

- Xodimlar, bo'limlar, lavozimlar, buyruqlar, davriy imtihonlar, natijalar, qayta topshirishlar, test havolalari, sertifikatlar, dashboard va hisobotlar tashkilot bo'yicha. Boshqa tashkilot yozuvini ochish yoki o'zgartirish **403** qaytaradi. "Hisobotlar → Tashkilotlar" tabi faqat adminga ko'rinadi.
- **Imtihon turlari, savollar bazalari, savollar va test tarkibi** har tashkilotning o'ziniki. Operator ularni o'z tashkiloti uchun yaratadi; admin yaratishda tashkilotni tanlashi shart. Baza nomi tashkilot ichida yagona. Test tarkibiga faqat tur tashkilotining bazalari qo'shiladi.
- Davriy imtihonda imtihon turi, buyruq va xodimlar shu imtihon tashkilotiga tegishli bo'lishi kerak; natija va qayta topshirishda ham shunday.
- **Sertifikat sozlamalari** (muassasa, imzolovchilar, shahar) har tashkilotniki; sertifikat raqami tashkilot ichida yagona.
- Sertifikat turlari (36/72/288 soatlik) va foydalanuvchilar umumiy qoladi (admin boshqaradi).
- **Yangi tashkilot bo'sh boshlanadi:** turlar va bazalarni o'zi yaratadi yoki Excel'dan import qiladi.

**Yangilashda (migratsiya) mavjud ma'lumot shunday taqsimlanadi:** har bir imtihon turi va baza uni ishlatgan tashkilot(lar)ga beriladi; bir nechta tashkilot ishlatgan bo'lsa, har biriga alohida nusxa yaratiladi va o'sha tashkilotning davriy imtihonlari, test tarkibi hamda **o'tgan test javoblari** o'z nusxasiga ko'chiriladi. Hech kim ishlatmagan turlar va bazalar har bir tashkilotga nusxalanadi. Migratsiyani qayta ishga tushirish nusxalarni ko'paytirmaydi.

> **Deploydan oldin bazadan zaxira oling:** `docker compose exec mysql mysqldump -uroot -p muhofaza > backup-$(date +%F).sql`. Deploydan keyin tashkilotsiz operatorlarga tashkilot biriktiring — aks holda ular hech narsa ko'rmaydi.

## O'quvchi tashkilotlari

Tizimda tashkilot turi (Markaziy/Filial) yo'q: admin hamma tashkilotni ko'radi, har bir tashkilot (o'quv markazi yoki korxona) esa faqat o'zini.

- Har bir tashkilot **o'quvchilari qaysi tashkilotdan kelganini** yozib boradi: "Xodimlar → Tashkilotlar" sahifasi (adminda "O'quvchi tashkilotlari"). Maydonlar: nom (tashkilot ichida yagona), ixtiyoriy STIR va telefon. Ro'yxat boshqa tashkilotlarga ko'rinmaydi.
- O'quvchi shaklida **"O'quvchi tashkiloti"** ixtiyoriy maydon; **"Bo'lim" ham ixtiyoriy** bo'ldi. Korxona o'z xodimlarini bo'lim bo'yicha, o'quv markazi o'quvchilarini tashkilot bo'yicha guruhlaydi.
- Xodimlar ro'yxatida ustun va filtr; xodim sahifasi, imtihon natijalari, sertifikatlar va hisobotdagi xodimlar jadvalida ustun.
- Davriy imtihonda **"Tashkilotlar"** tanlovi: tanlangan tashkilotning barcha faol o'quvchilari qo'shiladi, olib tashlansa chiqariladi (boshqa tanlangan bo'lim yoki tashkilotda turgan o'quvchi qoladi).
- O'quvchi tashkiloti o'chirilsa, o'quvchilar o'chmaydi — ulardagi maydon bo'shaydi. Sertifikat PDF'iga o'quvchi tashkiloti yozilmaydi.

## Qayta topshirish

Qoniqarsiz natija olgan xodim qayta topshirishni ham onlayn test orqali topshiradi — natijani tizim baholaydi.

- **Qayta topshirish** sahifasida har bir qatorda **"Test havolasi"**: shu imtihon bo'yicha yangi test havolasi yaratiladi va nusxalanadi (faol havola bo'lsa — o'sha). Savollar yana tasodifiy, vaqt va o'tish bali imtihon turidan. "Test holati" ustuni: Havola yo'q / Kutilmoqda / Topshirilmoqda / Muddati o'tdi.
- Test topshirilgach yangi natija avtomatik yoziladi, eski qoniqarsiz natija yopiladi. O'tsa — sertifikat avtomatik; yana yiqilsa — yangi natija ro'yxatga tushadi va unga yana havola beriladi.
- Qo'lda baho kiritish zaxira sifatida "⋮" menyusida qoladi. Qo'lda baho qo'yilsa, hali boshlanmagan havola o'chadi; test davom etayotgan bo'lsa, baho qo'yib bo'lmaydi.
- Imtihon sahifasidagi test havolalari va Monitoringda qayta topshirish havolalari **"Qayta"** belgisi bilan. "Havolalarni yaratish" ularga tegmaydi.
- Qayta topshirish testi topshirilgan (yoki davom etayotgan) qoniqarsiz natijani o'chirib bo'lmaydi — test tarixi saqlanadi.
- **Bu versiyani deploy qilishdan oldin bazadan zaxira oling.** Migratsiya yarim yo'lda to'xtasa, `migrate` qayta ishga tushganda qolgan joyidan davom etadi (MySQL 8.0 va 8.4 da tekshirilgan). Orqaga qaytarish (`migrate:rollback`) barcha qayta topshirish havolalarini, topshirilganlarini ham, o'chiradi; natijalar qoladi.

## Audit va monitoring

**Monitoring** sahifasi test topshirilishini real vaqtda kuzatish uchun:

- **"Hozir yechilmoqda"** — kim test yechyapti, nechta savolga javob bergan, qancha vaqt qolgan va oxirgi faollik (har 5 soniyada yangilanadi). Qatorni bosganda yon panelda har bir savol, tanlangan variant (to'g'ri — yashil, noto'g'ri — qizil) va to'g'ri javob ko'rinadi (har 3 soniyada yangilanadi).
- **"Yakunlangan"** — topshirilgan testlar natijalari (imtihon, sana va ism bo'yicha filtr), batafsil javoblari bilan.

Buning uchun test sahifasi har tanlangan javobni darhol serverga saqlaydi; sahifa yangilansa yoki qayta ochilsa, javoblar va taymer tiklanadi.

**Auditor roli** ("Foydalanuvchilar"da yaratiladi) faqat Monitoring'ni ko'radi — boshqa sahifa va API'lar unga yopiq. Tashkilot biriktirilsa — faqat shu tashkilotni, biriktirilmasa — barcha tashkilotlarni kuzatadi. Admin va operator ham Monitoring'ni ko'radi (operator — o'z tashkilotini).

"Havolalarni yaratish" faqat imtihonga qo'shilgan xodimlarga havola yaratadi va imtihonga kirmagan xodimlarning hali boshlanmagan eski havolalarini o'chiradi.

## Landing sahifa va arizalar

Sayt manzilining o'zida (`/` — o'zbekcha, `/ru/` — ruscha) tashkilotlar uchun statik landing sahifa ochiladi: imkoniyatlar, tariflar, savol-javob va ariza shakli. Tizim `/login` dan boshlanadi; test havolalari (`/test/...`) va QR sahifalari (`/sertifikat/...`) avvalgidek ishlaydi.

- **Matn, narx va aloqa ma'lumotlari** bitta faylda: `frontend/landing/content.mjs` (`SITE`, `PLANS`, `CONTENT.uz` / `CONTENT.ru`). O'zgartirgandan keyin nginx image'ni qayta yig'ing (`docker compose up -d --build nginx`).
- **Ko'rinish:** `frontend/landing/template.mjs` (HTML), `assets/landing.css`, `assets/landing.js` (ariza shakli), `assets/og.png` (ijtimoiy tarmoqlar uchun rasm).
- **Yig'ish:** `node frontend/landing/build.mjs` → `frontend/landing/dist/` (`index.html`, `ru/index.html`, `robots.txt`, `sitemap.xml`, `l/*`). Docker'da buni `nginx/Dockerfile` ning `landing-builder` bosqichi qiladi.
- **SEO:** har sahifada `canonical`, `hreflang` (uz/ru), Open Graph va JSON-LD (Organization, Service, FAQPage); `robots.txt` tizim yo'llarini indekslashdan yopadi.
- **Arizalar:** shakl `POST /api/public/leads` ga yuboriladi (bir manzildan daqiqasiga 10 tagacha, botlar uchun yashirin maydon bor). Admin ularni **"Arizalar"** sahifasida ko'radi va holatini ("Yangi", "Bog'lanildi", "Yopildi") o'zgartiradi; sidebar'da yangi arizalar soni ko'rinadi.
- **Host nginx (TLS) sozlamasi:** cheklov va arizalardagi `ip` har bir mijozning haqiqiy manziliga qarab ishlashi uchun server nginx'ida (`/etc/nginx/sites-enabled/...`, `proxy_pass http://127.0.0.1:8090` yonida) quyidagi qator bo'lishi shart:
  ```nginx
  proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
  ```
  Docker ichidagi nginx shu sarlavhadan mijoz IP'sini oladi (`set_real_ip_from`, `nginx/default.conf`).
- **Testlar:** `node --test frontend/landing/build.test.mjs`.

## Test sahifasi: alifbo va shrift

`/imtihon` va `/test/:token` sahifalarining tepasida **"Lotin | Кирилл"** almashtirgichi va **A− / A+** tugmalari bor.

- Savollar lotinda yuklanadi. Kirill tanlansa, savollar, javoblar va sahifadagi yozuvlar brauzerning o'zida avtomatik o'giriladi. Server va baza o'zgarmaydi.
- Shrift uch darajada: 16, 20 va 24px.
- Tanlov brauzerda saqlanadi (`localStorage`: `test.script`, `test.fontLevel`). Boshlang'ich holat: lotin, 16px.
- O'girish qoidalari va qoidaga tushmaydigan so'zlar lug'ati (`sex` → `цех`, oy nomlari va boshqalar): `frontend/muhofaza/src/utils/translit.js`. Lug'atda yo'q ba'zi o'zlashma so'zlar xato chiqishi mumkin — kerak bo'lsa `DICT` ga qo'shing va `translit.test.js` ga misol yozing.

## UX va xatolar

- **Xato xabarlari:** saqlash, o'chirish yoki yuklashdagi har qanday xato ekran pastida o'zbekcha xabar bo'lib chiqadi (`src/services/api.js` interceptor → `src/components/common/GlobalSnackbar.vue`). Xatoni o'zi ko'rsatadigan oynalar va fon so'rovlari so'rovga `{ silent: true }` beradi. Matnlar: `src/utils/errorMessage.js`.
- **Server xabarlari o'zbekcha:** `APP_LOCALE=uz` (standart), validatsiya matnlari `backend/muhofaza/lang/uz/validation.php`. Jadval matnlari (Ma'lumot yo'q, Sahifada:) — `src/locales/vuetify-uz.js`.
- **O'chirish qoidalari:**
  - bo'lim o'chirilsa, xodimlar qoladi, ularning bo'lim maydoni bo'shaydi;
  - xodimi bor lavozimni va davriy imtihoni bor imtihon turini o'chirib bo'lmaydi (422 va sabab xabari);
  - davriy imtihon va tashkilotni o'chirishda tasdiq oynasi birga o'chadigan natija, sertifikat, xodim sonini ko'rsatadi.
- **Telefon:** 960px dan kichik ekranda yon menyu yashirin, yuqoridagi ☰ tugmasi bilan ochiladi.
- **Bildirishnomalar:** `exams:check-notifications` har kuni 08:00 da (Toshkent vaqti) ishga tushadi. Buni `docker-compose.yml` dagi alohida `scheduler` xizmati (`php artisan schedule:work`) bajaradi; u migratsiya ishlatmaydi, serverda cron kerak emas. `docker compose up -d --build` bilan o'zi ko'tariladi, holatini `docker compose logs scheduler` bilan ko'ring. Jadval: `docker compose exec app php artisan schedule:list`.

## Testlar

Backend testlari alohida `muhofaza_test` MySQL bazasida ishlaydi (ishchi bazaga tegmaydi):

```bash
mysql -uroot -p -e "CREATE DATABASE IF NOT EXISTS muhofaza_test"
cd backend/muhofaza && php artisan test
```

---

## Foydali buyruqlar

### Loglarni ko'rish

```bash
# Barcha konteynerlar loglari
docker compose logs -f

# Faqat backend
docker compose logs -f app

# Faqat nginx
docker compose logs -f nginx
```

### Konteynerga kirish

```bash
# Backend (PHP)
docker compose exec app sh

# MySQL
docker compose exec mysql mysql -uroot -psecret muhofaza
```

### Artisan buyruqlari

```bash
# Migratsiyalar
docker compose exec app php artisan migrate

# Migratsiyani qayta boshlash (barcha ma'lumotlar o'chadi!)
docker compose exec app php artisan migrate:fresh --seed

# Cache tozalash
docker compose exec app php artisan cache:clear
docker compose exec app php artisan config:clear
docker compose exec app php artisan route:clear
```

### Konteynerlarni to'xtatish

```bash
# To'xtatish (ma'lumotlar saqlanadi)
docker compose stop

# To'xtatish + konteynerlarni o'chirish
docker compose down

# To'xtatish + konteynerlar + volumelarni o'chirish (ma'lumotlar O'CHADI!)
docker compose down -v
```

---

## Loyiha tuzilmasi

```
mehnatmuhofazasi.uz/
├── docker-compose.yml          # Docker Compose konfiguratsiya
├── .env.example                # Root env namunasi
├── .dockerignore
│
├── nginx/
│   ├── Dockerfile              # Nginx image (Vue + landing build, static serve)
│   └── default.conf            # Nginx konfiguratsiya
│
├── backend/
│   └── muhofaza/               # Laravel 13 loyihasi
│       ├── Dockerfile          # PHP 8.3-FPM image
│       ├── docker-entrypoint.sh
│       ├── .env.docker         # Docker uchun production .env
│       ├── app/
│       │   └── Http/Controllers/Api/
│       ├── database/migrations/
│       └── routes/api.php
│
└── frontend/
    ├── landing/                # Statik landing sahifa (/, /ru/), content.mjs — matn va narxlar
    └── muhofaza/               # Vue 3 + Vuetify loyihasi
        ├── src/
        │   ├── views/
        │   ├── components/
        │   ├── stores/
        │   └── services/api.js
        └── vite.config.js
```

---

## Arxitektura

```
Brauzer
   │
   ▼
Nginx :80
   ├── /, /ru/    →  Landing sahifa (statik, /l/* assetlar)
   ├── /login ... →  Vue SPA (static dist fayllar)
   ├── /api/*     →  PHP-FPM :9000 (Laravel)  [FastCGI]
   └── /storage/* →  Yuklangan fayllar
        │
        ▼
   PHP-FPM (app)
        │
        ▼
   MySQL :3306
```

---

## Rivojlantirish rejimi (Docker olmay)

### Backend

```bash
cd backend/muhofaza
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve        # http://localhost:8000
```

### Frontend

```bash
cd frontend/muhofaza
npm install
npm run dev              # http://localhost:5173
```

> Rivojlantirish rejimida `src/services/api.js` dagi `baseURL` ni `http://localhost:8000/api` ga o'rnating (default shu).

---

## API Endpointlar (asosiylar)

| Method | Endpoint | Tavsif |
|--------|----------|--------|
| POST | `/api/auth/login` | Kirish |
| POST | `/api/auth/logout` | Chiqish |
| GET | `/api/employees` | Xodimlar ro'yxati |
| GET/POST/PUT/DELETE | `/api/client-organizations` | O'quvchi tashkilotlari (tashkilot bo'yicha) |
| GET | `/api/employees/{id}/upcoming-exams` | Xodim yaqin imtihonlari |
| GET | `/api/periodic-exams` | Davriy imtihonlar |
| GET | `/api/exam-types` | Imtihon turlari |
| GET | `/api/exam-types/calendar` | Oylik kalendar |
| POST | `/api/exam-results` | Natija kiritish |
| GET | `/api/dashboard/stats` | Dashboard statistika |
| GET | `/api/dashboard/upcoming-employees` | Yaqin imtihon xodimlari |
| GET | `/api/reports/annual-plan` | Yillik reja hisoboti |

---

## Muhit o'zgaruvchilari

### Root `.env` (Docker Compose uchun)

| O'zgaruvchi | Default | Tavsif |
|-------------|---------|--------|
| `APP_PORT` | `80` | Sayt porti |
| `DB_DATABASE` | `muhofaza` | Ma'lumotlar bazasi nomi |
| `DB_PASSWORD` | `secret` | MySQL root paroli |
| `DB_PORT` | `3306` | MySQL porti (host) |

### `backend/muhofaza/.env.docker` (Laravel uchun)

| O'zgaruvchi | Tavsif |
|-------------|--------|
| `APP_KEY` | Laravel shifrlash kaliti |
| `APP_DEBUG` | `false` (production) |
| `DB_HOST` | `mysql` (konteyner nomi) |
| `SANCTUM_STATEFUL_DOMAINS` | Frontend domeni |

---

## Muammo hal qilish

### Konteyner ishga tushmaydi

```bash
docker compose ps          # Holat
docker compose logs app    # Backend xatolari
docker compose logs nginx  # Nginx xatolari
```

### "502 Bad Gateway"

Backend hali tayyor emas. Biroz kuting va sahifani yangilang:
```bash
docker compose logs -f app   # "Starting PHP-FPM" chiqishini kuting
```

### MySQL ulanish xatosi

```bash
docker compose restart app   # Backend ni qayta ishga tushiring
```

### Migratsiya xatosi

```bash
docker compose exec app php artisan migrate:status
docker compose exec app php artisan migrate --force
```

### Frontend o'zgarishlar ko'rinmaydi

Nginx image ni qayta build qilish kerak:
```bash
docker compose build nginx
docker compose up -d nginx
```
