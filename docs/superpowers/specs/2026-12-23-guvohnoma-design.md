# Guvohnoma — dizayn hujjati

**Sana:** 2026-12-23
**Holat:** foydalanuvchi tasdiqlagan ("ha, O'zbek lotin tilida bo'lsin")
**Namuna:** foydalanuvchi yuborgan rasm — [`assets/2026-12-23-guvohnoma-namuna.jpg`](assets/2026-12-23-guvohnoma-namuna.jpg), rus tilidagi "УДОСТОВЕРЕНИЕ" (ikki betli, buklanadigan). Joylashuv shundan olinadi, matn **o'zbek lotinida** yoziladi (5.5 dagi tarjima bo'yicha).
**Bog'liq:** `2026-11-05-sertifikatlar-design.md`, `2026-11-09-sertifikat-turlari-raqam-design.md`, `2026-12-16-sertifikat-sozlamalari-tashkilotga-design.md` — mavjud sertifikat tizimi. Bu hujjat uni kengaytiradi.

## 1. Maqsad va sabab

Hozir tizim faqat sertifikat beradi (mehnat muhofazasi bo'yicha malaka oshirish). O'quv markazlari esa ishchi kasblariga ham o'qitadi (masalan, slesar-remontchi). Bunday kursni tugatgan o'quvchi **guvohnoma** oladi. Guvohnomada kasb va razryad, nazariy va amaliy o'qish soatlari hamda baholari, imtihon komissiyasi bayonnomasi, 3 ta imzo va QR bo'ladi. Har bir guruh (davriy imtihon) sertifikat yoki guvohnomadan **bittasini** beradi.

### Maqsadlar

- Davriy imtihonda "Hujjat turi" tanlanadi. Guvohnoma guruhida o'tgan o'quvchilar guvohnoma oladi.
- Guvohnoma PDF'i namunadagi joylashuvda, o'zbek lotinida chiqadi.
- Sertifikatning mavjud jarayoni guvohnomada ham xuddi shunday ishlaydi: qo'lda va ommaviy raqam, chop etish, imzo, skanni yuklash, QR tekshiruv sahifasi, onlayn test sahifasidagi xabar.
- Har bir natijaga amaliy baho kiritiladi.
- O'quvchi rasmi (ixtiyoriy) guvohnomaga chiqadi. Rasm bo'lmasa, yopishtirish uchun bo'sh ramka qoladi.

### Maqsad emas

- Rus tilidagi yoki ikki tilli guvohnoma (foydalanuvchi qarori: o'zbek lotinida).
- Bitta guruhda bitta o'quvchiga ikkala hujjat.
- Amaliy bahoning qayta topshirish (`retake_required`), `is_passed`, hisobotlar va bildirishnomalarga ta'siri. U faqat guvohnoma berilishiga ta'sir qiladi.
- Kasblar katalogi. Kasb guruhda erkin matn sifatida kiritiladi.
- Guvohnoma shablonini UI'da tahrirlash.
- O'quvchi rasmini ochiq (QR) sahifada ko'rsatish.
- Guvohnoma guruhining rejalashtirishdagi o'rni (`frequency_months`, keyingi imtihon sanasi, eslatmalar, dashboard ro'yxatlari). U har qanday davriy imtihon kabi, hozirgi sertifikat guruhlari kabi ishlaydi (mening qarorim: bir martalik kurslarning qayta imtihon eslatmasi butun tizimga tegishli masala, guvohnomaga xos emas).

### Anti-maqsadlar

- Mavjud sertifikatlar, ularning raqami, PDF'i yoki QR'i o'zgarib ketishi.
- Imzolanmagan guvohnoma PDF'i loginsiz chiqishi.
- O'quvchi rasmi loginsiz URL orqali ochilishi.
- Bir tashkilot boshqa tashkilotning guvohnomasi yoki o'quvchi rasmini ko'rishi.

## 2. Qabul qilingan qarorlar

Foydalanuvchi bir javobda ("ha") 1-, 3–10-qatorlardagi taklifni va 2-qatordagi tilni tasdiqlagan.

| # | Savol | Qaror |
|---|---|---|
| 1 | Kim guvohnoma oladi? | Guruh (davriy imtihon) hujjat turini tanlaydi: sertifikat yoki guvohnoma |
| 2 | Til | O'zbek lotin (foydalanuvchi tanlovi). Ism, muassasa nomi va kasb borligicha yoziladi, yangi til maydonlari yo'q |
| 3 | Baholar | Nazariy baho — mavjud natija bahosi (`grade`, test). Amaliy baho — yangi maydon, operator kiritadi |
| 4 | Qachon beriladi? | Nazariy o'tgan (`is_passed`) va amaliy baho "qoniqarsiz" emas |
| 5 | Raqam | Sertifikatdagidek qo'lda kiritiladi, ommaviy oynada ketma-ket to'ldiriladi (0000052 → 0000053). Guvohnoma raqamlari sertifikat raqamlaridan alohida |
| 6 | PDF | A4 albom varag'i, o'rtada buklash chizig'i, ikki bet (namunadagidek). O'quvchi rasmi bo'lmasa, bo'sh ramka |
| 7 | Berilgan sana | Bayonnoma sanasi |
| 8 | Ro'yxat | "Sertifikatlar" sahifasi guvohnomalarni ham ko'rsatadi: "Turi" ustuni va filtri |
| 9 | QR sahifasi | "Guvohnoma haqiqiy" deb yozadi, kasb va razryadni ko'rsatadi |
| 10 | O'quvchi kartasi | Ixtiyoriy rasm |
| 11 | Imzolar | Lavozim va imzo chizig'i bor, familiyalar **yozilmaydi** (namunadagidek). Shuning uchun sozlamalardan faqat muassasa nomi ishlatiladi |

## 3. Yondashuvlar

- **A — tanlandi (mening qarorim).** Mavjud `certificates` jadvaliga `kind` ustuni qo'shiladi (`certificate` | `guvohnoma`). Quyidagilar bir joyda qoladi: raqam, ro'yxat raqami, `public_code`, imzo, fayllar, ro'yxat, ommaviy chop etish, QR sahifasi va onlayn test bilan bog'lanish. Turga qarab faqat ma'lumot surati, PDF shabloni va matnlar farq qiladi.
- **B — rad etildi.** Alohida `guvohnomalar` jadvali, controller va sahifalar. Sertifikat mantiqining ~1000 qatori nusxalanadi. Keyin har bir tuzatishni ikki joyda qilishga to'g'ri keladi, ro'yxat ham ikkiga bo'linadi.
- **C — rad etildi.** Guvohnomani sertifikatning ikkinchi sahifasi qilish. Guvohnoma alohida raqamli va alohida imzolanadigan hujjat, shuning uchun bu yo'l to'g'ri kelmaydi.

## 4. Ma'lumotlar modeli

### 4.1 `periodic_exams` — yangi ustunlar

| Ustun | Tur | Izoh |
|---|---|---|
| `document_kind` | string(20), default `certificate` | `certificate` \| `guvohnoma` |
| `profession` | string(255), nullable | Kasb, masalan "Slesar-remontchi" |
| `qualification_rank` | string(50), nullable | Razryad, masalan "II" yoki "3" |
| `theory_hours` | unsignedSmallInteger, nullable | Nazariy ta'lim soati |
| `practical_hours` | unsignedSmallInteger, nullable | Amaliy ta'lim soati |
| `protocol_number` | string(50), nullable | Komissiya bayonnomasi raqami |
| `protocol_date` | date, nullable | Bayonnoma sanasi |

Validatsiya (store/update):
- `document_kind` — `sometimes|in:certificate,guvohnoma`;
- matnlar — `nullable|string|max`;
- soatlar — `nullable|integer|min:1|max:2000`;
- `protocol_date` — `nullable|date`.

`certificate_type_id` saqlanib qoladi, lekin guvohnoma guruhida ishlatilmaydi va UI'da yashiriladi. Kurs sanalari (`course_start_date`, `course_end_date`) ikkala turda ham ishlatiladi.

### 4.2 `exam_results.practical_grade`

- Tur: string(20), nullable, `excellent|good|satisfactory|unsatisfactory`.
- Validatsiya — `nullable|in:...` (store, update va bulk).
- `applyGradeStatus` ga tegmaydi.

### 4.3 `employees.photo_path`

- Tur: string, nullable.
- Fayl `local` (yopiq) diskda saqlanadi: `employees/photos/{id}-{random8}.jpg`.

### 4.4 `certificates.kind`

- Tur: string(20), default `certificate`. Mavjud qatorlar `certificate` bo'ladi.
- Unique `(organization_id, number)` → `(organization_id, kind, number)`.
- Migratsiya qayta ishga tushirishga chidamli bo'ladi: `hasColumn` va indeks nomlari tekshiriladi, oldingi migratsiyalardagi kabi.
- `down()` indeksni qaytaradi. Bitta tashkilotda sertifikat va guvohnoma bir xil raqamga ega bo'lsa, `down()` muvaffaqiyatsiz tugaydi. Bu hujjatlashtiriladi.

### 4.5 Guvohnomaning `data` surati

Sertifikatnikidan farqli kalitlar bilan:

```json
{
  "full_name": "Jurayev Elyor Baxtiyorovich",
  "institution_name": "«NAMUNA O'QUV MARKAZI» MCHJ",
  "course_start_date": "2026-11-01",
  "course_end_date": "2026-11-20",
  "profession": "Slesar-remontchi",
  "qualification_rank": "II",
  "theory_hours": 100,
  "practical_hours": 60,
  "theory_grade": "excellent",
  "practical_grade": "good",
  "protocol_number": "45",
  "protocol_date": "2026-12-23",
  "issue_date": "2026-12-23",
  "photo_path": "employees/photos/12-a1b2c3d4.jpg"
}
```

- `institution_name` — imtihon tashkilotining sertifikat sozlamasidan olinadi.
- `issue_date` = `protocol_date`. Bayonnoma sanasi bo'lmasa, natija yaratilgan sana olinadi.
- `photo_path` suratda saqlanadi. Shunda rasm almashganini `issue()` sezadi va PDF'ni qayta chizadi. Shablon faylni faqat u mavjud bo'lsa chizadi, aks holda bo'sh ramka qoladi.
- Bo'sh qiymatlar PDF'da `______` chizig'i bo'lib chiqadi (sertifikatdagidek).

## 5. Xatti-harakat

### 5.1 Hujjat turi va uni almashtirish

- Yangi guruhning turi standart bo'yicha `certificate` bo'ladi.
- Mavjud guruhda tur o'zgartirilganda:
  - Guruhda **imzolangan** hujjat bo'lsa — 422: `Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi`.
  - Aks holda guruhning imzolanmagan hujjatlari yangi turga o'tadi. Ularning raqami bo'shatiladi (seriyalar alohida), yaratilgan PDF o'chiriladi, `data` qayta yig'iladi. Hammasi bitta tranzaksiyada.
  - Frontend saqlashdan oldin raqamli hujjatlar bor-yo'qligini tekshiradi. Bor bo'lsa, tasdiq so'raydi: `N ta hujjatning raqami o'chadi`. (Mening qarorim: onlayn test tur tanlanmasdan oldin sertifikat yaratib qo'ygan bo'lishi mumkin.)
- Natijada bitta guruhdagi barcha hujjatlar doim bitta turda bo'ladi.

### 5.2 Berish qoidasi

| Holat | Xatti-harakat |
|---|---|
| Sertifikat guruhi | O'zgarmaydi (`is_passed`) |
| Guvohnoma guruhi, onlayn testdan o'tdi | Guvohnoma avtomatik yaratiladi (raqamsiz). Bu paytda amaliy baho odatda hali bo'sh bo'ladi |
| `POST /certificates/generate` | `is_passed` va (`practical_grade` bo'sh yoki ≠ `unsatisfactory`) natijalar uchun |
| `issue()` amaliy baho qoniqarsiz bo'lganda | `CertificateException`: `Amaliy baho qoniqarsiz — guvohnoma berilmaydi` (`regenerate` → 422) |
| Amaliy baho "qoniqarsiz" qilib saqlandi | Shu natijaning **imzolanmagan** guvohnomasi o'chiriladi (fayllari bilan). Imzolangan bo'lsa, tegilmaydi va javobda ogohlantirish qaytadi: `Imzolangan guvohnoma bor — kerak bo'lsa qo'lda o'chiring` (mening qarorim — bu oddiy holat, chetki holat emas) |
| Amaliy baho boshqa qiymatga o'zgardi | Imzolanmagan guvohnomaning `data`'si yangilanadi. Raqami bo'lsa, PDF qayta chiziladi |

Nazariy baho keyinchalik "qoniqarsiz" qilinsa, xatti-harakat avvalgidek qoladi: hujjat avtomatik o'chmaydi.

### 5.3 Raqam

- Raqam sertifikatdagidek kiritiladi: `PUT /certificates/{id}/number` va `PUT /certificates/numbers`.
- Yagonalik `(organization_id, kind, number)` bo'yicha tekshiriladi.
- Xabarlar turga qarab chiqadi:
  - `Guvohnoma raqamini kiriting`;
  - `Bu raqam boshqa guvohnomaga berilgan`;
  - `Imzolangan guvohnoma raqamini o'zgartirib bo'lmaydi`;
  - `Avval guvohnoma raqamini kiriting`.
- Ketma-ket to'ldirish (`certificateNumbers.js`) boshidagi nollarni allaqachon saqlaydi.

### 5.4 Ogohlantirishlar (`missingFieldWarnings`, guvohnoma guruhi)

- `Kurs sanalari kiritilmagan`
- `Kasb kiritilmagan`
- `Razryad kiritilmagan`
- `Nazariy yoki amaliy soat kiritilmagan`
- `Bayonnoma raqami yoki sanasi kiritilmagan`
- `Amaliy baho kiritilmagan: N ta o'quvchi` — guvohnoma oladigan natijalar orasida
- `Muassasa nomi kiritilmagan (Sertifikat sozlamalari)` — guvohnoma faqat `institution_name` ni ishlatadi
- APP_URL ogohlantirishi avvalgidek qoladi.

`Sertifikat turi tanlanmagan` guvohnoma guruhida chiqmaydi.

### 5.5 PDF

`CertificatePdf::render` hujjat turiga qarab shablon va qog'oz tanlaydi:
- guvohnoma — `certificates/guvohnoma.blade.php`, A4 albom;
- sertifikat — avvalgidek.

Bitta chaqiruvda turlar aralashmaydi (guruh bitta turda). Har bir guvohnoma alohida varaqqa chiziladi.

**Varaq:**
- A4 albom: 297×210 mm, ikkita 148,5 mm'lik bet.
- O'rtada uzuq-uzuq (dashed) buklash chizig'i.
- Har bir betda ingichka qo'sh ramka, rangi `#1F5E63` (sertifikat rangi).
- Shrift DejaVu Serif.
- Uzun matnlar uzunligiga qarab kichrayadi (sertifikatdagi `$fit` kabi).

**Chap bet** (yuqoridan pastga):
1. Muassasa nomi — markazda, qalin, kichik shriftda.
2. `GUVOHNOMA № {number}` — katta, qalin.
3. `Ushbu guvohnoma` / **{F.I.O. — katta harflar, tagiga chizilgan}**`ga shu haqida berildiki, u {dd.mm.yyyy} dan {dd.mm.yyyy} gacha {muassasa nomi}da` / **{KASB — katta harflar, tagiga chizilgan}** / `kasbi bo'yicha o'qishni tamomladi.`
4. Pastki qator: chapda QR (~27 mm), o'ngda 30×40 mm rasm ramkasi. Rasm bo'lsa — rasm, bo'lmasa bo'sh ramka va ichida och kulrang `3×4`.

**O'ng bet:**
1. `Imtihon komissiyasining {dd.mm.yyyy} dagi № {protocol_number} bayonnomasi qaroriga ko'ra:`
2. `Nazariy ta'lim — {theory_hours} soat, baho:` **{A'lo/Yaxshi/Qoniqarli}**
3. `Amaliy ta'lim — {practical_hours} soat, baho:` **{…}**
4. `malaka berildi:` **{KASB} {razryad}-razryad** (tagiga chizilgan)
5. Pastga yaqin uchta imzo qatori:
   - `Komissiya raisi`
   - `Ta'lim muassasasi rahbari`
   - `Davlat texnik inspektori`

   Har birining o'ng tomonida imzo chizig'i bo'ladi.
6. `Berilgan sana: {dd.mm.yyyy} y.`

Matnlar mening tarjimam. Foydalanuvchi so'zma-so'z o'zgartirishni so'rasa, faqat shablon o'zgaradi.

### 5.6 O'quvchi rasmi

- **Endpoint'lar:**
  - `POST /api/employees/{id}/photo` — multipart `photo`: `required|image|mimes:jpg,jpeg,png|max:5120`;
  - `DELETE /api/employees/{id}/photo`;
  - `GET /api/employees/{id}/photo` — stream qiladi. Rasm bo'lmasa 404.
- **Ruxsatlar:**
  - Yozish va o'qish — admin; operator faqat o'z tashkilotiga (mavjud `OrgScope`). Loginsiz kirish yo'q.
  - Auditor — yopiq. Marshrutlar boshqa xodim marshrutlari kabi `deny.auditor` ortida turadi, chunki auditor xodimlarni umuman ko'rmaydi.
  - "Ro'yxatdan o'tkazuvchi" — rasmni yuklay, o'chira va ko'ra oladi (mening qarorim). Bu rol parallel `feature/royxatdan-otkazuvchi` branch'ida loyihalangan: u o'quvchilarni qo'shadi va tahrirlaydi, rasm esa o'quvchi yozuvining bir qismi. Qaysi branch keyin qo'shilsa, o'sha uchta rasm marshrutini ro'yxatdan o'tkazuvchining ruxsat ro'yxatiga qo'shadi.
- **Ishlov berish:** yuklashda GD bilan markazdan 3:4 nisbatda kesiladi va 600×800 JPEG qilib saqlanadi. Telefon rasmlari 4000 px bo'lsa, dompdf sekinlashadi va xotira yetmaydi. Eski fayl o'chiriladi. Xodim o'chirilsa, rasm fayli ham o'chadi.
- **Hujjatlarga ta'siri:** rasm yuklansa yoki o'chirilsa, shu o'quvchining imzolanmagan guvohnomalarida `data` yangilanadi. Raqami borlarining PDF'i qayta chiziladi.
- **UI:**
  - O'quvchi qo'shish/tahrirlash oynasida "Rasm" maydoni bo'ladi: tanlash, ko'rish, o'chirish. Yangi o'quvchida rasm o'quvchi saqlangandan keyin alohida so'rov bilan yuklanadi. Rasm yuklanmasa, o'quvchi baribir saqlangan bo'ladi va xato snackbar'da chiqadi. Bu oyna ro'yxatdan o'tkazuvchiga ham ochiq, u o'quvchi sahifasini ko'rmaydi.
  - "Xodim ma'lumotlari" sahifasida bosh harfli avatar o'rniga rasm chiqadi. "Rasm yuklash" va "O'chirish" tugmalari qo'shiladi.
  - Rasm tokenli `api.get(..., {responseType: 'blob'})` orqali olinadi.

### 5.7 Ochiq sahifalar

- `GET /api/public/certificates/{code}` javobiga `kind` qo'shiladi. Guvohnomada yana `profession`, `qualification_rank`, `theory_hours`, `practical_hours` qo'shiladi.
- **Xabarlar turga qarab:**
  - `Guvohnoma hali imzolanmagan`;
  - yuklab olinadigan fayl nomi `guvohnoma-{raqam}.{ext}`;
  - noma'lum kod uchun — `Hujjat topilmadi`.
- `publicSummary()` ga `kind` qo'shiladi.
- **Tekshirish sahifasi** (`/sertifikat/:code`, manzil o'zgarmaydi — chop etilgan QR'lar ishlashi kerak) `Guvohnoma haqiqiy` yoki `Sertifikat haqiqiy` deydi. Guvohnomada kasb, razryad, kurs muddati, muassasa va berilgan sana ko'rsatiladi.
- **Onlayn test sahifasi** xabarlari turga qarab chiqadi: `Guvohnomangiz yaratildi…`, `Guvohnoma tayyorlanmoqda — imzo kutilmoqda`, `Guvohnomani yuklab olish`.

### 5.8 Ichki sahifalar

- **Davriy imtihon shakli:**
  - "Hujjat turi" (Sertifikat / Guvohnoma).
  - Sertifikat tanlansa — "Sertifikat turi" (avvalgidek).
  - Guvohnoma tanlansa — Kasb, Razryad, Nazariy soat, Amaliy soat, Bayonnoma raqami, Bayonnoma sanasi.
  - Kurs sanalari ikkala turda ham ko'rinadi.
  - Turni almashtirishdagi tasdiq — 5.1 ga qarang.
- **Imtihon tafsilotlari:**
  - Ma'lumot kartasida guvohnoma guruhi uchun kasb, razryad va bayonnoma ko'rsatiladi.
  - Tugma `Guvohnoma yaratish` / `Sertifikat yaratish` deb ataladi.
  - Natijalar jadvaliga "Amaliy baho" ustuni qo'shiladi (faqat guvohnoma guruhida, `GradeBadge`).
  - Natija tahrirlash oynasida "Amaliy baho" tanlovi bo'ladi (faqat guvohnoma guruhida, tozalanadigan).
  - Hujjat ustunining sarlavhasi turga qarab o'zgaradi.
  - 5.2 dagi imzolangan guvohnoma ogohlantirishi snackbar'da chiqadi.
  - Ogohlantirish sarlavhasi: `Hujjatlarda ba'zi ma'lumotlar bo'sh qoldi:`.
- **Sertifikatlar sahifasi:**
  - Sarlavha va sidebar'da `Sertifikat va guvohnomalar`.
  - "Turi" ustuni (chip) va filtri qo'shiladi: API'da `kind` parametri.
  - Raqam oynasi va ommaviy chop etish oynasidagi matnlar turga qarab chiqadi.
- **Sertifikat sozlamalari:** maydonlar o'zgarmaydi. "Muassasa nomi" ostiga `Guvohnomada ham ishlatiladi` izohi qo'shiladi.

## 6. API o'zgarishlari (qisqa)

| Endpoint | O'zgarish |
|---|---|
| `GET /certificates` | `kind` filtri. Javobdagi har bir yozuvda `kind` bo'ladi |
| `POST /certificates/generate` | Turga qarab berish qoidasi (5.2) va ogohlantirishlar (5.4) |
| `POST /certificates/{id}/regenerate` | Amaliy baho qoniqarsiz bo'lsa — 422 |
| `PUT /certificates/{id}/number`, `PUT /certificates/numbers` | Yagonalik `(organization_id, kind, number)` bo'yicha, xabarlar turga qarab |
| `GET /certificates/print` | Guruh turidagi shablon. Fayl nomi `guvohnomalar-{id}.pdf` / `sertifikatlar-{id}.pdf`. 404 xabari turga qarab |
| `GET /certificates/{id}/download` | Fayl nomi turga qarab: `guvohnoma-…` / `sertifikat-…` |
| `POST/PUT /periodic-exams` | 4.1 dagi maydonlar. Turni almashtirish qoidasi (5.1) |
| `GET /periodic-exams/{id}` | Yangi maydonlar |
| `POST/PUT /exam-results`, bulk | `practical_grade`. 5.2 dagi o'chirish yoki yangilash. Javobda ixtiyoriy `warning` |
| `GET /exam-results` | `practical_grade` qaytadi |
| `POST/DELETE/GET /employees/{id}/photo` | Yangi (5.6) |
| `GET /public/certificates/{code}` | `kind` va guvohnoma maydonlari |
| `GET/POST /public/exam-sessions/{token}…` | `certificate.kind` |

## 7. Xatolar

| Holat | Javob |
|---|---|
| Imzolangan hujjati bor guruhning turini almashtirish | 422 `Imzolangan hujjatlar bor — hujjat turini o'zgartirib bo'lmaydi` |
| Amaliy bahosi qoniqarsiz natijaga guvohnoma | 422 `Amaliy baho qoniqarsiz — guvohnoma berilmaydi` |
| Band guvohnoma raqami | 422 `Bu raqam boshqa guvohnomaga berilgan` |
| Raqamsiz guvohnoma PDF'ini yuklab olish | 422 `Avval guvohnoma raqamini kiriting` |
| Rasm turi yoki hajmi noto'g'ri | 422, o'zbekcha validatsiya xabari |
| Boshqa tashkilot xodimining rasmi yoki hujjati | 403 |
| Ochiq sahifa: imzolanmagan guvohnomani yuklab olish | 404 `Guvohnoma hali imzolanmagan` |

## 8. Testlar

PHPUnit (MySQL `muhofaza_test`, `Storage::fake('local')`):

1. **Migratsiya:** mavjud sertifikatlar `kind=certificate` bo'ladi; yangi unique indeks ishlaydi; migratsiyani qayta ishga tushirish xavfsiz.
2. **Hujjat turi:** guvohnoma guruhida onlayn testdan o'tgan o'quvchiga `kind=guvohnoma` hujjat yaratiladi va javobda `certificate.kind` bo'ladi. Sertifikat guruhi avvalgidek ishlaydi.
3. **Berish qoidasi:**
   - `generate` amaliy bahosi qoniqarsiz natijani o'tkazib yuboradi, bo'sh amaliy bahoni qabul qiladi;
   - `regenerate` amaliy bahosi qoniqarsiz bo'lsa — 422;
   - amaliy baho qoniqarsiz qilib saqlansa — imzolanmagan guvohnoma o'chadi, imzolangan qoladi va `warning` qaytadi;
   - amaliy baho o'zgarsa — `data` yangilanadi.
4. **Turni almashtirish:** imzolangan hujjat bo'lsa — 422. Bo'lmasa imzolanmaganlar yangi turga o'tadi, raqamlar bo'shaydi va PDF o'chadi.
5. **Raqam:** bitta tashkilotda sertifikat va guvohnoma bir xil raqam olishi mumkin. Ikkita guvohnoma bir xil raqam ola olmaydi (422, guvohnoma xabari). Ommaviy raqam ham shunday ishlaydi.
6. **PDF:**
   - guvohnoma HTML'ida `GUVOHNOMA`, F.I.O., kasb, `II-razryad`, `100 soat`, `A'lo`, bayonnoma raqami va sanasi bor;
   - `render()` `%PDF` bilan boshlanadi;
   - rasm bo'lsa — HTML'da `data:image/jpeg`, bo'lmasa — bo'sh ramka;
   - qog'oz albom yo'nalishida.
7. **Ogohlantirishlar:** 5.4 dagi har bir ogohlantirish (amaliy baho soni bilan) chiqadi. Guvohnoma guruhida `Sertifikat turi tanlanmagan` chiqmaydi.
8. **Rasm:**
   - yuklash 3:4 600×800 JPEG qiladi;
   - `.pdf` va 6 MB fayl — 422;
   - eski fayl o'chadi;
   - boshqa tashkilot operatori — 403;
   - auditor — 403;
   - loginsiz kirish — 401;
   - yuklash raqamli imzolanmagan guvohnoma PDF'ini qayta chizadi;
   - xodim o'chirilsa, fayl ham o'chadi.
9. **Ochiq sahifa:** guvohnomada `kind` va kasb maydonlari qaytadi. Imzolanmagan guvohnomani yuklab olish — 404, guvohnoma xabari bilan.
10. **Regressiya:** mavjud sertifikat va izolyatsiya testlari yashil.

**Frontend:**
- `npm run build`.
- Playwright tekshiruvi:
  - davriy imtihonda turni tanlash va maydonlar almashishi;
  - amaliy baho kiritish;
  - "Guvohnoma yaratish";
  - raqam berish va PDF'ni yuklab olish;
  - Sertifikatlar sahifasida tur filtri;
  - xodim rasmini yuklash;
  - QR sahifasi guvohnoma uchun;
  - telefon (375 px) ko'rinishi.
- Yaratilgan guvohnoma PDF'i ko'z bilan namunaga solishtiriladi.

## 9. Ketma-ketlik va deploy

- **Ketma-ketlik:** ish `feature/guvohnoma` branch'ida, alohida worktree'da (`.claude/worktrees/guvohnoma`) olib boriladi. Branch `feature/ux-tuzatishlar` (105aa91) dan ochilgan. Boshqa sessiya UX tuzatishlarining frontend vazifalarini asosiy papkada bajaryapti. Amalga oshirish UX branch'i main'ga qo'shilgandan keyin boshlanadi va branch main ustiga rebase qilinadi. "Ro'yxatdan o'tkazuvchi" roli (`feature/royxatdan-otkazuvchi`) ham UX'ni kutyapti va o'quvchi shakliga tegadi. Ikkinchi qo'shilgan branch birinchisining ustiga rebase qilinadi va rasm marshrutlarini ruxsat ro'yxatiga qo'shadi (5.6).
- **Deploy:**
  - avval `mysqldump` zaxirasi olinadi;
  - migratsiya avtomatik qo'llanadi;
  - mavjud sertifikatlar o'zgarmaydi;
  - to'ldirish shart bo'lgan maydon yo'q. Guvohnoma guruhini operator o'zi tanlaydi.

## 10. Quruvchiga qoldirilgan

- Identifikator nomlari: metod, komponent va blade fayl nomlari, `kind` qiymatini konstanta qilish.
- Turga qarab matnlarni bir joyga yig'ish usuli (yordamchi funksiya yoki lug'at).
- Aniq shrift o'lchamlari va bo'shliqlar (namunaga ko'z bilan moslab).
- `ext-exif` yo'q bo'lsa, telefon rasmining EXIF burilishini qanday hal qilish. Imkon bo'lsa tuzatish, bo'lmasa hujjatlashtirish.
- Sidebar matni sig'masa, qisqaroq variant.
