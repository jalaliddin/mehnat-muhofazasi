# Test nazorati — ID bilan kirish, kamera va ekran kuzatuvi — dizayn hujjati

**Sana:** 2026-12-23
**Holat:** foydalanuvchi tasdiqlagan ("ha ma'qul"; tekshiruvdan keyin: "operator tugmasi bilan pasaytirish bo'lsin"), reja kutilmoqda

## 1. Maqsad va sabab

Test natijasi bo'yicha sertifikat beriladi. Shuning uchun testni **aynan o'sha xodim, hech kimning yordamisiz** yechganiga ishonch kerak.

Hozirgi holat:
- Har bir xodimga alohida uzun havola beriladi (`/test/{token}`, 48 belgi).
- Havolani olgan har kim kirib, test yecha oladi. Kirishda hech narsa tekshirilmaydi.
- Test davomida hech qanday nazorat yo'q.
- Savollar va variantlar allaqachon aralashtiriladi, har javob `answered_at` bilan saqlanadi. Monitoring jarayonni 3–5 soniyalik polling bilan ko'rsatadi.

Kontekst (foydalanuvchi aytgan): testlar **kompyuterda, brauzer orqali** yechiladi. Telefon nazarda tutilmaydi. Odatiy joy — o'quv markazi ("Ro'yxatdan o'tkazuvchi" roli dizayniga ko'ra). Demak, bir xonadagi ko'p kompyuter bitta tashqi IP orqali chiqishi mumkin.

### Muvaffaqiyat mezonlari

- O'quvchi `mehnatmuhofazasi.uz/imtihon` ga kiradi, operator bergan ID ni yozadi va o'z test sahifasiga tushadi.
- Nazorat yoqilgan imtihonda test faqat barcha tekshiruvlar o'tgach boshlanadi: rozilik, kamera va selfi, butun ekranni ulashish, ikkinchi monitor yo'qligi, to'liq ekran.
- Test davomida kamera yoki ekran ulashish uzilsa yoki to'liq ekrandan chiqilsa, savollar yopiladi. Taymer to'xtamaydi.
- Monitoring'da har sessiya yonida qoidabuzarliklar soni ko'rinadi. Batafsil oynada selfi, xodim rasmi, hodisalar ketma-ketligi va suratlar bor.
- Nazorat o'chirilgan imtihonlarda test hozirgidek ishlaydi (faqat ID bilan kirish qo'shiladi).

## 2. Qarorlar

| # | Savol | Qaror | Kimniki |
|---|---|---|---|
| 1 | Kirish oqimi | ID beriladi → umumiy havola → ID yoziladi → xodim ma'lumotlari tekshiriladi → test boshlanadi | Foydalanuvchi |
| 2 | Qurilma | Kompyuter, brauzer | Foydalanuvchi |
| 3 | Kuzatish usuli | Jonli video emas: vaqti-vaqti bilan suratlar va brauzerdagi yuz aniqlash (yengil) | Taklif, foydalanuvchi tasdiqlagan |
| 4 | ID | 8 belgi, tizim tasodifiy yaratadi, `XXXX-XXXX` ko'rinishida. Chop etish mumkin. Eski shaxsiy havolalar ham ishlayveradi | Taklif, tasdiqlangan |
| 5 | Noto'g'ri ID | 5 marta noto'g'ri yozilsa, 1 daqiqa kutiladi | Taklif, tasdiqlangan |
| 6 | Nazorat qachon | Faqat imtihon turida yoqilgan bo'lsa | Taklif, tasdiqlangan |
| 7 | Ruxsat berilmasa | Kamera yoki ekranga ruxsat berilmasa, test boshlanmaydi | Taklif, tasdiqlangan |
| 8 | ID bir martalikmi | Test topshirilgach ID bilan kirilsa, natija ko'rsatiladi (hozirgi havola xatti-harakati) | Taklif, tasdiqlangan |
| 9 | Kim qaror qiladi | Tizim hech narsani avtomatik bekor qilmaydi, faqat qayd qiladi. Qarorni operator qabul qiladi | Taklif, tasdiqlangan |
| 10 | Nazorat darajalari | `none` / `screen` / `screen_camera`. Ofis kompyuterlarida kamera bo'lmasligi mumkin, shuning uchun ekran kamerasiz ham yoqiladi | Mening qarorim |
| 11 | ID muddati | Sana oynasi yo'q. ID sessiya mavjud ekan ishlaydi. Xavfsizlikni uzunlik va urinishlar cheklovi beradi: 31⁸ ≈ 8.5·10¹¹ variant | Mening qarorim |
| 12 | Boshqa qurilmadan davom ettirish | Bloklanmaydi, `device_changed` hodisasi yoziladi (kompyuter o'chib qolsa o'quvchi qolib ketmasin) | Mening qarorim |
| 13 | Suratlar saqlash muddati | 90 kun, keyin avtomatik o'chiriladi. Hodisalar (matn) qoladi | Mening qarorim |
| 14 | Yuzni avtomatik solishtirish | Yo'q. Operator selfi va xodim rasmini ko'zda solishtiradi | Mening qarorim |
| 15 | Halol o'quvchi tekshiruvdan o'ta olmasa (kamera buzildi, ekranni ulashish bloklangan, yo'q ikkinchi monitor ko'rinyapti) | Operator yoki admin tugma bilan **shu bitta sessiyada** nazoratni pasaytiradi. Brauzer o'zi pasaytirmaydi (7.4-bo'lim) | Foydalanuvchi |

## 3. ID bilan kirish

### 3.1 Ma'lumot

- `exam_sessions.access_code` — `char(8)`, `unique`.
- Migratsiya mavjud barcha sessiyalarga kod yaratib, keyin ustunni `NOT NULL` qiladi.
- Alifbo: `ABCDEFGHJKMNPQRSTUVWXYZ23456789` (31 belgi). Adashtiradigan `0 O 1 I L` yo'q.
- Kod yaratish bitta joyda bo'ladi (`ExamSession::newAccessCode()`). Takror chiqsa, qayta yaratiladi. Sessiya yaratiladigan **barcha** joylar shuni ishlatadi: `generate()` va (qayta topshirish tarmog'i qo'shilgach) qayta topshirish havolasi.

### 3.2 API: `POST /api/public/exam-access`

- So'rov: `{code}`. Kiritilgan matn katta harfga o'tkaziladi, bo'shliq va `-` olib tashlanadi.
- Topilsa: `200 {token}`. Holatdan qat'i nazar qaytariladi (tugagan yoki vaqti o'tgan testni test sahifasining o'zi ko'rsatadi).
- Topilmasa: `404 {message: "ID topilmadi. Tekshirib, qayta yozing"}`.
- Cheklov faqat **noto'g'ri** urinishlarni sanaydi (`RateLimiter`):
  - brauzer bo'yicha: `X-Device-Id` sarlavhasi va IP — 1 daqiqada 5 ta. Oshsa: `429 "Ko'p marta noto'g'ri yozildi. 1 daqiqadan keyin urinib ko'ring"`;
  - IP bo'yicha: 10 daqiqada 50 ta. O'quv markazida butun sinf bitta IP orqali chiqadi, shuning uchun IP cheklovi keng, asosiy cheklov brauzer bo'yicha.
- `X-Device-Id` — mijoz `localStorage` da saqlaydigan tasodifiy UUID. Uni o'chirib yuborish mumkin, shuning uchun IP cheklovi zaxira bo'lib turadi.

### 3.3 O'quvchi sahifalari

- Yangi ochiq marshrut `/imtihon`: ID maydoni (`XXXX-XXXX` niqobi) va "Davom etish" tugmasi. Muvaffaqiyatda `/test/{token}` ga o'tadi.
- Test sahifasining kirish ekraniga qo'shiladi: lavozim va o'quvchi tashkiloti (agar bor bo'lsa). F.I.Sh., imtihon, savollar soni va vaqt hozirgidek qoladi.

### 3.4 Operator

- Imtihon sahifasi, "Onlayn test havolalari" jadvali: yangi "ID" ustuni (monoshrift, nusxalash tugmasi bilan). "Havolani nusxalash" qoladi.
- "ID larni chop etish" tugmasi chop etishga mos ko'rinishni ochadi va `window.print()` ni chaqiradi. Har o'quvchi uchun: F.I.Sh., ID, imtihon nomi va `mehnatmuhofazasi.uz/imtihon` manzili. Kesish chiziqlari bilan, shunda varaqni bo'laklab tarqatish mumkin.

## 4. Nazorat sozlamasi

- `exam_types.proctoring` — enum `none | screen | screen_camera`, standart `none`.
- Imtihon turlari formasida "Test nazorati" tanlovi: "Yo'q", "Ekran", "Ekran va kamera".
- Daraja test boshlanganda sessiyaga ko'chiriladi (`exam_sessions.proctoring`). Operator sozlamani o'zgartirsa, boshlangan testlarga ta'sir qilmaydi. Operator boshlanishdan oldin sessiya darajasini pasaytirgan bo'lsa (7.4), `start` imtihon turidagi qiymat bilan uni almashtirmaydi.
- Sessiyaning **amaldagi darajasi**: `exam_sessions.proctoring` bo'lsa o'sha, bo'lmasa imtihon turidan. Barcha qoidalar (tekshiruv ekrani, `start` dagi selfi talabi, `events` va `snapshots` cheklovlari) shu qiymat bo'yicha ishlaydi.
- Darajalar bo'yicha:

| | `none` | `screen` | `screen_camera` |
|---|---|---|---|
| ID bilan kirish | ✓ | ✓ | ✓ |
| Tab, oyna, to'liq ekran, copy hodisalari | — | ✓ | ✓ |
| To'liq ekran talabi | — | ✓ | ✓ |
| Ekranni ulashish va ekran suratlari | — | ✓ | ✓ |
| Ikkinchi monitor tekshiruvi | — | ✓ | ✓ |
| Kamera, selfi, yuz aniqlash, kamera suratlari | — | — | ✓ |

## 5. Test sahifasi: tekshiruv ekrani

Faqat `proctoring != none` bo'lsa ko'rinadi. Kirish ekranidagi ma'lumotlar ostida joylashadi:

```
Aliyev Vali Karimovich
Elektr montajchi · "Energoqurilish" MChJ
Elektr xavfsizligi · 20 savol · 30 daqiqa

Nazorat tekshiruvi
 ☐ Test davomida kamera va ekraningiz suratga olinadi.
   Suratlar 90 kun saqlanadi. Roziman.
 ✓ Kamera — selfi olindi            [Qayta olish]
 ✓ Butun ekran ulashildi
 ✗ Ikkinchi monitor ulangan — uzing [Qayta tekshirish]
 [Testni boshlash]   ← hammasi ✓ bo'lganda faol
```

1. **Brauzer mosligi.** `navigator.mediaDevices.getDisplayMedia` yo'q bo'lsa: "Bu imtihonni Chrome yoki Edge brauzerida oching". Tekshiruv brauzer nomi bo'yicha emas, imkoniyat bo'yicha.
2. **Rozilik.** Belgilanmaguncha qolgan qadamlar ochilmaydi.
3. **Kamera** (`screen_camera`). `getUserMedia({video: {width: 480, height: 360, frameRate: 5}})`, oldindan ko'rish. "Suratga tushish" bosilganda `kind=selfie` surat yuklanadi. Qayta olinsa, eskisi almashtiriladi.
4. **Ekran.** `getDisplayMedia` (`displaySurface: 'monitor'`, `monitorTypeSurfaces: 'include'`, `selfBrowserSurface: 'exclude'`, `surfaceSwitching: 'exclude'`). Keyin `track.getSettings().displaySurface === 'monitor'` tekshiriladi. Oyna yoki tab tanlangan bo'lsa, oqim to'xtatiladi va "Butun ekranni tanlang" deyiladi.
5. **Ikkinchi monitor.** `screen.isExtended === true` bo'lsa ✗. API yo'q bo'lsa, qadam o'tkazib yuboriladi.
6. **Boshlash.** Tugma bosilganda avval `requestFullscreen()` chaqiriladi (foydalanuvchi bosishi kerak), keyin `POST start`.

Server tomoni (`start`):
- `proctoring = screen_camera` bo'lsa va selfi yuklanmagan bo'lsa: `422 "Avval kamera orqali suratga tushing"`. Mijozdagi tekshiruvni chetlab o'tib bo'lmasligi uchun.
- Yoziladi: `start_ip`, `start_user_agent` (255 belgigacha), `device_id` (`X-Device-Id` dan).

**Sahifa yangilansa** (test davom etayotganda): oqimlar yo'qoladi. Savollar o'rniga "Nazoratni qayta yoqing" pardasi chiqadi: kamera, ekran va to'liq ekran qadamlari (rozilik va selfi qayta so'ralmaydi). Taymer davom etadi. `resumed` hodisasi yoziladi. `device_id` boshqacha bo'lsa — `device_changed`, IP boshqacha bo'lsa — `ip_changed`. Bu ikkalasini server o'zi yozadi (`questions` endpoint'ida).

## 6. Test davomida

### 6.1 Parda

Kamera yoki ekran oqimi tugasa (`track.onended`) yoki to'liq ekrandan chiqilsa, savollar parda bilan yopiladi. Pardada nima uzilgani va "Qayta yoqish" tugmasi bor: `getDisplayMedia` ham, `requestFullscreen` ham foydalanuvchi bosishini talab qiladi. Taymer to'xtamaydi. Javoblar saqlanganicha qoladi.

Pardada yana: "Qayta yoqib bo'lmasa, nazoratchiga murojaat qiling". Parda yoki tekshiruv ekrani ko'rinib turgan paytda sahifa har 5 soniyada `GET /public/exam-sessions/{token}` ni so'raydi. Operator darajani pasaytirsa (7.4), sahifa uni ko'radi va kerak bo'lmagan qadamlarni olib tashlaydi:
- `screen` ga tushsa: kamera va yuz aniqlash to'xtaydi, kamera qadami yo'qoladi.
- `none` ga tushsa: hamma oqim to'xtaydi, to'liq ekran talab qilinmaydi, parda yopiladi.

`events` javobida ham amaldagi daraja qaytadi. Parda ko'rinmayotganda ham sahifa o'zgarishni keyingi to'plam bilan biladi.

### 6.2 Hodisalar

| Tur | Qachon | `meta` |
|---|---|---|
| `tab_hidden` | `visibilitychange` → hidden | qaytganda `duration_ms` |
| `window_blur` | oyna fokusni yo'qotdi (tab yashirilmagan) | `duration_ms` |
| `fullscreen_exit` | to'liq ekrandan chiqildi | — |
| `screen_share_ended` | ekran oqimi tugadi | — |
| `camera_ended` | kamera oqimi tugadi yoki o'chdi | — |
| `face_missing` | yuz ≥ 6 s ko'rinmadi | `duration_ms` |
| `multiple_faces` | ≥ 2 yuz ≥ 2 s | `count` |
| `second_monitor` | `screen` `change` hodisasida `isExtended` true bo'ldi | — |
| `copy_attempt` | copy, cut, paste yoki o'ng tugma bloklandi | `action` |
| `detector_unavailable` | yuz aniqlash modeli yuklanmadi | `reason` |
| `resumed`, `device_changed`, `ip_changed` | server yozadi (5-bo'lim) | `ip`, `user_agent` |
| `proctoring_lowered` | server yozadi: operator darajani pasaytirdi (7.4) | `from`, `to`, `user_id`, `user_name` |

- **Qoidabuzarlik** deb sanaladi: `detector_unavailable`, `resumed` va `proctoring_lowered` dan boshqa hammasi.
- Test maydonida copy, cut, paste, `contextmenu` va `selectstart` bloklanadi (`proctoring != none`).
- Mijoz hodisalarni navbatga yig'adi va 5 soniyada bir to'plab yuboradi. Uzilish hodisalari darhol yuboriladi.

### 6.3 Yuz aniqlash (`screen_camera`)

- MediaPipe Tasks Vision `FaceDetector` (BlazeFace short-range).
- WASM va model fayllari **o'z domenimizdan** beriladi (frontend `public/`), CDN'dan emas.
- Model tekshiruv ekranida fonda yuklanadi.
- Videodan 2 soniyada bir kadr tekshiriladi. `document.hidden` bo'lsa, tekshiruv to'xtatiladi.
- Model yuklanmasa yoki xato bersa: `detector_unavailable`, test davom etadi (faqat suratlar olinadi).

### 6.4 Suratlar

| Tur | Qachon | O'lcham |
|---|---|---|
| `camera` | tasodifiy 45–60 s da bir; `face_missing` va `multiple_faces` boshlanganda darhol | 480×360, JPEG 0.6 (~20 KB) |
| `screen` | 60 s da bir; oyna fokusni yo'qotgandan 1 s keyin (ulashish davom etayotgan bo'lsa) | eni ≤ 1280, JPEG 0.6 (~100 KB) |

- Kadr `<video>` → `<canvas>` → `toBlob` orqali olinadi.
- Yuklash navbat orqali, 3 martagacha qayta urinish bilan. Javoblarni saqlash va topshirishni hech qachon to'sib qo'ymaydi.

## 7. Server: ma'lumot va API

### 7.1 Jadvallar

`exam_sessions` ga qo'shiladi: `access_code`, `proctoring` (nullable enum, `start` da yoziladi), `start_ip`, `start_user_agent`, `device_id` (nullable `string(64)`).

`exam_session_events`:
- `id`, `exam_session_id` (FK, `cascadeOnDelete`), `type` `string(40)`, `occurred_at` timestamp, `meta` json nullable, `created_at`;
- indeks `(exam_session_id, occurred_at)`.

`exam_session_snapshots`:
- `id`, `exam_session_id` (FK, `cascadeOnDelete`), `kind` enum `selfie | camera | screen`, `trigger` enum `selfie | periodic | event | blur`, `path`, `size_bytes`, `taken_at`, `created_at`;
- fayllar `local` (yopiq) diskda: `proctoring/{session_id}/{kind}-{ulid}.jpg`;
- sessiya o'chirilsa (`destroy` — boshlanmagan sessiya selfiga ega bo'lishi mumkin), fayllar ham o'chiriladi.

### 7.2 Ochiq API (token bilan)

| Endpoint | Qoida |
|---|---|
| `POST /api/public/exam-access` | 3.2-bo'lim |
| `GET /api/public/exam-sessions/{token}` | Javobga qo'shiladi: `proctoring` (sessiyada yozilgan, bo'lmasa imtihon turidan), `employee_position`, `client_organization_name`, `has_selfie` |
| `POST /api/public/exam-sessions/{token}/events` | Javob: `{saved, proctoring}` (amaldagi daraja). So'rov: `{events: [{type, age_ms, meta}]}`, so'rovda ≤ 50 ta. `type` ruxsat ro'yxatidan. `occurred_at = now() - age_ms`: kompyuter soati noto'g'ri bo'lsa ham tartib to'g'ri qoladi (`age_ms` 0…10 daqiqa oralig'iga qisiladi). Faqat `in_progress`, vaqt tugamagan va `proctoring != none` bo'lsa, aks holda 422. Token bo'yicha 60 so'rov/daqiqa |
| `POST /api/public/exam-sessions/{token}/snapshots` | multipart `{kind, trigger, image}`: `image` — `jpeg`, ≤ 400 KB. `selfie` faqat `pending` da (eskisini almashtiradi). `camera` va `screen` faqat `in_progress` va vaqt tugamagan bo'lsa. `selfie` va `camera` faqat `screen_camera` da. Aks holda 422. Token bo'yicha 20 so'rov/daqiqa |

### 7.3 Monitoring API (auth, mavjud `OrgScope` qoidasi; auditor ham ko'radi)

- `GET monitoring/active` va `GET monitoring/finished`: har qatorga `proctoring` va `violations` (qoidabuzarlik hodisalari soni) qo'shiladi. Faollarda yana `screen_stale: true` — `proctoring != none` bo'lsa va oxirgi 3 daqiqada ekran surati kelmagan bo'lsa.
- `GET monitoring/sessions/{id}`: qo'shiladi `proctoring`, `start_ip`, `start_user_agent`, `events` (vaqt bo'yicha), `snapshots` (`id, kind, trigger, taken_at`), `has_employee_photo`.
- `GET monitoring/sessions/{id}/snapshots/{snapshotId}` — rasm faylini beradi. Snapshot shu sessiyaga tegishli bo'lmasa, 404.
- `GET monitoring/sessions/{id}/employee-photo` — xodim rasmi. Alohida kerak, chunki guvohnoma tarmog'idagi `GET /api/employees/{id}/photo` auditorga yopiq, Monitoring esa auditorga ochiq.
- Rasmlar tokenli `api.get(..., {responseType: 'blob'})` orqali olinadi, `download.js` dagi naqsh bilan.

### 7.4 Nazoratni pasaytirish (operator)

- `POST /api/exam-sessions/{id}/proctoring` `{level}`.
- Kim: admin va operator (o'z tashkiloti, `OrgScope`). Endpoint Monitoring guruhida emas, oddiy auth guruhida turadi. Shunda mavjud `deny.auditor` (va ro'yxatdan o'tkazuvchi tarmog'idagi `deny.registrar`) uni avtomatik yopadi.
- Faqat `pending` va `in_progress` (vaqti tugamagan) sessiyalarda. Aks holda `422 "Faqat boshlanmagan yoki davom etayotgan testda o'zgartiriladi"`.
- Faqat **pasaytirish**: `level` amaldagi darajadan past bo'lishi kerak (`screen_camera` > `screen` > `none`). Aks holda `422 "Nazoratni faqat pasaytirish mumkin"`.
- `exam_sessions.proctoring = level` yoziladi va `proctoring_lowered` hodisasi qo'shiladi (`from`, `to`, foydalanuvchi id va ismi).
- Javob: yangilangan sessiya (`id`, `proctoring`).

## 8. Monitoring sahifasi

- **Faol va yakunlangan ro'yxatlar:** qoidabuzarlik bo'lsa, `⚠ 3` chipi chiqadi. `screen_stale` bo'lsa, "Ekran kelmayapti" belgisi.
- **Batafsil oyna:** savollardan yuqorida yangi "Nazorat" bo'limi:
  - selfi va xodim rasmi yonma-yon (rasm bo'lmasa — "Rasm yo'q");
  - IP va brauzer;
  - hodisalar ketma-ketligi: vaqt, o'zbekcha nom, davomiylik;
  - suratlar galereyasi: kamera va ekran alohida, kichik rasmlar. Bosilganda kattalashadi.
- Batafsil oyna hozirgidek har 3 soniyada yangilanadi. Rasmlar `id` bo'yicha bir marta yuklanib, keshda saqlanadi.
- Batafsil oynada "Nazorat" bo'limida **"Nazoratni pasaytirish"** tugmasi bor (admin va operatorga; auditorga ko'rinmaydi). U amaldagi darajadan past darajalar menyusini ochadi. Tanlangach, tasdiqlash oynasi chiqadi: "Aliyev Vali uchun nazorat «Ekran» ga pasaytiriladi. Bu hodisalarda qayd etiladi." Tugma faqat davom etayotgan va darajasi `none` bo'lmagan sessiyada chiqadi.
- Operator qarorini mavjud vositalar bilan qiladi (natijani tahrirlash yoki o'chirish, qayta topshirish).

**Imtihon sahifasi, "Onlayn test havolalari" jadvali:** Monitoring boshlanmagan sessiyalarni ko'rsatmaydi. Boshlashda tiqilib qolgan o'quvchi uchun shu jadvalda ham bor:
- `pending` yoki `in_progress` qatorida, amaldagi daraja `none` bo'lmasa, o'sha tugma (shu endpoint, shu tasdiqlash);
- amaldagi daraja ko'rinadigan kichik chip.

## 9. Saqlash muddati va shaxsiy ma'lumot

- `proctoring:prune` buyrug'i har kuni 03:00 da (Asia/Tashkent, mavjud `scheduler` xizmati) ishlaydi. U `PROCTORING_RETENTION_DAYS` (standart 90) dan eski suratlarni o'chiradi: fayl va qatorni. Fayli yo'q qatorlarni va qatori yo'q fayllarni ham tozalaydi.
- Rozilik matni tekshiruv ekranida (5-bo'lim). Belgilanmasa, test boshlanmaydi.
- Suratlar faqat yopiq diskda saqlanadi. Ochiq URL yo'q.
- Ma'lumotlar O'zbekistondagi serverda qoladi. Tashqi yuz aniqlash yoki bulut API'lari ishlatilmaydi.

## 10. Yuk (taxminiy)

- **Bitta 30 daqiqalik test:** kamera ~1 MB, ekran ~3 MB.
- **Bir vaqtda 200 o'quvchi:** server ≈ 5–10 so'rov/s, ≈ 0.5 MB/s. Bitta ofis kanali uchun ≈ 3–4 Mbit/s.
- **O'quvchi kompyuteri:** 2 soniyada bir yuz tekshiruvi kompyuterda sezilmaydi.
- **Disk:** 90 kunlik saqlash bilan yiliga taxminan 10 000 test bo'lsa, bir paytda ~10 GB.

## 11. Yondashuvlar

**Kuzatish usuli**
- (A, tanlandi) Vaqti-vaqti bilan suratlar va brauzerdagi yuz aniqlash. Yengil, mavjud polling'ga mos keladi.
- (B) Jonli video (WebRTC). TURN/SFU server va katta trafik kerak, operator baribir o'nlab oqimni bir vaqtda kuzata olmaydi. Rad etildi.
- (C) Safe Exam Browser. Boshqa dasturlarni to'liq bloklaydi, lekin har kompyuterga o'rnatish kerak. Keyingi bosqichga qoldirildi.

**Yuz aniqlash joyi**
- (A, tanlandi) Brauzerda (MediaPipe). Serverga yuk tushmaydi, qo'shimcha xizmat kerak emas.
- (B) Serverda (Python mikroxizmat). Yuzni avtomatik solishtirish kerak bo'lganda qaytiladi.

**ID bilan kirish**
- (A, tanlandi) ID tokenga almashtiriladi va mavjud `/test/{token}` sahifasiga o'tiladi. Test sahifasi va barcha ochiq API'lar o'zgarmaydi, eski havolalar ishlayveradi.
- (B) Barcha ochiq API'lar ID bilan ishlaydi. Ko'p kod o'zgaradi, foydasi yo'q. Rad etildi.

## 12. Chekka holatlar

- **Topshirilgan testning ID si:** natija ko'rsatiladi. Vaqti o'tgan bo'lsa — "Test vaqti tugagan".
- **"Havolalarni yaratish" boshlanmagan sessiyani o'chirsa:** uning ID si "topilmadi" bo'ladi.
- **Test davomida imtihon turida nazorat o'zgartirilsa:** boshlangan sessiya o'z darajasida qoladi.
- **`screen_camera`, lekin kompyuterda kamera yo'q:** test boshlanmaydi. Bunday imtihonda operator "Ekran" darajasini tanlaydi. Tekshiruv ekranida: "Kamera topilmadi. Nazoratchiga murojaat qiling".
- **Ekran ulashishda tab yoki oyna tanlansa:** qabul qilinmaydi (5-bo'lim, 4-qadam).
- **Selfi `pending` da bir necha marta olinsa:** oxirgisi qoladi.
- **Bir sessiya ikki tabda ochilsa:** alohida ishlov berilmaydi. Ikkinchi tab ham nazorat tekshiruvidan o'tishi kerak.
- **Operator darajani pasaytirgach o'quvchi sahifasi yangilansa:** amaldagi daraja (pasaytirilgan) bo'yicha ishlaydi.
- **Operator boshlanmagan sessiyada darajani pasaytirgach, imtihon turida nazorat oshirilsa:** sessiya pasaytirilgan darajada qoladi.
- **Pasaytirilgandan keyin kech kelgan kamera surati:** 422 bilan rad etiladi. Mijoz bu xatoni jim o'tkazib yuboradi.
- **Qayta topshirish sessiyalari:** ularga ham ID beriladi (3.1).

## 13. Bog'liqliklar

- **Asos: `feature/ux-tuzatishlar`** (mening qarorim). `feature/test-nazorati` shu tarmoq ustida quriladi, `main` ga undan keyin qo'shiladi. Sabablar: `scheduler` xizmati (9-bo'lim) faqat shu tarmoqda bor; yangi frontend kodi undagi `notify.js`, umumiy xato ushlagich va o'zbekcha server xabarlariga tayanadi; boshqa ishlar ham shu asosda (foydalanuvchining ro'yxatdan o'tkazuvchi bo'yicha qarori: "UX ishi tugashini kutish").
- **`feature/guvohnoma`** `employees.photo_path` va rasm yuklashni qo'shadi. U `main` ga qo'shilgan bo'lsa, 7.3 dagi `employee-photo` endpoint'i shu rasmni beradi. Qo'shilmagan bo'lsa, endpoint 404 beradi, `has_employee_photo = false` bo'ladi, oynada "Rasm yo'q" chiqadi. Ish qaysi tartibda qo'shilsa ham buziladigan narsa yo'q.
- **`feature/qayta-topshirish-test`** qayta topshirish havolasini yaratadi va `exam_sessions` dagi yagonalikni o'zgartiradi. Qaysi tarmoq keyin `main` ga qo'shilsa, o'sha qayta topshirish havolasini yaratishda `ExamSession::newAccessCode()` ni chaqiradi.
- **`feature/royxatdan-otkazuvchi`:** ro'yxatdan o'tkazuvchiga Monitoring yopiq, yangi monitoring endpoint'lari ham shu guruhda turadi.

## 14. Maqsadlar emas va anti-maqsadlar

**Doiradan tashqari:**
- jonli video;
- yuzni avtomatik solishtirish;
- Safe Exam Browser;
- tashkilot uchun IP ro'yxati;
- SMS-kod;
- telefon va planshet;
- ovoz yozish;
- ekran suratlarini avtomatik tahlil qilish;
- natijani "bekor qilish" uchun yangi tugma (operator mavjud vositalardan foydalanadi);
- nazoratni qayta oshirish (faqat pasaytiriladi);
- ID uchun sana oynasi.

**Muvaffaqiyatsizlik deb hisoblanadi (texnik ishlasa ham):**
- halol o'quvchi texnik xato tufayli testni boshlay olmasa yoki yo'qotsa (nazorat xatosi testni buzmasligi kerak);
- suratlar loginsiz URL orqali ochilsa;
- javob saqlash yoki topshirish nazorat tufayli sekinlashsa;
- nazorat o'chirilgan imtihonlar xatti-harakati ID bilan kirishdan tashqari o'zgarsa.

## 15. Quruvchiga qoldirilgan

- Chop etish varag'ining joylashuvi va o'zbekcha matnlar (hodisa nomlari, xabarlar).
- Galereya va hodisalar ketma-ketligining aniq ko'rinishi.
- Yuklash navbatining ichki tuzilishi.
- MediaPipe versiyasi, uni frontend yig'ilishiga qo'shish usuli.

## 16. Tekshirish

- **Backend (PHPUnit, `muhofaza_test`):**
  - `exam-access`: matnni normallashtirish, holatlar, ikkala cheklov, faqat noto'g'ri urinish sanalishi;
  - `events` va `snapshots`: holat, daraja va hajm qoidalari, `age_ms` qisilishi;
  - `start` da selfi talabi; operator oldindan pasaytirgan darajani `start` almashtirmasligi;
  - nazoratni pasaytirish: rollar (auditor 403), `OrgScope`, faqat pasaytirish, holatlar, hodisa yozilishi;
  - `questions` da `device_changed` va `ip_changed`;
  - monitoring javoblari, rasm endpoint'larida `OrgScope` va sessiyaga tegishlilik;
  - `proctoring:prune`;
  - migratsiyada mavjud sessiyalarga kod berilishi.
- **Frontend (test framework yo'q):** Playwright va `channel: 'chrome'` bilan qo'lda tekshiruv. Bayroqlar: `--use-fake-ui-for-media-stream`, `--use-fake-device-for-media-stream`, `--auto-select-desktop-capture-source="Entire screen"`. Shunda kamera va ekran soxta oqim bilan ishlaydi.
